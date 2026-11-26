<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AttachmentStorageService
{
    public const ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png'];

    public const MAX_BYTES = 10 * 1024 * 1024;

    public static function storeUploadedFile(UploadedFile $file, string $directory = 'factures'): string
    {
        self::assertAllowedFile($file->getClientOriginalName(), $file->getSize());

        Storage::disk('public')->makeDirectory($directory);

        return $file->store($directory, 'public');
    }

    public static function storeFromBase64(string $base64, string $filename, string $directory = 'factures'): string
    {
        $decoded = base64_decode($base64, true);
        if ($decoded === false) {
            throw new InvalidArgumentException('Contenu du fichier invalide.');
        }

        self::assertAllowedFile($filename, strlen($decoded));

        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $storedName = Str::uuid()->toString() . '.' . $extension;
        $path = trim($directory, '/') . '/' . $storedName;

        Storage::disk('public')->makeDirectory($directory);
        Storage::disk('public')->put($path, $decoded);

        return $path;
    }

    public static function registerTempPath(string $path): void
    {
        $key = self::sessionKey();
        $paths = session($key, []);
        $paths[] = $path;
        session([$key => array_values(array_unique($paths))]);
    }

    public static function consumeTempPath(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        $key = self::sessionKey();
        $paths = session($key, []);

        if (!in_array($path, $paths, true)) {
            throw new InvalidArgumentException('Fichier non autorisé ou expiré. Veuillez le téléverser à nouveau.');
        }

        if (!Storage::disk('public')->exists($path)) {
            throw new InvalidArgumentException('Le fichier n\'existe plus. Veuillez le téléverser à nouveau.');
        }

        session([$key => array_values(array_filter($paths, fn ($stored) => $stored !== $path))]);

        return $path;
    }

    private static function sessionKey(): string
    {
        return 'uploaded_files.' . auth()->id();
    }

    private static function assertAllowedFile(string $filename, int $size): void
    {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new InvalidArgumentException('Format non autorisé. Utilisez PDF, JPG ou PNG.');
        }

        if ($size <= 0 || $size > self::MAX_BYTES) {
            throw new InvalidArgumentException('Fichier trop volumineux (maximum 10 Mo).');
        }
    }
}
