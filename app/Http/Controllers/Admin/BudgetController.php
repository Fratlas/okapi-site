<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Budget;
use App\Models\BudgetPresentationComment;
use App\Models\ActivityLog;
use App\Services\ChargesBudgetCurrencyService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Dompdf\Dompdf;
use Dompdf\Options;

class BudgetController extends Controller
{
    /**
     * Ecran de configuration des budgets annuels par code compte.
     */
    public function index(Request $request)
    {
        $annee = (int) ($request->get('annee') ?? now()->year);

        $kfwCodes = config('kfw_categories.codes', []);
        $titles = config('kfw_categories.titles', ['1','2','3','4','5','6','7','8']);
        // On ne montre pas les titres 1-8 qui ne sont pas encodables
        $kfwCodes = array_diff_key($kfwCodes, array_flip($titles));

        $mapping = config('kfw_categories.mapping', []);
        $currencies = config('exchange_rates.currencies', ['USD', 'CDF', 'EUR']);

        $existing = Budget::where('annee', $annee)->get()->keyBy('code_kfw');

        return view('admin.budgets.index', compact(
            'annee',
            'kfwCodes',
            'mapping',
            'currencies',
            'existing'
        ));
    }

    /**
     * Sauvegarder les budgets pour une année donnée.
     */
    public function store(Request $request)
    {
        $annee = (int) $request->input('annee');

        $validated = $request->validate([
            'annee' => 'required|integer|min:2000|max:2100',
            'budgets' => 'nullable|array',
            'budgets.*.code_kfw' => 'required|string|max:50',
            'budgets.*.montant' => 'nullable|numeric|min:0',
            'budgets.*.devise' => 'required|string|max:3',
        ]);

        $rows = $validated['budgets'] ?? [];

        foreach ($rows as $row) {
            $code = $row['code_kfw'];
            $montant = $row['montant'] ?? null;
            $devise = $row['devise'] ?? 'EUR';

            if ($montant === null || $montant === '' || (float) $montant === 0.0) {
                // Si aucun montant, on supprime le budget éventuel pour ce poste
                Budget::where('annee', $annee)->where('code_kfw', $code)->delete();
                continue;
            }

            Budget::updateOrCreate(
                ['annee' => $annee, 'code_kfw' => $code],
                ['montant' => $montant, 'devise' => $devise]
            );
        }

        return redirect()
            ->route('admin.budgets.index', ['annee' => $annee])
            ->with('success', "Budgets {$annee} enregistrés avec succès.");
    }

    /**
     * Export des budgets de l'année en CSV.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $annee = (int) ($request->get('annee') ?? now()->year);
        $kfwCodes = config('kfw_categories.codes', []);
        $titles = config('kfw_categories.titles', ['1','2','3','4','5','6','7','8']);
        $kfwCodes = array_diff_key($kfwCodes, array_flip($titles));
        $mapping = config('kfw_categories.mapping', []);
        $existing = Budget::where('annee', $annee)->get()->keyBy('code_kfw');

        $filename = "budgets-{$annee}-" . now()->format('Y-m-d') . '.csv';
        ActivityLog::log('export_budget_csv', null, "Export CSV budgets {$annee}");

        return new StreamedResponse(function () use ($kfwCodes, $mapping, $existing) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM pour Excel
            fputcsv($handle, ['Code compte', 'Description', 'UK Charity cost line', 'Budget annuel', 'Devise'], ';');

            foreach ($kfwCodes as $code => $description) {
                $budget = $existing->get($code);
                $montant = $budget ? number_format((float) $budget->montant, 2, ',', '') : '';
                $devise = $budget ? $budget->devise : 'EUR';
                fputcsv($handle, [
                    $code,
                    $description,
                    $mapping[$code] ?? '-',
                    $montant,
                    $devise,
                ], ';');
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * Télécharger les budgets de l'année en PDF.
     */
    public function exportPdf(Request $request)
    {
        $annee = (int) ($request->get('annee') ?? now()->year);
        $kfwCodes = config('kfw_categories.codes', []);
        $titles = config('kfw_categories.titles', ['1','2','3','4','5','6','7','8']);
        $kfwCodes = array_diff_key($kfwCodes, array_flip($titles));
        $mapping = config('kfw_categories.mapping', []);
        $existing = Budget::where('annee', $annee)->get()->keyBy('code_kfw');

        ActivityLog::log('export_budget_pdf', null, "Export PDF budgets {$annee}");

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $html = view('admin.budgets.pdf', compact('annee', 'kfwCodes', 'mapping', 'existing'))->render();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $filename = "budgets-{$annee}-" . now()->format('Y-m-d') . '.pdf';
        return $dompdf->stream($filename, ['Attachment' => true]);
    }

