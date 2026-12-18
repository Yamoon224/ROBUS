<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Protège d'un seul endroit les routes d'exploitation qui lançaient des commandes Artisan
 * (vidage de cache, file d'attente, logs...) ou la génération de QR codes sans aucune
 * authentification (incident du 2026-12-18).
 *
 *  - routes "ops" : jeton CRON_TOKEN obligatoire (?token=...), refus si CRON_TOKEN est vide ;
 *  - /qr-codes/* : utilisateur web connecté obligatoire.
 *
 * Les routes qui ont déjà leur propre contrôle (cron/pixel-sync, cron/sms-delivery,
 * clear-route-robus, delete-all-jobs) ne sont pas listées ici.
 */
class ProtectOpsRoutes
{
    private const OPS = [
        'clear-config-robus',
        'clear-cache-robus',
        'clear-queue-robus',
        'clear-cache-route-list',
        'clear-view-mon_bara',
        'clear-route-mon_bara',
        'reads_notifications',
        'reads_applications',
        'reads_application_web',
        'clear_log',
        'secure-link-storage',
        'deploy-cache',
        'code_qr_applications',
        'process-queue',
    ];

    public function handle(Request $request, Closure $next)
    {
        if ($request->is(self::OPS)) {
            $expected = (string) env('CRON_TOKEN', '');
            $given = (string) $request->query('token', '');

            if ($expected === '' || ! hash_equals($expected, $given)) {
                abort(404);
            }
        }

        if ($request->is('qr-codes/*') && ! Auth::guard('web')->check()) {
            abort(403);
        }

        return $next($request);
    }
}
