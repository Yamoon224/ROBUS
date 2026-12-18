<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Contrôle des codes à usage unique (OTP) : comparaison stricte et limitation d'essais.
 *
 * Avant l'incident du 2026-12-18, la vérification était `$user->verification_code != $request->code` :
 * un code vide ou nul passait quand le champ était vide en base, sans limite d'essais.
 */
class Otp
{
    public const MAX_ATTEMPTS = 5;
    public const LOCK_MINUTES = 15;

    /** Vrai seulement si les deux valeurs sont non vides et identiques. */
    public static function matches($stored, $given): bool
    {
        $stored = trim((string) $stored);
        $given = trim((string) $given);

        return $stored !== '' && $given !== '' && hash_equals($stored, $given);
    }

    public static function key(string $scope, $identifier): string
    {
        return 'otp:' . $scope . ':' . sha1(strtolower(trim((string) $identifier)));
    }

    public static function locked(string $key): bool
    {
        return (int) Cache::get($key, 0) >= self::MAX_ATTEMPTS;
    }

    public static function fail(string $key): void
    {
        Cache::add($key, 0, now()->addMinutes(self::LOCK_MINUTES));
        Cache::increment($key);
    }

    public static function clear(string $key): void
    {
        Cache::forget($key);
    }
}
