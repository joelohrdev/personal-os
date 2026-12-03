<?php

namespace App\Domains\Documents\Support;

use Illuminate\Http\UploadedFile;

/**
 * Last line of checks before a file is kept. There is no antivirus engine on this server,
 * so this rejects what is most likely to be dangerous: markup or script content inside a
 * file that claims to be a document or image. Files are also only ever served as downloads
 * with nosniff, never rendered by the app.
 */
class UploadScanner
{
    /**
     * Patterns that never belong in an allowed document: markup and script, and PDF actions
     * that run code or launch programs when the file is opened.
     */
    private const array SUSPICIOUS = [
        '/<\s*script\b/i', '/<\s*html\b/i', '/<\s*svg\b/i', '/<\?php/i', '/<\s*iframe\b/i', '/javascript\s*:/i',
        '/\/(JavaScript|JS|Launch|EmbeddedFile)\b/',
    ];

    /** Binary formats whose compressed bodies can contain those bytes by chance. */
    private const array BINARY_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/heic', 'image/heif', 'application/zip',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];

    public function isSafe(UploadedFile $file): bool
    {
        $mime = (string) $file->getMimeType();

        if (in_array($mime, self::BINARY_TYPES, true)) {
            return true;
        }

        $contents = file_get_contents($file->getRealPath());

        if ($contents === false) {
            return false;
        }

        foreach (self::SUSPICIOUS as $pattern) {
            if (preg_match($pattern, $contents) === 1) {
                return false;
            }
        }

        return true;
    }
}
