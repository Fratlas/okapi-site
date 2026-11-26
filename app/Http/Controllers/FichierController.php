<?php

namespace App\Http\Controllers;

use App\Services\AttachmentStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class FichierController extends Controller
{
    /**
     * Stocke un fichier via JSON (base64) pour contourner le blocage ModSecurity
     * des hébergeurs sur les requêtes multipart contenant des PDF.
     */
    public function store(Request $request)
    {
        $request->validate([
            'filename' => 'required|string|max:255',
            'file_base64' => 'required|string',
            'directory' => 'nullable|string|max:100',
        ]);

        $directory = $request->input('directory', 'factures');
        if (!in_array($directory, ['factures', 'factures/pieces_jointes', 'factures/preuves_execution'], true)) {
            $directory = 'factures';
        }

        try {
            $path = AttachmentStorageService::storeFromBase64(
                $request->input('file_base64'),
                $request->input('filename'),
                $directory
            );

            AttachmentStorageService::registerTempPath($path);

            return response()->json([
                'success' => true,
                'path' => $path,
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            Log::error('Erreur stockage fichier base64', [
                'user_id' => auth()->id(),
                'filename' => $request->input('filename'),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Impossible d\'enregistrer le fichier. Réessayez ou contactez l\'administrateur.',
            ], 500);
        }
    }
}
