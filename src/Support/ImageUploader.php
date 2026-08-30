<?php

declare(strict_types=1);

namespace App\Support;

use Psr\Http\Message\UploadedFileInterface;
use RuntimeException;

/**
 * Valide et enregistre une image uploadée depuis le back-office.
 * - vérifie le type MIME réel (pas l'extension fournie par le navigateur)
 * - re-encode l'image via GD (supprime tout payload caché dans le fichier)
 * - génère un nom de fichier aléatoire (aucune donnée utilisateur dans le nom)
 */
final class ImageUploader
{
    private const ALLOWED_MIME = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const MAX_BYTES = 5 * 1024 * 1024; // 5 Mo

    public function __construct(private string $targetDirectory)
    {
    }

    public function store(UploadedFileInterface $file): string
    {
        if ($file->getError() !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Échec de l\'upload du fichier.');
        }

        if ($file->getSize() === null || $file->getSize() > self::MAX_BYTES) {
            throw new RuntimeException('Image trop volumineuse (5 Mo max).');
        }

        $tmpPath = $file->getStream()->getMetadata('uri');
        $realMime = mime_content_type($tmpPath) ?: '';

        if (!isset(self::ALLOWED_MIME[$realMime])) {
            throw new RuntimeException('Format d\'image non autorisé (jpg, png, webp uniquement).');
        }

        $image = match ($realMime) {
            'image/jpeg' => imagecreatefromjpeg($tmpPath),
            'image/png' => imagecreatefrompng($tmpPath),
            'image/webp' => imagecreatefromwebp($tmpPath),
            default => false,
        };

        if ($image === false) {
            throw new RuntimeException('Fichier image corrompu ou invalide.');
        }

        if (!is_dir($this->targetDirectory)) {
            mkdir($this->targetDirectory, 0755, true);
        }

        $extension = self::ALLOWED_MIME[$realMime];
        $filename = bin2hex(random_bytes(16)) . '.' . $extension;
        $destination = rtrim($this->targetDirectory, '/') . '/' . $filename;

        $saved = match ($extension) {
            'jpg' => imagejpeg($image, $destination, 85),
            'png' => imagepng($image, $destination, 6),
            'webp' => imagewebp($image, $destination, 85),
            default => false,
        };

        imagedestroy($image);

        if (!$saved) {
            throw new RuntimeException('Impossible d\'enregistrer l\'image.');
        }

        return $filename;
    }
}
