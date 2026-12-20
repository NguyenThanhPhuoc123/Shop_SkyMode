<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;

final class UploadService
{
    public function uploadsDir(): string
    {
        $dir = (string) Config::get('app.paths.uploads', dirname(__DIR__, 2) . '/storage/uploads');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    /**
     * @param array<string, mixed>|null $file
     */
    public function storeSingle(?array $file): ?string
    {
        if ($file === null || empty($file['name']) || empty($file['tmp_name'])) {
            return null;
        }
        if (isset($file['error']) && (int) $file['error'] !== UPLOAD_ERR_OK) {
            return null;
        }

        $safeName = $this->sanitizeFilename((string) $file['name']);
        $filename = time() . '_' . $safeName;
        $target = $this->uploadsDir() . '/' . $filename;

        if (@move_uploaded_file((string) $file['tmp_name'], $target)) {
            @chmod($target, 0644);
            return $filename;
        }

        return null;
    }

    /**
     * @param array<string, mixed>|null $files
     * @return array<int, string>
     */
    public function storeMultiple(?array $files): array
    {
        $stored = [];
        if ($files === null || empty($files['name']) || !is_array($files['name'])) {
            return $stored;
        }

        foreach ($files['tmp_name'] as $key => $tmpName) {
            $name = (string) ($files['name'][$key] ?? '');
            $error = (int) ($files['error'][$key] ?? UPLOAD_ERR_NO_FILE);
            if ($name === '' || $tmpName === '' || $error !== UPLOAD_ERR_OK) {
                continue;
            }

            $filename = time() . '_' . $key . '_' . $this->sanitizeFilename($name);
            $target = $this->uploadsDir() . '/' . $filename;
            if (@move_uploaded_file((string) $tmpName, $target)) {
                @chmod($target, 0644);
                $stored[] = $filename;
            }
        }

        return $stored;
    }

    /**
     * @return array{path: string, mime: string}|null
     */
    public function resolvePublicFile(string $filename): ?array
    {
        $safe = basename(rawurldecode($filename));
        if ($safe === '' || $safe === '.' || $safe === '..') {
            return null;
        }

        $fullPath = $this->uploadsDir() . '/' . $safe;
        if (!is_file($fullPath)) {
            return null;
        }

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $mimeMap = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'svg' => 'image/svg+xml',
            'ico' => 'image/x-icon',
            'avif' => 'image/avif',
        ];

        $mime =
            $mimeMap[$ext] ??
            (function_exists('mime_content_type')
                ? (mime_content_type($fullPath) ?:
                'application/octet-stream')
                : 'application/octet-stream');

        return [
            'path' => $fullPath,
            'mime' => $mime,
        ];
    }

    private function sanitizeFilename(string $filename): string
    {
        $base = basename($filename);
        return preg_replace('/[^a-zA-Z0-9._@-]/', '_', $base) ?: 'file.bin';
    }
}
