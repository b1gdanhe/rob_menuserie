<?php

declare(strict_types=1);

namespace App\Support;

final class Flash
{
    public static function set(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    /** Récupère le message flash et le supprime (affiché une seule fois). */
    public static function consume(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        return $flash;
    }
}
