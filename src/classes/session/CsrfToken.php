<?php

declare(strict_types=1);

namespace iutnc\deefy\session;

use iutnc\deefy\exception\AuthzException;

/**
 * Jeton anti-CSRF pour les formulaires.
 */
class CsrfToken
{
    private const CLE = 'csrf_token';

    public static function get(): string
    {
        if (empty($_SESSION[self::CLE])) {
            $_SESSION[self::CLE] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::CLE];
    }

    public static function champ(): string
    {
        return '<input type="hidden" name="csrf" value="' . self::get() . '">';
    }

    public static function verifier(?string $jeton): void
    {
        if ($jeton === null || empty($_SESSION[self::CLE]) || !hash_equals($_SESSION[self::CLE], $jeton)) {
            throw new AuthzException('Requête invalide (jeton de sécurité incorrect), veuillez réessayer.');
        }
    }
}
