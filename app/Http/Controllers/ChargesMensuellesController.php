<?php

namespace App\Http\Controllers;

use App\Models\Facture;
use App\Models\ActivityLog;
use App\Models\Budget;
use App\Services\ChargesBudgetCurrencyService;
use App\Services\ExchangeRateService;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Dompdf\Dompdf;
use Dompdf\Options;

class ChargesMensuellesController extends Controller
{
    /**
     * Présentation des charges mensuelles par code compte.
     * Colonne COMPTE = code compte
     * Dernière colonne = UK Charity cost line
     * Filtre convertisseur de devises (USD, CDF, EUR)
     * Les codes 1-8 sont des titres, non encodables.
     */
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Facture::class);

        $annee = (int) ($request->get('annee') ?? now()->year);
        $devisesFinales = config('charges_mensuelles.final_display_currencies', ['USD', 'EUR']);
        $deviseCible = $request->get('devise', 'USD');
        if (!in_array($deviseCible, $devisesFinales, true)) {
            $deviseCible = 'USD';
        }
        $moisFiltre = $request->has('mois') && $request->get('mois') !== '' ? (int) $request->get('mois') : null;

        $donnees = $this->getDonneesCharges($annee, $deviseCible);
        $currencies = $devisesFinales;

        $bonsUtilises = $donnees['bonsUtilises'];
        $totalMois = null;
        if ($moisFiltre !== null && $moisFiltre >= 1 && $moisFiltre <= 12) {
            $bonsUtilises = $bonsUtilises->filter(function ($bon) use ($moisFiltre) {
                return (int) Carbon::parse($bon['date_depense'])->month === $moisFiltre;
            });
            // Total du mois = taux mensuel du mois filtré (pas le taux budget en haut)
            $matrix = $donnees['tauxMensuelsParMois'] ?? [];
            $totalMois = $donnees['factures']
                ->filter(fn ($f) => (int) Carbon::parse($f->date_depense)->month === $moisFiltre)
                ->sum(function ($f) use ($deviseCible, $annee, $moisFiltre, $matrix) {
                    $montant = $this->convertirFactureAvecTauxMensuel($f, $deviseCible, $annee, $moisFiltre, $matrix);
                    return !empty($f->facture_origine_id) ? -$montant : $montant;
                });
        }

        $donnees['bonsUtilises'] = $bonsUtilises;
        $donnees['moisFiltre'] = $moisFiltre;
        $donnees['totalMois'] = $totalMois;

        return view('charges-mensuelles.index', array_merge($donnees, compact('currencies')));
    }

    public function updateTauxFinal(Request $request)
    {
        abort_unless(auth()->user()?->canAccessAdminFeatures(), 403, 'Accès non autorisé.');

        $validated = $request->validate([
            'usd_to_eur' => 'required|numeric|min:0.0001',
        ]);

        ChargesBudgetCurrencyService::saveUsdToEur((float) $validated['usd_to_eur']);
        ActivityLog::log('update_charges_final_rates', null, 'Mise à jour du taux USD/EUR Charges mensuelles / Budgets');

        return back()->with('success', 'Taux USD/EUR enregistré — il s\'applique uniquement à la colonne Budget annuel.');
    }

    /**
     * Agrège les factures par code KfW et par mois.
     * Conversion via les taux mensuels par période (pas le taux USD/EUR du haut).
     */
    private function agregerParCodeKfwEtMois($factures, string $deviseCible, int $annee, array $monthlyMatrix): array
    {
        $data = [];
        $titles = config('kfw_categories.titles', ['1','2','3','4','5','6','7','8']);

        foreach ($factures as $f) {
            $code = trim((string) ($f->code_kfw ?? ''));
            if ($code === '') {
                $code = 'N/D';
            }
            if (in_array($code, $titles)) {
                $code = 'N/D'; // Les titres 1-8 ne sont pas encodables, regrouper sous Non classé
            }
            $mois = (int) Carbon::parse($f->date_depense)->month;
            $montantConverti = $this->convertirFactureAvecTauxMensuel($f, $deviseCible, $annee, $mois, $monthlyMatrix);

            // Bons de retour (argent non utilisé) : on soustrait pour réduire la charge nette
            if (!empty($f->facture_origine_id)) {
                $montantConverti = -$montantConverti;
            }

            if (!isset($data[$code])) {
                $data[$code] = array_fill(1, 12, 0);
                $data[$code]['solde'] = 0;
            }

            $data[$code][$mois] += $montantConverti;
            $data[$code]['solde'] += $montantConverti;
        }

        return $data;
    }

    /**
     * Colonne Budget annuel uniquement : taux USD/EUR configuré en haut de page.
     */
    private function convertirBudget(float $montant, string $deviseSource, string $deviseCible): float
    {
        return ChargesBudgetCurrencyService::convertBudget($montant, $deviseSource, $deviseCible);
    }

    private function convertirFactureAvecTauxMensuel(
        Facture $facture,
        string $deviseCible,
        int $annee,
        int $mois,
        array $monthlyMatrix
    ): float {
        return ExchangeRateService::convertWithMonthlyMatrix(
            (float) $facture->montant,
            $facture->devise ?? 'USD',
            $deviseCible,
            $annee,
            $mois,
            $monthlyMatrix
        );
    }

    /**
     * Construit les lignes : COMPTE, MVT par mois, SOLDE, UK Charity cost line.
     */
    private function construireLignes(array $kfwCodes, array $kfwMapping, array $dataByCode, array $moisLabels): array
    {
        $lignes = [];

        foreach ($kfwCodes as $code => $description) {
            $mvt = $dataByCode[$code] ?? array_fill(1, 12, 0) + ['solde' => 0];
            $lignes[] = [
                'compte' => $code . ' ' . $description,
                'code' => $code,
                'mvt' => $mvt,
                'categorie_sayer' => $kfwMapping[$code] ?? '-',
            ];
        }

        if (isset($dataByCode['N/D'])) {
            $mvt = $dataByCode['N/D'];
            $lignes[] = [
                'compte' => 'N/D Non classé',
                'code' => 'N/D',
                'mvt' => $mvt,
                'categorie_sayer' => 'Other expenses',
            ];
        }

        // Lignes pour les codes présents dans les données mais hors config (aucune donnée perdue)
        foreach ($dataByCode as $code => $mvt) {
            if ($code === 'N/D' || isset($kfwCodes[$code])) {
                continue;
            }
            $lignes[] = [
                'compte' => $code . ' (hors liste)',
                'code' => $code,
                'mvt' => $mvt,
                'categorie_sayer' => $kfwMapping[$code] ?? 'Other expenses',
            ];
        }

        return $lignes;
    }

    /**
     * Récupère les données pour l'affichage (réutilisé par index et PDF).
     */
    private function getDonneesCharges(int $annee, string $deviseCible): array
    {
        $moisLabels = [
            1 => ['label' => 'Janvier', 'abr' => 'JANV'],
            2 => ['label' => 'Février', 'abr' => 'FEVR'],
            3 => ['label' => 'Mars', 'abr' => 'MARS'],
            4 => ['label' => 'Avril', 'abr' => 'AVRIL'],
            5 => ['label' => 'Mai', 'abr' => 'MAI'],
            6 => ['label' => 'Juin', 'abr' => 'JUIN'],
            7 => ['label' => 'Juillet', 'abr' => 'JUILLET'],
            8 => ['label' => 'Août', 'abr' => 'AOÛT'],
            9 => ['label' => 'Septembre', 'abr' => 'SEPT'],
            10 => ['label' => 'Octobre', 'abr' => 'OCT'],
            11 => ['label' => 'Novembre', 'abr' => 'NOV'],
            12 => ['label' => 'Décembre', 'abr' => 'DÉC'],
        ];

        $devisesFinales = config('charges_mensuelles.final_display_currencies', ['USD', 'EUR']);
        if (!in_array($deviseCible, $devisesFinales, true)) {
            $deviseCible = 'USD';
        }

        $kfwCodes = config('kfw_categories.codes', []);
        $titles = config('kfw_categories.titles', ['1','2','3','4','5','6','7','8']);
        $kfwCodes = array_diff_key($kfwCodes, array_flip($titles)); // Exclure les titres 1-8 (non encodables)
        $kfwMapping = config('kfw_categories.mapping', []);
        // Une seule requête DB : tous les taux mensuels de l'année
        $monthlyMatrix = ExchangeRateService::loadMonthlyRatesMatrix($annee);
        $moisRef = ($annee === (int) now()->year) ? (int) now()->month : 12;
        $usdToEur = ChargesBudgetCurrencyService::usdToEur();
        $tauxPeriodeLabel = ($moisLabels[$moisRef]['label'] ?? $moisRef) . ' ' . $annee;
        $tauxMensuelsParMois = $monthlyMatrix;

        $query = Facture::where('statut', 'validée')->whereYear('date_depense', $annee);
        $factures = $query->get();

        $dataByCode = $this->agregerParCodeKfwEtMois($factures, $deviseCible, $annee, $monthlyMatrix);
        $lignes = $this->construireLignes($kfwCodes, $kfwMapping, $dataByCode, $moisLabels);

        // Charger les budgets pour l'année sélectionnée
        $budgets = Budget::where('annee', $annee)->get()->keyBy('code_kfw');
        $warningThreshold = config('budgets.warning_threshold', 0.8);
        $dangerThreshold = config('budgets.danger_threshold', 1.0);

        // Ajouter budget et niveau d'alerte à chaque ligne
        foreach ($lignes as &$ligne) {
            $code = $ligne['code'];
            $budgetRow = $budgets->get($code);
            if (!$budgetRow) {
                continue;
            }

            // S'assurer que la devise du budget est définie, sinon utiliser EUR par défaut
            $deviseBudget = $budgetRow->devise && !empty($budgetRow->devise) ? $budgetRow->devise : 'EUR';

            $budgetConverti = $this->convertirBudget(
                (float) $budgetRow->montant,
                $deviseBudget,
                $deviseCible
            );

            $ligne['budget'] = $budgetConverti;
            $ligne['budget_devise'] = $deviseCible;

            $solde = $ligne['mvt']['solde'] ?? 0;
            if ($budgetConverti > 0) {
                $ratio = $solde / $budgetConverti;
                $ligne['taux_utilisation'] = $ratio;

                if ($ratio >= $dangerThreshold) {
                    $ligne['niveau_budget'] = 'danger';
                } elseif ($ratio >= $warningThreshold) {
                    $ligne['niveau_budget'] = 'warning';
                } else {
                    $ligne['niveau_budget'] = 'ok';
                }
            }
        }
        unset($ligne);

        // Plan mensuel général : regrouper par grand groupe (préfixe avant le point)
        $groupLabels = config('kfw_categories.group_labels', []);
        $groupes = [];
        foreach ($lignes as $ligne) {
            $code = $ligne['code'];
            $prefix = $code !== 'N/D' ? explode('.', $code)[0] : 'ND';

            if (!isset($groupes[$prefix])) {
                $groupes[$prefix] = [
                    'groupe' => $prefix,
                    'compte_label' => $groupLabels[$prefix] ?? ($prefix === 'ND' ? 'Autres / Non classé' : "Groupe {$prefix}"),
                    'mvt' => array_fill(1, 12, 0) + ['solde' => 0],
                    'budget' => 0.0,
                    'taux_utilisation' => null,
                    'niveau_budget' => null,
                ];
            }

            foreach ($moisLabels as $num => $mois) {
                $groupes[$prefix]['mvt'][$num] += $ligne['mvt'][$num] ?? 0;
            }
            $groupes[$prefix]['mvt']['solde'] += $ligne['mvt']['solde'] ?? 0;
            $groupes[$prefix]['budget'] += $ligne['budget'] ?? 0;
        }

        // Calculer les ratios et niveaux pour chaque groupe
        foreach ($groupes as &$g) {
            if ($g['budget'] > 0) {
                $ratio = $g['mvt']['solde'] / $g['budget'];
                $g['taux_utilisation'] = $ratio;
                if ($ratio >= $dangerThreshold) {
                    $g['niveau_budget'] = 'danger';
                } elseif ($ratio >= $warningThreshold) {
                    $g['niveau_budget'] = 'warning';
                } else {
                    $g['niveau_budget'] = 'ok';
                }
            }
        }
        unset($g);

        // Liste des bons : montant d'origine (sans conversion finale sur la ligne)
        $bonsUtilises = $factures->map(function ($f) {
            $devise = $f->devise ?? 'USD';
            $montant = (float) $f->montant;
            if (!empty($f->facture_origine_id)) {
                $montant = -$montant;
            }
            return [
                'id' => $f->id,
                'numero' => $f->numero ?? '#'.$f->id,
                'date_depense' => $f->date_depense,
                'code_kfw' => $f->code_kfw ?? 'N/D',
                'montant_original' => $montant,
                'devise' => $devise,
                'est_bon_retour' => !empty($f->facture_origine_id),
            ];
        });

        // Trier les groupes par clé pour un affichage stable
        ksort($groupes);

        return compact('lignes', 'annee', 'deviseCible', 'moisLabels', 'usdToEur', 'bonsUtilises', 'groupes', 'tauxPeriodeLabel', 'tauxMensuelsParMois', 'factures', 'devisesFinales');
    }

    /**
     * Imprimer les charges mensuelles en PDF (affichage navigateur).
     */
    public function imprimer(Request $request)
    {
        Gate::authorize('viewAny', Facture::class);

        $annee = (int) ($request->get('annee') ?? now()->year);
        $deviseCible = $request->get('devise', 'USD');
        $exportView = $request->get('view', 'plan-compte');

        $donnees = $this->getDonneesCharges($annee, $deviseCible);
        ActivityLog::log('export_charges_pdf', null, "Export PDF charges mensuelles {$annee} en {$deviseCible} ({$exportView})");
        $dompdf = $this->generatePdf($donnees, $exportView);
        $filename = "charges-mensuelles-{$annee}-{$exportView}-" . now()->format('Y-m-d') . '.pdf';

        return $dompdf->stream($filename);
    }

    /**
     * Exporter les charges mensuelles en CSV.
     */
    public function exporterCsv(Request $request): StreamedResponse
    {
        Gate::authorize('viewAny', Facture::class);

        $annee = (int) ($request->get('annee') ?? now()->year);
        $deviseCible = $request->get('devise', 'USD');
        $exportView = $request->get('view', 'plan-compte');

        $donnees = $this->getDonneesCharges($annee, $deviseCible);
        $moisLabels = $donnees['moisLabels'];
        $filename = "charges-mensuelles-{$annee}-{$exportView}-" . now()->format('Y-m-d') . '.csv';

        ActivityLog::log('export_charges_csv', null, "Export CSV charges mensuelles {$annee} en {$deviseCible} ({$exportView})");

        return new StreamedResponse(function () use ($donnees, $moisLabels, $deviseCible, $exportView) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM pour Excel

            if ($exportView === 'plan-compte') {
                $lignes = $donnees['lignes'];
                $headers = ['COMPTE'];
                foreach ($moisLabels as $mois) {
                    $headers[] = 'MVT ' . $mois['abr'];
                }
                $headers[] = 'SOLDE FIN DÉC.';
                $headers[] = 'UK Charity cost line';
                $headers[] = 'Budget annuel (' . $deviseCible . ')';
                $headers[] = '% du budget';
                $headers[] = 'Alerte budget';
                fputcsv($handle, $headers, ';');

                foreach ($lignes as $ligne) {
                    $row = [$ligne['compte']];
                    foreach ($moisLabels as $num => $mois) {
                        $val = $ligne['mvt'][$num] ?? 0;
                        $row[] = $val != 0 ? number_format($val, 2, ',', '') : '';
                    }
                    $solde = $ligne['mvt']['solde'] ?? 0;
                    $row[] = $solde != 0 ? number_format($solde, 2, ',', '') : '';
                    $row[] = $ligne['categorie_sayer'];
                    $row[] = isset($ligne['budget']) && $ligne['budget'] > 0 ? number_format($ligne['budget'], 2, ',', '') : '';
                    $row[] = isset($ligne['taux_utilisation']) ? number_format($ligne['taux_utilisation'] * 100, 1, ',', '') . '%' : '';
                    $row[] = isset($ligne['niveau_budget']) ? match($ligne['niveau_budget']) {
                        'danger' => 'Dépassement',
                        'warning' => 'Proche du budget',
                        default => 'Dans le budget'
                    } : 'Non défini';
                    fputcsv($handle, $row, ';');
                }
            } elseif ($exportView === 'plan-groupe') {
                $groupes = $donnees['groupes'];
                $headers = ['Groupe'];
                foreach ($moisLabels as $mois) {
                    $headers[] = 'MVT ' . $mois['abr'];
                }
                $headers[] = 'SOLDE FIN DÉC.';
                $headers[] = 'Budget annuel (' . $deviseCible . ')';
                $headers[] = '% du budget';
                $headers[] = 'Alerte budget';
                fputcsv($handle, $headers, ';');

                foreach ($groupes as $g) {
                    $row = [$g['compte_label']];
                    foreach ($moisLabels as $num => $mois) {
                        $val = $g['mvt'][$num] ?? 0;
                        $row[] = $val != 0 ? number_format($val, 2, ',', '') : '';
                    }
                    $solde = $g['mvt']['solde'] ?? 0;
                    $row[] = $solde != 0 ? number_format($solde, 2, ',', '') : '';
                    $row[] = ($g['budget'] ?? 0) > 0 ? number_format($g['budget'], 2, ',', '') : '';
                    $row[] = isset($g['taux_utilisation']) ? number_format($g['taux_utilisation'] * 100, 1, ',', '') . '%' : '';
                    $row[] = isset($g['niveau_budget']) ? match($g['niveau_budget']) {
                        'danger' => 'Dépassement',
                        'warning' => 'Proche du budget',
                        default => 'Dans le budget'
                    } : 'Non défini';
                    fputcsv($handle, $row, ';');
                }
            } elseif ($exportView === 'plan-budget-ord-extra') {
                $groupes = $donnees['groupes'];
                $prefixesOrdinaire = ['1', '2', '3', '4', '5', '6', '7', 'ND'];
                $prefixesExtraordinaire = ['8'];
                $groupesOrdinaire = !empty($groupes) ? array_filter($groupes, fn($g, $k) => in_array((string)$k, $prefixesOrdinaire, true), ARRAY_FILTER_USE_BOTH) : [];
                $groupesExtraordinaire = !empty($groupes) ? array_filter($groupes, fn($g, $k) => in_array((string)$k, $prefixesExtraordinaire, true), ARRAY_FILTER_USE_BOTH) : [];

                $headers = ['Groupe'];
                foreach ($moisLabels as $mois) {
                    $headers[] = 'MVT ' . $mois['abr'];
                }
                $headers[] = 'SOLDE FIN DÉC.';
                $headers[] = 'Budget annuel (' . $deviseCible . ')';
                $headers[] = '% du budget';
                $headers[] = 'Alerte budget';
                fputcsv($handle, $headers, ';');

                if (!empty($groupesOrdinaire)) {
                    fputcsv($handle, ['Budget Ordinaire'], ';');
                    foreach ($groupesOrdinaire as $g) {
                        $row = [$g['compte_label']];
                        foreach ($moisLabels as $num => $mois) {
                            $val = $g['mvt'][$num] ?? 0;
                            $row[] = $val != 0 ? number_format($val, 2, ',', '') : '';
                        }
                        $solde = $g['mvt']['solde'] ?? 0;
                        $row[] = $solde != 0 ? number_format($solde, 2, ',', '') : '';
                        $row[] = ($g['budget'] ?? 0) > 0 ? number_format($g['budget'], 2, ',', '') : '';
                        $row[] = isset($g['taux_utilisation']) ? number_format($g['taux_utilisation'] * 100, 1, ',', '') . '%' : '';
                        $row[] = isset($g['niveau_budget']) ? match($g['niveau_budget']) {
                            'danger' => 'Dépassement',
                            'warning' => 'Proche du budget',
                            default => 'Dans le budget'
                        } : 'Non défini';
                        fputcsv($handle, $row, ';');
                    }
                    // Total Ordinaire
                    $row = ['Total Budget Ordinaire'];
                    $totalSoldeOrdinaire = 0;
                    $totalBudgetOrdinaire = 0;
                    foreach ($moisLabels as $num => $mois) {
                        $valM = 0;
                        foreach ($groupesOrdinaire as $go) {
                            $valM += $go['mvt'][$num] ?? 0;
                        }
                        $row[] = $valM != 0 ? number_format($valM, 2, ',', '') : '';
                    }
                    foreach ($groupesOrdinaire as $go) {
                        $totalSoldeOrdinaire += $go['mvt']['solde'] ?? 0;
                        $totalBudgetOrdinaire += $go['budget'] ?? 0;
                    }
                    $row[] = $totalSoldeOrdinaire != 0 ? number_format($totalSoldeOrdinaire, 2, ',', '') : '';
                    $row[] = $totalBudgetOrdinaire > 0 ? number_format($totalBudgetOrdinaire, 2, ',', '') : '';
                    $row[] = '';
                    $row[] = '';
                    fputcsv($handle, $row, ';');
                }

                if (!empty($groupesExtraordinaire)) {
                    fputcsv($handle, ['Budget Extraordinaire'], ';');
                    foreach ($groupesExtraordinaire as $g) {
                        $row = [$g['compte_label']];
                        foreach ($moisLabels as $num => $mois) {
                            $val = $g['mvt'][$num] ?? 0;
                            $row[] = $val != 0 ? number_format($val, 2, ',', '') : '';
                        }
                        $solde = $g['mvt']['solde'] ?? 0;
                        $row[] = $solde != 0 ? number_format($solde, 2, ',', '') : '';
                        $row[] = ($g['budget'] ?? 0) > 0 ? number_format($g['budget'], 2, ',', '') : '';
                        $row[] = isset($g['taux_utilisation']) ? number_format($g['taux_utilisation'] * 100, 1, ',', '') . '%' : '';
                        $row[] = isset($g['niveau_budget']) ? match($g['niveau_budget']) {
                            'danger' => 'Dépassement',
                            'warning' => 'Proche du budget',
                            default => 'Dans le budget'
                        } : 'Non défini';
                        fputcsv($handle, $row, ';');
                    }
                    // Total Extraordinaire
                    $row = ['Total Budget Extraordinaire'];
                    $totalSoldeExtraordinaire = 0;
                    $totalBudgetExtraordinaire = 0;
                    foreach ($moisLabels as $num => $mois) {
                        $valM = 0;
                        foreach ($groupesExtraordinaire as $go) {
                            $valM += $go['mvt'][$num] ?? 0;
                        }
                        $row[] = $valM != 0 ? number_format($valM, 2, ',', '') : '';
                    }
                    foreach ($groupesExtraordinaire as $go) {
                        $totalSoldeExtraordinaire += $go['mvt']['solde'] ?? 0;
                        $totalBudgetExtraordinaire += $go['budget'] ?? 0;
                    }
                    $row[] = $totalSoldeExtraordinaire != 0 ? number_format($totalSoldeExtraordinaire, 2, ',', '') : '';
                    $row[] = $totalBudgetExtraordinaire > 0 ? number_format($totalBudgetExtraordinaire, 2, ',', '') : '';
                    $row[] = '';
                    $row[] = '';
                    fputcsv($handle, $row, ';');
                }

                if (!empty($groupes)) {
                    // Total général
                    $row = ['Total général'];
                    foreach ($moisLabels as $num => $mois) {
                        $valM = 0;
                        foreach ($groupes as $go) {
                            $valM += $go['mvt'][$num] ?? 0;
                        }
                        $row[] = $valM != 0 ? number_format($valM, 2, ',', '') : '';
                    }
                    $totalGeneralSolde = array_reduce($groupes, fn($carry, $g) => $carry + ($g['mvt']['solde'] ?? 0), 0);
                    $totalGeneralBudget = array_reduce($groupes, fn($carry, $g) => $carry + ($g['budget'] ?? 0), 0);
                    $row[] = $totalGeneralSolde != 0 ? number_format($totalGeneralSolde, 2, ',', '') : '';
                    $row[] = $totalGeneralBudget > 0 ? number_format($totalGeneralBudget, 2, ',', '') : '';
                    $row[] = '';
                    $row[] = '';
                    fputcsv($handle, $row, ';');
                }
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * Télécharger les charges mensuelles en PDF.
     */
    public function telecharger(Request $request)
    {
        Gate::authorize('viewAny', Facture::class);

        $annee = (int) ($request->get('annee') ?? now()->year);
        $deviseCible = $request->get('devise', 'USD');
        $exportView = $request->get('view', 'plan-compte');

        $donnees = $this->getDonneesCharges($annee, $deviseCible);
        ActivityLog::log('telechargement_charges_pdf', null, "Téléchargement PDF charges mensuelles {$annee} ({$exportView})");
        $dompdf = $this->generatePdf($donnees, $exportView);
        $filename = "charges-mensuelles-{$annee}-{$exportView}-" . now()->format('Y-m-d') . '.pdf';

        return $dompdf->stream($filename, ['Attachment' => true]);
    }

    private function generatePdf(array $donnees, string $exportView = 'plan-compte'): Dompdf
    {
        $allowedViews = ['plan-compte', 'plan-groupe', 'plan-budget-ord-extra'];
        if (!in_array($exportView, $allowedViews, true)) {
            $exportView = 'plan-compte';
        }

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $html = view('charges-mensuelles.pdf', array_merge($donnees, ['user' => auth()->user(), 'exportView' => $exportView]))->render();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return $dompdf;
    }
}
