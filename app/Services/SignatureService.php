<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class SignatureService
{
    private const MAX_BYTES = 2 * 1024 * 1024; // 2 MB

    /**
     * Decode and persist a base64-encoded signature image onto the public disk.
     */
    public function storeBase64(string $dataUri): string
    {
        if (! preg_match('/^data:image\/(png|jpeg|webp);base64,(.+)$/s', trim($dataUri), $matches)) {
            throw new InvalidArgumentException('Format tanda tangan digital tidak valid.');
        }

        $extension = $matches[1] === 'jpeg' ? 'jpg' : $matches[1];
        $binary = base64_decode($matches[2], true);

        if ($binary === false || strlen($binary) === 0) {
            throw new InvalidArgumentException('Data tanda tangan digital tidak dapat dibaca.');
        }

        if (strlen($binary) > self::MAX_BYTES) {
            throw new InvalidArgumentException('Ukuran tanda tangan melebihi batas maksimal 2 MB.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo->buffer($binary);
        $allowedMimes = [
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
        ];

        if (! isset($allowedMimes[$detectedMime])) {
            throw new InvalidArgumentException('File tanda tangan harus berupa gambar PNG, JPG, atau WEBP.');
        }

        $extension = $allowedMimes[$detectedMime];
        $directory = 'signatures/' . now()->format('Y/m');
        $filename = 'sig-' . Str::uuid() . '.' . $extension;
        $path = $directory . '/' . $filename;

        Storage::disk('public')->put($path, $binary);

        return $path;
    }

    /**
     * Remove a stored signature file if it exists.
     */
    public function delete(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
