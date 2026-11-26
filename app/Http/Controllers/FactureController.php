<?php

namespace App\Http\Controllers;

use App\Models\Facture;
use App\Models\ExchangeRate;
use App\Models\ActivityLog;
use App\Models\Validation;
use App\Models\Category;
use App\Notifications\FactureSoumiseNotification;
use App\Models\User;
use App\Mail\ValidationMail;
use App\Services\ExchangeRateService;
use App\Services\AttachmentStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Dompdf\Dompdf;
use Dompdf\Options;

class FactureController extends Controller
{
    /**
     * Ajouter une preuve d'exécution à une facture
     */
    public function ajouterPreuveExecution(Request $request, Facture $facture)
    {
        Gate::authorize('manageAttachments', $facture);
        $request->validate([
            'preuve_execution' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'preuve_execution_path' => 'nullable|string|max:500',
        ]);

        try {
            $path = $this->resolveAttachmentPath(
                $request,
                'preuve_execution',
                'preuve_execution_path',
                'factures/preuves_execution'
            );
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('factures.show', $facture)->with('error', $e->getMessage());
        }

        if ($path === null) {
            return redirect()->route('factures.show', $facture)
                ->with('error', 'Veuillez sélectionner un fichier.');
        }

        if ($facture->preuve_execution && Storage::disk('public')->exists($facture->preuve_execution)) {
            Storage::disk('public')->delete($facture->preuve_execution);
        }

        $facture->preuve_execution = $path;
        $facture->save();

        \App\Models\ActivityLog::log('ajout_preuve_execution', $facture, "Preuve d'exécution ajoutée à la facture #{$facture->numero}");

        return redirect()->route('factures.show', $facture)
            ->with('success', 'Preuve d\'exécution ajoutée avec succès.');
    }

    /**
     * Ajouter une pièce jointe à une facture déjà validée
     */
    public function ajouterPieceJointe(Request $request, Facture $facture)
    {
        Gate::authorize('manageAttachments', $facture);

        $request->validate([
            'piece_jointe' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'piece_jointe_path' => 'nullable|string|max:500',
        ]);

        try {
            $path = $this->resolveAttachmentPath(
                $request,
                'piece_jointe',
                'piece_jointe_path',
                'factures/pieces_jointes'
            );
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('factures.show', $facture)->with('error', $e->getMessage());
        }

        if ($path === null) {
            return redirect()->route('factures.show', $facture)
                ->with('error', 'Veuillez sélectionner un fichier.');
        }

        if ($facture->piece_jointe && Storage::disk('public')->exists($facture->piece_jointe)) {
            Storage::disk('public')->delete($facture->piece_jointe);
        }

        $facture->piece_jointe = $path;
        $facture->save();

        \App\Models\ActivityLog::log('ajout_piece_jointe', $facture, "Pièce jointe ajoutée à la facture #{$facture->numero}");

        return redirect()->route('factures.show', $facture)
            ->with('success', 'Pièce jointe ajoutée avec succès.');
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $query = Facture::visibleTo($user)->with(['emetteur', 'validateur']);


        // Filtres
        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }

        if ($request->filled('categorie')) {
            $categorieFiltre = $request->categorie;
            if ($categorieFiltre === 'Autre') {
                // Filtrer sur les catégories personnalisées
                $query->whereNotNull('categorie_personnalisee');
            } else {
                // Filtrer sur la catégorie normale
                $query->where(function($q) use ($categorieFiltre) {
                    $q->where('categorie', $categorieFiltre)
                      ->whereNull('categorie_personnalisee');
                });
            }
        }

        if ($request->filled('devise')) {
            $query->where('devise', $request->devise);
        }

