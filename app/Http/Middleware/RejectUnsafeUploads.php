<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

/**
 * Filtre central des fichiers envoyés (toutes les routes web et API).
 *
 * Les contrôleurs enregistrent les fichiers avec l'extension fournie par le client
 * (getClientOriginalExtension). Sans ce filtre, un fichier "x.php" déposé via un
 * formulaire KYC ou photo de profil devient un webshell exécutable (incident du 2026-12-18).
 *
 * Règles : extension finale dans une liste blanche, aucun segment exécutable dans le nom
 * (x.php.jpg), et aucun marqueur de code PHP au début du contenu.
 */
class RejectUnsafeUploads
{
    private const ALLOWED = [
        'jpg', 'jpeg', 'jpe', 'png', 'gif', 'webp', 'bmp', 'heic', 'heif',
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt', 'vcf',
    ];

    private const DANGEROUS_SEGMENT = '/^(php\d*|phtml|pht|phps|phar|pl|py|cgi|sh|bash|asp|aspx|jsp|jspx|exe|dll|bat|cmd|htaccess|htpasswd|ini|html?|xhtml|svg|xml|js|mjs)$/i';

    public function handle(Request $request, Closure $next)
    {
        foreach ($this->collect($request->allFiles()) as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            if ($reason = $this->rejectReason($file)) {
                Log::warning('Upload refusé', [
                    'reason' => $reason,
                    'name'   => mb_substr((string) $file->getClientOriginalName(), 0, 120),
                    'ip'     => $request->ip(),
                    'path'   => $request->path(),
                ]);

                return response()->json([
                    'success' => false,
                    'status'  => false,
                    'message' => 'Type de fichier non autorisé. Formats acceptés : images (jpg, png, gif, webp), PDF et documents bureautiques.',
                ], 422);
            }
        }

        return $next($request);
    }

    private function rejectReason(UploadedFile $file): ?string
    {
        $name = (string) $file->getClientOriginalName();
        $name = str_replace(['\\', "\0"], ['/', ''], $name);
        $base = basename($name);

        $parts = explode('.', $base);
        $segments = array_slice($parts, 1); // tout ce qui suit le premier point
        if ($base !== '' && $base[0] === '.') {
            return 'nom caché';
        }

        foreach ($segments as $segment) {
            if (preg_match(self::DANGEROUS_SEGMENT, trim($segment))) {
                return 'extension dangereuse: ' . $segment;
            }
        }

        $ext = strtolower($file->getClientOriginalExtension());
        if ($ext !== '' && ! in_array($ext, self::ALLOWED, true)) {
            return 'extension non autorisée: ' . $ext;
        }

        // Fichier sans extension (certains appareils) : accepté seulement si c'est vraiment une image ou un PDF
        if ($ext === '') {
            $mime = '';
            try {
                $mime = (string) $file->getMimeType();
            } catch (\Throwable $e) {
            }
            if (! (str_starts_with($mime, 'image/') && ! str_contains($mime, 'svg')) && $mime !== 'application/pdf') {
                return 'sans extension et type non autorisé: ' . $mime;
            }
        }

        // Aucun marqueur de code PHP en début de fichier (polyglotte image/PHP)
        $path = $file->getRealPath();
        if ($path && is_readable($path)) {
            $head = @file_get_contents($path, false, null, 0, 262144);
            if ($head !== false && preg_match('/<\?(php|=)|<script\b/i', $head)) {
                return 'code exécutable détecté';
            }
        }

        return null;
    }

    private function collect($files): array
    {
        $out = [];
        foreach ((array) $files as $file) {
            if (is_array($file)) {
                $out = array_merge($out, $this->collect($file));
            } else {
                $out[] = $file;
            }
        }

        return $out;
    }
}
