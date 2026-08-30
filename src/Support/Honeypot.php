<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Anti-spam simple pour le formulaire de contact public, sans dépendance externe :
 * - un champ caché ("site_url") que seul un bot remplira
 * - un délai minimum entre le rendu du formulaire et sa soumission
 */
final class Honeypot
{
    private const MIN_FILL_SECONDS = 2;

    public static function isBot(array $formData): bool
    {
        if (!empty($formData['website'] ?? '')) {
            return true; // champ piège rempli
        }

        $renderedAt = (int) ($formData['form_rendered_at'] ?? 0);
        if ($renderedAt === 0 || (time() - $renderedAt) < self::MIN_FILL_SECONDS) {
            return true; // soumis trop vite pour être humain
        }

        return false;
    }
}