        // Filtre par mois/année de date de dépense
        if ($request->filled('mois')) {
            $moisFiltre = (int) $request->mois;
            $anneeFiltre = $request->filled('annee') ? (int) $request->annee : now()->year;
            if ($moisFiltre >= 1 && $moisFiltre <= 12) {
                $query->whereMonth('date_depense', $moisFiltre)
                      ->whereYear('date_depense', $anneeFiltre);
            }
        } else {
            // Filtres par date début / date fin
            if ($request->filled('date_debut')) {
                $query->whereDate('date_depense', '>=', $request->date_debut);
            }

            if ($request->filled('date_fin')) {
                $query->whereDate('date_depense', '<=', $request->date_fin);
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('numero', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $factures = $query->latest()->paginate(15);

        // Récupérer les catégories pour le filtre
        $categories = Category::obtenirToutes();
        if (empty($categories)) {
            $categories = ['Fournitures', 'Services', 'Transport', 'Hébergement', 'Restauration'];
        }
        $categories[] = 'Autre';

        return view('factures.index', compact('factures', 'categories'));
    }

    public function create(Request $request)
    {
        Gate::authorize('create', Facture::class);

        $categories = Category::obtenirToutes();
        if (empty($categories)) {
            $categories = ['Fournitures', 'Services', 'Transport', 'Hébergement', 'Restauration'];
        }
        $categories[] = 'Autre';

        $tauxActuels = ExchangeRate::getRatesToCdf();
        $factureOrigine = null;

        if ($request->filled('retour_de')) {
            $factureOrigine = Facture::find($request->get('retour_de'));
            if ($factureOrigine && $factureOrigine->statut === 'validée') {
                Gate::authorize('view', $factureOrigine);
            } else {
                $factureOrigine = null;
            }
        }

        return view('factures.create', compact('categories', 'tauxActuels', 'factureOrigine'));
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Facture::class);

        $validated = $request->validate([
            'date_depense' => 'required|date',
            'montant' => 'required|numeric|min:0',
            'devise' => 'required|in:USD,CDF,EUR',
            'taux_vers_cdf' => 'required_unless:devise,CDF|nullable|numeric|min:0.0001',
            'categorie' => 'required_without:categorie_personnalisee|string|max:255|nullable',
            'categorie_personnalisee' => 'required_without:categorie|string|max:255|nullable',
            'code_kfw' => 'nullable|string|max:10',
            'categorie_auto' => 'nullable|string|max:255',
            'description' => 'required|string',
            'piece_jointe' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'piece_jointe_path' => 'nullable|string|max:500',
            'mode_paiement' => 'required|in:caisse,banque',
            'banque' => 'required_if:mode_paiement,banque|string|max:255|nullable',
            'facture_origine_id' => 'nullable|exists:factures,id',
        ]);
        if ($validated['devise'] === 'CDF') {
            $validated['taux_vers_cdf'] = 1.0;
        }

        $codeKfw = trim((string) ($validated['code_kfw'] ?? ''));
        if ($codeKfw !== '') {
            $validated['code_kfw'] = $codeKfw;
            $validated['categorie_auto'] = config('kfw_categories.mapping')[$codeKfw] ?? null;
        } else {
            $validated['code_kfw'] = null;
            $validated['categorie_auto'] = null;
        }

        // Si catégorie personnalisée est fournie, l'ajouter à la base de données
        if (!empty($validated['categorie_personnalisee'])) {
            // Ajouter la catégorie personnalisée à la base de données
            Category::trouverOuCreer($validated['categorie_personnalisee'], true);
            $validated['categorie'] = 'Autre';
        } else {
            // Incrémenter le compteur d'utilisation de la catégorie
            if (!empty($validated['categorie']) && $validated['categorie'] !== 'Autre') {
                Category::trouverOuCreer($validated['categorie'], false);
            }
            unset($validated['categorie_personnalisee']);
        }

        $facture = new Facture($validated);
        $facture->numero = Facture::generateNumero();
        $facture->emetteur_id = auth()->id();
        $facture->statut = 'brouillon';
        if (!empty($validated['facture_origine_id'])) {
            $facture->facture_origine_id = $validated['facture_origine_id'];
        }

        try {
            $attachmentPath = $this->resolveAttachmentPath(
                $request,
                'piece_jointe',
                'piece_jointe_path',
                'factures'
            );
            if ($attachmentPath !== null) {
                $facture->piece_jointe = $attachmentPath;
            }
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            \Log::error('Erreur upload pièce jointe à la création', [
                'error' => $e->getMessage(),
            ]);

            return back()
                ->withInput()
                ->with('error', 'La pièce jointe n\'a pas pu être enregistrée. Vérifiez la taille du fichier (max 10 Mo) et réessayez.');
        }

        $facture->save();

        $msg = $facture->facture_origine_id
            ? "Bon de retour #{$facture->numero} créé et lié au bon d'origine."
            : "Bon de paiement #{$facture->numero} créé avec succès.";
        ActivityLog::log('création', $facture, $msg);

        return redirect()->route('factures.show', $facture)
            ->with('success', $facture->facture_origine_id ? 'Bon de retour créé et lié au bon d\'origine.' : 'Bon de paiement créé avec succès.');
    }

    public function show(Facture $facture)
    {
        Gate::authorize('view', $facture);

        $facture->load(['emetteur', 'validateur', 'activityLogs.user', 'factureOrigine', 'bonsRetour']);

        return view('factures.show', compact('facture'));
    }

    public function edit(Facture $facture)
    {
        Gate::authorize('update', $facture);

        // Récupérer les catégories depuis la base de données
        $categories = Category::obtenirToutes();
        
        // Si aucune catégorie n'existe, utiliser les catégories par défaut
        if (empty($categories)) {
            $categories = ['Fournitures', 'Services', 'Transport', 'Hébergement', 'Restauration'];
        }
        
        // Ajouter "Autre" à la fin
        $categories[] = 'Autre';

        $tauxActuels = ExchangeRate::getRatesToCdf();

        return view('factures.edit', compact('facture', 'categories', 'tauxActuels'));
    }

    public function update(Request $request, Facture $facture)
    {
        Gate::authorize('update', $facture);

        $validated = $request->validate([
            'date_depense' => 'required|date',
            'montant' => 'required|numeric|min:0',
            'devise' => 'required|in:USD,CDF,EUR',
            'taux_vers_cdf' => 'required|numeric|min:0.0001',
            'categorie' => 'required_without:categorie_personnalisee|string|max:255|nullable',
            'categorie_personnalisee' => 'required_without:categorie|string|max:255|nullable',
            'code_kfw' => 'nullable|string|max:10',
            'categorie_auto' => 'nullable|string|max:255',
            'description' => 'required|string',
            'piece_jointe' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'piece_jointe_path' => 'nullable|string|max:500',
            'mode_paiement' => 'required|in:caisse,banque',
            'banque' => 'required|string|max:255',
        ]);

        // Si catégorie personnalisée est fournie, l'ajouter à la base de données
        if (!empty($validated['categorie_personnalisee'])) {
            // Ajouter la catégorie personnalisée à la base de données
            Category::trouverOuCreer($validated['categorie_personnalisee'], true);
            $validated['categorie'] = 'Autre';
        } else {
            // Incrémenter le compteur d'utilisation de la catégorie
            if (!empty($validated['categorie']) && $validated['categorie'] !== 'Autre') {
                Category::trouverOuCreer($validated['categorie'], false);
            }
            unset($validated['categorie_personnalisee']);
        }

        // Code compte : ne jamais écraser par du vide si le bon a déjà un code (pour garder le filtre charges mensuelles)
        $codeKfw = trim((string) ($validated['code_kfw'] ?? ''));
        if ($codeKfw === '' && $facture->code_kfw !== null && $facture->code_kfw !== '') {
            unset($validated['code_kfw'], $validated['categorie_auto']);
        } else {
            if ($codeKfw !== '') {
                $kfwMapping = config('kfw_categories.mapping');
                $validated['code_kfw'] = $codeKfw;
                $validated['categorie_auto'] = $kfwMapping[$codeKfw] ?? null;
            } else {
                $validated['code_kfw'] = null;
                $validated['categorie_auto'] = null;
            }
        }

        if ($request->hasFile('piece_jointe') || $request->filled('piece_jointe_path')) {
            if ($facture->piece_jointe) {
                Storage::disk('public')->delete($facture->piece_jointe);
            }

            try {
                $validated['piece_jointe'] = $this->resolveAttachmentPath(
                    $request,
                    'piece_jointe',
                    'piece_jointe_path',
                    'factures'
                );
            } catch (\InvalidArgumentException $e) {
                return back()->withInput()->with('error', $e->getMessage());
            }
        }

        unset($validated['piece_jointe_path']);

        $facture->update($validated);

        ActivityLog::log('modification', $facture, "Bon de paiement #{$facture->numero} modifié");

        return redirect()->route('factures.show', $facture)
            ->with('success', 'Bon de paiement mis à jour avec succès');
    }

    /**
     * Mettre à jour uniquement le taux de change d'un bon (via AJAX).
     */
    public function updateTaux(Request $request, Facture $facture)
    {
        Gate::authorize('updateTaux', $facture);

        $validated = $request->validate([
            'taux_vers_cdf' => 'required|numeric|min:0.0001',
        ]);

        $ancienTaux = $facture->taux_vers_cdf;
        $facture->taux_vers_cdf = $validated['taux_vers_cdf'];
        $facture->save();

        ActivityLog::log('modification_taux', $facture, 
            "Taux mis à jour de {$ancienTaux} à {$facture->taux_vers_cdf} pour le bon #{$facture->numero}");

        return response()->json([
            'success' => true,
            'message' => 'Taux mis à jour avec succès',
            'nouveau_taux' => $facture->taux_vers_cdf
        ]);
    }

    /**
     * Récupérer le taux suggéré pour une facture basée sur sa date de dépense.
     */
    public function getTauxSuggeré(Facture $facture)
    {
        Gate::authorize('view', $facture);

        if (!$facture->date_depense || !$facture->devise || $facture->devise === 'CDF') {
            return response()->json([
                'success' => false,
                'message' => 'Impossible de récupérer un taux suggéré (date ou devise manquante)'
            ]);
        }

        $tauxSuggeré = ExchangeRateService::getRateForDate($facture->devise, $facture->date_depense);

        return response()->json([
            'success' => true,
            'taux_suggere' => $tauxSuggeré,
            'message' => $tauxSuggeré ? "Taux suggéré trouvé : {$tauxSuggeré}" : 'Aucun taux trouvé pour cette période'
        ]);
    }

    /**
     * Mettre à jour le code compte (KfW) sur un bon, y compris validé.
     */
    public function updateCodeKfw(Request $request, Facture $facture)
    {
        Gate::authorize('updateCodeKfw', $facture);

        $validated = $request->validate([
            'code_kfw' => 'nullable|string|max:10',
        ]);

        $codeKfw = trim((string) ($validated['code_kfw'] ?? ''));
        if ($codeKfw === '') {
            $facture->code_kfw = null;
            $facture->categorie_auto = null;
        } else {
            $facture->code_kfw = $codeKfw;
            $facture->categorie_auto = config('kfw_categories.mapping')[$codeKfw] ?? null;
        }

        $facture->save();

        ActivityLog::log('modification_code_kfw', $facture, "Code compte mis à jour pour le bon #{$facture->numero}");

        return redirect()->route('factures.show', $facture)
            ->with('success', 'Code compte enregistré avec succès.');
    }

    public function destroy(Facture $facture)
    {
        Gate::authorize('delete', $facture);

        if ($facture->piece_jointe) {
            Storage::disk('public')->delete($facture->piece_jointe);
        }

        ActivityLog::log('suppression', $facture, "Bon de paiement #{$facture->numero} supprimé");

        $facture->delete();

        return redirect()->route('factures.index')
            ->with('success', 'Bon de paiement supprimé avec succès');
    }

    public function soumettre(Facture $facture)
    {
        Gate::authorize('soumettre', $facture);

        $facture->statut = 'soumise';
        $facture->save();

        ActivityLog::log('soumission', $facture, "Bon de paiement #{$facture->numero} soumis pour validation");

        // Récupérer tous les validateurs
        $validateurs = User::whereIn('role', ['validateur', 'admin'])->get();

        // Compteurs pour le feedback
        $emailsEnvoyes = 0;
        $emailsEchoues = 0;
        $emailsDestinataires = [];

        // Créer une validation et envoyer un email à chaque validateur
        foreach ($validateurs as $validateur) {
            // Créer la validation avec token unique
            $validation = Validation::create([
                'facture_id' => $facture->id,
                'validator_id' => $validateur->id,
                'status' => 'pending',
                'token' => Validation::generateToken(),
            ]);

            // Envoyer l'email de validation
            try {
                $email = $validateur->getEmailForValidation();
                $emailsDestinataires[] = $email;
                
                \Log::info("Tentative d'envoi d'email de validation", [
                    'to' => $email,
                    'facture_id' => $facture->id,
                    'validator_id' => $validateur->id,
                ]);
                
                Mail::to($email)->send(new ValidationMail($facture, $validation));
                
                $emailsEnvoyes++;
                
                \Log::info("Email de validation envoyé avec succès", [
                    'to' => $email,
                    'facture_id' => $facture->id,
                ]);
            } catch (\Exception $e) {
                $emailsEchoues++;
                
                // Logger l'erreur mais continuer pour les autres validateurs
                \Log::error('Erreur envoi email validation', [
                    'to' => $email ?? 'non défini',
                    'facture_id' => $facture->id,
                    'validator_id' => $validateur->id,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }

        // Notifier aussi via le système de notifications existant
        foreach ($validateurs as $validateur) {
            $validateur->notify(new FactureSoumiseNotification($facture));
        }

        // Message de retour selon le résultat
        $message = 'Bon de paiement soumis avec succès.';
        
        if ($emailsEnvoyes > 0 && $emailsEchoues == 0) {
            // Tous les emails ont été envoyés
            $message .= ' Les validateurs ont été notifiés par email.';
        } elseif ($emailsEnvoyes > 0 && $emailsEchoues > 0) {
            // Certains emails ont échoué
            $message .= " {$emailsEnvoyes} notification(s) par email envoyée(s) avec succès, mais {$emailsEchoues} notification(s) n'a/ont pas pu être envoyée(s). Vérifiez la configuration email.";
        } elseif ($emailsEchoues > 0 && $emailsEnvoyes == 0) {
            // Aucun email n'a été envoyé
            $message .= ' ATTENTION: Les notifications par email n\'ont pas pu être envoyées. Vérifiez la configuration email dans le fichier .env.';
        } else {
            // Aucun validateur
            $message .= ' Aucun validateur trouvé.';
        }

        return redirect()->route('factures.show', $facture)
            ->with($emailsEchoues > 0 ? 'warning' : 'success', $message);
    }

    public function imprimer(Facture $facture)
    {
        Gate::authorize('imprimer', $facture);

        ActivityLog::log('impression', $facture, "Bon de paiement #{$facture->numero} imprimé");

        $dompdf = $this->generatePdf($facture);

        // Afficher dans le navigateur
        return $dompdf->stream("bon-de-paiement-{$facture->numero}.pdf");
    }

    public function telecharger(Facture $facture)
    {
        Gate::authorize('imprimer', $facture);

        ActivityLog::log('téléchargement', $facture, "Bon de paiement #{$facture->numero} téléchargé");

        $dompdf = $this->generatePdf($facture);

        // Forcer le téléchargement
        return $dompdf->stream("bon-de-paiement-{$facture->numero}.pdf", ['Attachment' => true]);
    }

    /**
     * Afficher/télécharger la pièce jointe d'une facture
     */
    public function voirPieceJointe(Facture $facture)
    {
        // Vérifier que l'utilisateur peut voir cette facture
        Gate::authorize('view', $facture);

        if (!$facture->piece_jointe) {
            return redirect()->route('factures.show', $facture)
                ->with('error', 'Aucune pièce jointe disponible pour ce bon de paiement.');
        }

        if (!Storage::disk('public')->exists($facture->piece_jointe)) {
            return redirect()->route('factures.show', $facture)
                ->with('error', 'Le fichier n\'existe plus.');
        }

        $filePath = Storage::disk('public')->path($facture->piece_jointe);
        $mimeType = Storage::disk('public')->mimeType($facture->piece_jointe);
        $fileName = 'piece-jointe-' . $facture->numero . '.' . pathinfo($facture->piece_jointe, PATHINFO_EXTENSION);

        return response()->file($filePath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . $fileName . '"',
        ]);
    }

    /**
     * Générer le PDF pour une facture
     */
    private function generatePdf(Facture $facture): Dompdf
    {
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $html = view('factures.pdf', compact('facture'))->render();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf;
    }

    /**
     * Exporter la liste des bons de paiement en PDF (afficher dans le navigateur)
     */
    public function exporterListe(Request $request)
    {
        $factures = $this->getFilteredFactures($request);
        $filters = $this->getActiveFilters($request);
        
        $dompdf = $this->generateListePdf($factures, $filters);
        $filename = $this->generateListeFilename($filters);

        ActivityLog::log('export_liste', null, "Liste des bons de paiement exportée (impression)");

        return $dompdf->stream($filename);
    }

    /**
     * Télécharger la liste des bons de paiement en PDF
     */
    public function telechargerListe(Request $request)
    {
        $factures = $this->getFilteredFactures($request);
        $filters = $this->getActiveFilters($request);
        
        $dompdf = $this->generateListePdf($factures, $filters);
        $filename = $this->generateListeFilename($filters);

        ActivityLog::log('export_liste', null, "Liste des bons de paiement téléchargée");

        return $dompdf->stream($filename, ['Attachment' => true]);
    }

    /**
     * Récupérer les factures filtrées pour l'export
     */
    private function getFilteredFactures(Request $request)
    {
        $user = auth()->user();
        $query = Facture::visibleTo($user)->with(['emetteur', 'validateur']);



        // Filtres
        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }

        if ($request->filled('categorie')) {
            $query->where('categorie', $request->categorie);
        }

        if ($request->filled('devise')) {
            $query->where('devise', $request->devise);
        }

        if ($request->filled('date_debut')) {
            $query->whereDate('date_depense', '>=', $request->date_debut);
        }

        if ($request->filled('date_fin')) {
            $query->whereDate('date_depense', '<=', $request->date_fin);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('numero', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        return $query->latest()->get();
    }

    /**
     * Récupérer les filtres actifs pour l'affichage
     */
    private function getActiveFilters(Request $request): array
    {
        return [
            'statut' => $request->statut,
            'categorie' => $request->categorie,
            'devise' => $request->devise,
            'date_debut' => $request->date_debut,
            'date_fin' => $request->date_fin,
            'search' => $request->search,
        ];
    }

    /**
     * Générer le nom de fichier pour la liste
     */
    private function generateListeFilename(array $filters): string
    {
        $date = now()->format('Y-m-d');
        $time = now()->format('His');
        $userId = auth()->id();
        
        $parts = ['liste-bons-paiement'];
        
        // Ajouter les dates de filtre si présentes
        if (!empty($filters['date_debut']) && !empty($filters['date_fin'])) {
            $parts[] = 'du-' . $filters['date_debut'] . '-au-' . $filters['date_fin'];
        } elseif (!empty($filters['date_debut'])) {
            $parts[] = 'depuis-' . $filters['date_debut'];
        } elseif (!empty($filters['date_fin'])) {
            $parts[] = 'jusqua-' . $filters['date_fin'];
        }
        
        // Ajouter le statut si filtré
        if (!empty($filters['statut'])) {
            $parts[] = $filters['statut'];
        }
        
        // Ajouter la date d'export et l'ID unique
        $parts[] = $date;
        $parts[] = $time;
        $parts[] = 'u' . $userId;
        
        return implode('_', $parts) . '.pdf';
    }

    /**
     * Générer le PDF pour la liste des factures
     */
    private function generateListePdf($factures, array $filters): Dompdf
    {
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        
        $user = auth()->user();
        $totaux = [
            'USD' => $factures->where('devise', 'USD')->sum('montant'),
            'CDF' => $factures->where('devise', 'CDF')->sum('montant'),
        ];
        
        $html = view('factures.liste-pdf', compact('factures', 'filters', 'user', 'totaux'))->render();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return $dompdf;
    }

    private function resolveAttachmentPath(
        Request $request,
        string $fileField,
        string $pathField,
        string $directory
    ): ?string {
        if ($request->filled($pathField)) {
            return AttachmentStorageService::consumeTempPath($request->input($pathField));
        }

        if ($request->hasFile($fileField)) {
            return AttachmentStorageService::storeUploadedFile($request->file($fileField), $directory);
        }

        return null;
    }
}