    /**
     * Présentation du budget (vue multi-années type Excel).
     */
    public function presentation(Request $request)
    {
        $donnees = $this->getPresentationDonnees($request);

        return view('admin.budgets.presentation', $donnees);
    }

    public function savePresentationComments(Request $request)
    {
        $validated = $request->validate([
            'annees' => 'nullable|string|max:100',
            'appui_kfw' => 'nullable|numeric',
            'commentaires' => 'nullable|array',
            'commentaires.*' => 'nullable|string|max:5000',
        ]);

        foreach ($validated['commentaires'] ?? [] as $rowKey => $texte) {
            $rowKey = (string) $rowKey;
            if ($rowKey === '') {
                continue;
            }

            if ($texte === null || trim($texte) === '') {
                BudgetPresentationComment::where('row_key', $rowKey)->delete();
                continue;
            }

            BudgetPresentationComment::updateOrCreate(
                ['row_key' => $rowKey],
                ['commentaire' => trim($texte)]
            );
        }

        ActivityLog::log('save_budget_presentation_comments', null, 'Commentaires présentation budget');

        return redirect()
            ->route('admin.budgets.presentation', array_filter([
                'annees' => $validated['annees'] ?? null,
                'appui_kfw' => $request->filled('appui_kfw') ? $validated['appui_kfw'] : null,
            ]))
            ->with('success', 'Commentaires enregistrés.');
    }

    public function exportPresentationCsv(Request $request): StreamedResponse
    {
        $donnees = $this->getPresentationDonnees($request);
        $annees = $donnees['annees'];
        $y1 = $donnees['y1'];
        $y2 = $donnees['y2'];
        $yLast = $donnees['yLast'];
        $lignes = $donnees['lignes'];
        $devise = $donnees['deviseAffichage'];

        $filename = 'presentation-budget-' . implode('-', $annees) . '-' . now()->format('Y-m-d') . '.csv';
        ActivityLog::log('export_budget_presentation_csv', null, 'Export CSV présentation budget');

        return new StreamedResponse(function () use ($lignes, $annees, $y1, $y2, $yLast, $devise) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            $headers = ['Code', 'Description'];
            foreach ($annees as $a) {
                $headers[] = "{$a} (K {$devise})";
            }
            if (count($annees) >= 2) {
                $headers[] = "{$yLast} vs {$y2} Valeur (K {$devise})";
                $headers[] = "{$yLast} vs {$y2} %";
                $headers[] = "{$yLast} vs {$y1} Valeur (K {$devise})";
                $headers[] = "{$yLast} vs {$y1} %";
            }
            $headers[] = 'Commentaire';
            fputcsv($handle, $headers, ';');

            foreach ($lignes as $ligne) {
                $row = [$ligne['code'], $ligne['label']];
                foreach ($annees as $a) {
                    $v = $ligne['annees'][$a] ?? 0;
                    $row[] = $v != 0 ? number_format($v / 1000, 1, ',', '') : '';
                }
                if (count($annees) >= 2) {
                    $row[] = $ligne['var_prev_val'] !== null ? number_format($ligne['var_prev_val'] / 1000, 1, ',', '') : '';
                    $row[] = $ligne['var_prev_pct'] !== null ? $ligne['var_prev_pct'] . ' %' : '';
                    $row[] = $ligne['var_first_val'] !== null ? number_format($ligne['var_first_val'] / 1000, 1, ',', '') : '';
                    $row[] = $ligne['var_first_pct'] !== null ? $ligne['var_first_pct'] . ' %' : '';
                }
                $row[] = $ligne['commentaire'] ?? '';
                fputcsv($handle, $row, ';');
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function exportPresentationPdf(Request $request)
    {
        $donnees = $this->getPresentationDonnees($request);
        ActivityLog::log('export_budget_presentation_pdf', null, 'Export PDF présentation budget');

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $html = view('admin.budgets.presentation-pdf', $donnees)->render();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $filename = 'presentation-budget-' . implode('-', $donnees['annees']) . '-' . now()->format('Y-m-d') . '.pdf';

        return $dompdf->stream($filename, ['Attachment' => true]);
    }

    /**
     * @return array<string, mixed>
     */
    private function getPresentationDonnees(Request $request): array
    {
        $annees = $request->get('annees', implode(',', [now()->year - 2, now()->year - 1, now()->year]));
        $annees = array_map('intval', array_filter(explode(',', (string) $annees)));
        if (count($annees) < 2) {
            $annees = [now()->year - 2, now()->year - 1, now()->year];
        }
        sort($annees);
        $deviseAffichage = 'EUR';
        $appuiKfw = (float) $request->get('appui_kfw', 0);

        $savedComments = BudgetPresentationComment::pluck('commentaire', 'row_key');

        $budgets = Budget::whereIn('annee', $annees)->get();
        $groupLabels = config('kfw_categories.group_labels', []);
        $prefixesOrdinaire = ['1', '2', '3', '4', '5', '6', '7', 'ND'];
        $prefixesExtraordinaire = ['8'];

        $convertToEur = function ($montant, $devise) use ($deviseAffichage): float {
            return ChargesBudgetCurrencyService::convertBudget((float) $montant, $devise ?? 'EUR', $deviseAffichage);
        };

        $byGroupYear = [];
        foreach (array_merge($prefixesOrdinaire, $prefixesExtraordinaire) as $p) {
            $byGroupYear[$p] = array_fill_keys($annees, ['total' => 0, 'commentaire' => null]);
        }
        foreach ($budgets as $b) {
            $prefix = $b->code_kfw === 'N/D' ? 'ND' : explode('.', $b->code_kfw)[0];
            if (!isset($byGroupYear[$prefix])) {
                $byGroupYear[$prefix] = array_fill_keys($annees, ['total' => 0, 'commentaire' => null]);
            }
            if (!isset($byGroupYear[$prefix][$b->annee])) {
                $byGroupYear[$prefix][$b->annee] = ['total' => 0, 'commentaire' => $b->commentaire];
            }
            $byGroupYear[$prefix][$b->annee]['total'] += $convertToEur((float) $b->montant, $b->devise ?? 'EUR');
        }

        $y1 = $annees[0];
        $y2 = count($annees) > 1 ? $annees[1] : $y1;
        $yLast = $annees[count($annees) - 1];

        $commentFor = function (string $rowKey, ?string $fallback = null) use ($savedComments): ?string {
            if ($savedComments->has($rowKey)) {
                return $savedComments->get($rowKey);
            }

            return $fallback;
        };

        $buildRow = function ($prefix, $label, $type) use ($byGroupYear, $annees, $y1, $y2, $yLast, $commentFor) {
            $v1 = $byGroupYear[$prefix][$y1]['total'] ?? 0;
            $v2 = count($annees) > 1 ? ($byGroupYear[$prefix][$y2]['total'] ?? 0) : 0;
            $vLast = $byGroupYear[$prefix][$yLast]['total'] ?? 0;
            $vals = [];
            foreach ($annees as $a) {
                $vals[$a] = $byGroupYear[$prefix][$a]['total'] ?? 0;
            }
            $varPrevVal = $vLast - $v2;
            $varPrevPct = $v2 != 0 ? round(($varPrevVal / $v2) * 100, 1) : null;
            $varFirstVal = $vLast - $v1;
            $varFirstPct = $v1 != 0 ? round(($varFirstVal / $v1) * 100, 1) : null;

            return [
                'row_key' => $prefix,
                'code' => $prefix,
                'label' => $label,
                'type' => $type,
                'annees' => $vals,
                'var_prev_val' => $varPrevVal,
                'var_prev_pct' => $varPrevPct,
                'var_first_val' => $varFirstVal,
                'var_first_pct' => $varFirstPct,
                'commentaire' => $commentFor($prefix, $byGroupYear[$prefix][$yLast]['commentaire'] ?? null),
            ];
        };

        $lignes = [];
        foreach ($prefixesOrdinaire as $p) {
            if (isset($groupLabels[$p])) {
                $lignes[] = $buildRow($p, $groupLabels[$p], 'ordinaire');
            }
        }
        $totalOrdinaire = array_fill_keys($annees, 0);
        foreach ($lignes as $l) {
            foreach ($annees as $a) {
                $totalOrdinaire[$a] += $l['annees'][$a] ?? 0;
            }
        }
        $lignes[] = [
            'row_key' => 'total_ordinaire',
            'code' => '',
            'label' => 'Total Budget Ordinaire',
            'type' => 'total_ordinaire',
            'annees' => $totalOrdinaire,
            'var_prev_val' => ($totalOrdinaire[$yLast] ?? 0) - ($totalOrdinaire[$y2] ?? 0),
            'var_prev_pct' => ($totalOrdinaire[$y2] ?? 0) != 0 ? round((($totalOrdinaire[$yLast] ?? 0) - ($totalOrdinaire[$y2] ?? 0)) / ($totalOrdinaire[$y2] ?? 1) * 100, 1) : null,
            'var_first_val' => ($totalOrdinaire[$yLast] ?? 0) - ($totalOrdinaire[$y1] ?? 0),
            'var_first_pct' => ($totalOrdinaire[$y1] ?? 0) != 0 ? round((($totalOrdinaire[$yLast] ?? 0) - ($totalOrdinaire[$y1] ?? 0)) / ($totalOrdinaire[$y1] ?? 1) * 100, 1) : null,
            'commentaire' => $commentFor('total_ordinaire'),
        ];

        foreach ($prefixesExtraordinaire as $p) {
            if (isset($groupLabels[$p])) {
                $lignes[] = $buildRow($p, $groupLabels[$p], 'extraordinaire');
            }
        }
        $totalExtraordinaire = array_fill_keys($annees, 0);
        foreach ($prefixesExtraordinaire as $p) {
            if (isset($byGroupYear[$p])) {
                foreach ($annees as $a) {
                    $totalExtraordinaire[$a] += $byGroupYear[$p][$a]['total'] ?? 0;
                }
            }
        }
        $lignes[] = [
            'row_key' => 'total_extraordinaire',
            'code' => '',
            'label' => 'Total Budget Extraordinaire',
            'type' => 'total_extraordinaire',
            'annees' => $totalExtraordinaire,
            'var_prev_val' => ($totalExtraordinaire[$yLast] ?? 0) - ($totalExtraordinaire[$y2] ?? 0),
            'var_prev_pct' => ($totalExtraordinaire[$y2] ?? 0) != 0 ? round((($totalExtraordinaire[$yLast] ?? 0) - ($totalExtraordinaire[$y2] ?? 0)) / ($totalExtraordinaire[$y2] ?? 1) * 100, 1) : null,
            'var_first_val' => ($totalExtraordinaire[$yLast] ?? 0) - ($totalExtraordinaire[$y1] ?? 0),
            'var_first_pct' => ($totalExtraordinaire[$y1] ?? 0) != 0 ? round((($totalExtraordinaire[$yLast] ?? 0) - ($totalExtraordinaire[$y1] ?? 0)) / ($totalExtraordinaire[$y1] ?? 1) * 100, 1) : null,
            'commentaire' => $commentFor('total_extraordinaire'),
        ];

        $totalGeneral = [];
        foreach ($annees as $a) {
            $totalGeneral[$a] = ($totalOrdinaire[$a] ?? 0) + ($totalExtraordinaire[$a] ?? 0);
        }
        $lignes[] = [
            'row_key' => 'total_combine',
            'code' => '',
            'label' => 'Total Budget Ordinaire + Extraordinaire',
            'type' => 'total_combine',
            'annees' => $totalGeneral,
            'var_prev_val' => ($totalGeneral[$yLast] ?? 0) - ($totalGeneral[$y2] ?? 0),
            'var_prev_pct' => ($totalGeneral[$y2] ?? 0) != 0 ? round((($totalGeneral[$yLast] ?? 0) - ($totalGeneral[$y2] ?? 0)) / ($totalGeneral[$y2] ?? 1) * 100, 1) : null,
            'var_first_val' => ($totalGeneral[$yLast] ?? 0) - ($totalGeneral[$y1] ?? 0),
            'var_first_pct' => ($totalGeneral[$y1] ?? 0) != 0 ? round((($totalGeneral[$yLast] ?? 0) - ($totalGeneral[$y1] ?? 0)) / ($totalGeneral[$y1] ?? 1) * 100, 1) : null,
            'commentaire' => $commentFor('total_combine'),
        ];

        if ($appuiKfw != 0) {
            $totalAvecAppui = $totalGeneral;
            $totalAvecAppui[$yLast] = ($totalAvecAppui[$yLast] ?? 0) + $appuiKfw;
            $lignes[] = [
                'row_key' => 'appui_kfw',
                'code' => '',
                'label' => 'Appui Fonds de disposition KfW',
                'type' => 'appui_kfw',
                'annees' => array_fill_keys($annees, 0) + [$yLast => $appuiKfw],
                'var_prev_val' => null,
                'var_prev_pct' => null,
                'var_first_val' => null,
                'var_first_pct' => null,
                'commentaire' => $commentFor('appui_kfw'),
            ];
            $lignes[] = [
                'row_key' => 'total_general',
                'code' => '',
                'label' => 'Total général consolidé',
                'type' => 'total_general',
                'annees' => $totalAvecAppui,
                'var_prev_val' => ($totalAvecAppui[$yLast] ?? 0) - ($totalGeneral[$y2] ?? 0),
                'var_prev_pct' => ($totalGeneral[$y2] ?? 0) != 0 ? round((($totalAvecAppui[$yLast] ?? 0) - ($totalGeneral[$y2] ?? 0)) / ($totalGeneral[$y2] ?? 1) * 100, 1) : null,
                'var_first_val' => ($totalAvecAppui[$yLast] ?? 0) - ($totalGeneral[$y1] ?? 0),
                'var_first_pct' => ($totalGeneral[$y1] ?? 0) != 0 ? round((($totalAvecAppui[$yLast] ?? 0) - ($totalGeneral[$y1] ?? 0)) / ($totalGeneral[$y1] ?? 1) * 100, 1) : null,
                'commentaire' => $commentFor('total_general'),
            ];
        } else {
            $lignes[] = [
                'row_key' => 'total_general',
                'code' => '',
                'label' => 'Total général consolidé',
                'type' => 'total_general',
                'annees' => $totalGeneral,
                'var_prev_val' => ($totalGeneral[$yLast] ?? 0) - ($totalGeneral[$y2] ?? 0),
                'var_prev_pct' => ($totalGeneral[$y2] ?? 0) != 0 ? round((($totalGeneral[$yLast] ?? 0) - ($totalGeneral[$y2] ?? 0)) / ($totalGeneral[$y2] ?? 1) * 100, 1) : null,
                'var_first_val' => ($totalGeneral[$yLast] ?? 0) - ($totalGeneral[$y1] ?? 0),
                'var_first_pct' => ($totalGeneral[$y1] ?? 0) != 0 ? round((($totalGeneral[$yLast] ?? 0) - ($totalGeneral[$y1] ?? 0)) / ($totalGeneral[$y1] ?? 1) * 100, 1) : null,
                'commentaire' => $commentFor('total_general'),
            ];
        }

        return compact('lignes', 'annees', 'deviseAffichage', 'y1', 'y2', 'yLast', 'appuiKfw');
    }
}

