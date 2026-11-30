<?php

namespace App\Console\Commands;

use App\Models\SmsDelivery;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CheckSmsDelivery extends Command
{
    protected $signature = 'sms:check-delivery {--minutes=30 : Fenêtre de suivi après envoi}';
    protected $description = 'Vérifie le statut de livraison des SMS smspro et renvoie avec le sender de repli (ROBUS) en cas d\'échec opérateur';

    private const MAX_CHECKS = 6;

    public function handle(): int
    {
        $pending = SmsDelivery::where('status', 'pending')
            ->whereNotNull('uid')
            ->where('created_at', '<=', now()->subSeconds(20))
            ->where('created_at', '>=', now()->subMinutes((int) $this->option('minutes')))
            ->orderBy('id')
            ->limit(200)
            ->get();

        // Ceux dépassant la fenêtre de suivi sans réponse exploitable sont abandonnés
        SmsDelivery::where('status', 'pending')
            ->where('created_at', '<', now()->subMinutes((int) $this->option('minutes')))
            ->update(['status' => 'gave_up']);

        foreach ($pending as $sms) {
            try {
                $res = Http::timeout(15)->get("https://app.smspro.africa/api/http/sms/{$sms->uid}", [
                    'api_token' => $sms->api_token,
                ]);
            } catch (\Throwable $e) {
                Log::warning('sms:check-delivery — exception', ['id' => $sms->id, 'error' => $e->getMessage()]);
                continue;
            }

            $json = $res->json();
            $raw = is_array($json)
                ? (string) ($json['data']['status'] ?? $json['data']['delivery_status'] ?? $json['status'] ?? '')
                : '';
            $providerStatus = strtolower($raw . ' ' . ($json['data']['error'] ?? '') . ' ' . ($json['message'] ?? ''));

            $sms->checks++;
            $sms->last_checked_at = now();
            $sms->provider_status = mb_substr($raw ?: $res->body(), 0, 250);

            if (str_contains($providerStatus, 'deliver') && ! str_contains($providerStatus, 'undeliver')) {
                $sms->status = 'delivered';
            } elseif (preg_match('/fail|undeliver|reject|expired|erd\||error|invalid|blocked/', $providerStatus)) {
                $this->resendWithFallback($sms);
            } elseif ($sms->checks >= self::MAX_CHECKS) {
                $sms->status = 'gave_up';
            }

            $sms->save();
        }

        return self::SUCCESS;
    }

    private function resendWithFallback(SmsDelivery $sms): void
    {
        $fallback = $sms->fallback_sender ?: 'ROBUS';

        Log::warning('sms:check-delivery — échec de livraison, repli', [
            'id' => $sms->id,
            'sender' => $sms->sender,
            'fallback' => $fallback,
            'provider_status' => $sms->provider_status,
        ]);

        try {
            $res = Http::timeout(30)->get("https://app.smspro.africa/api/http/sms/send", [
                'recipient' => $sms->recipient,
                'sender_id' => $fallback,
                'message' => $sms->message,
                'api_token' => $sms->api_token,
            ]);
            if (! $res->successful()) {
                throw new \RuntimeException('smspro HTTP ' . $res->status() . ' ' . $res->body());
            }
            $json = $res->json();
            $uid = is_array($json) ? ($json['data']['uid'] ?? $json['data']['id'] ?? null) : null;

            SmsDelivery::create([
                'uid' => is_scalar($uid) ? (string) $uid : null,
                'recipient' => $sms->recipient,
                'message' => $sms->message,
                'sender' => $fallback,
                'api_token' => $sms->api_token,
                'fallback_sender' => $fallback,
                'is_fallback' => true,
                'status' => 'delivered', // dernier recours : pas de second repli
            ]);
            $sms->status = 'fallback_sent';
        } catch (\Throwable $e) {
            Log::error('sms:check-delivery — repli impossible', ['id' => $sms->id, 'error' => $e->getMessage()]);
            // reste en pending, sera retenté au prochain passage (limité par MAX_CHECKS)
            if ($sms->checks >= self::MAX_CHECKS) {
                $sms->status = 'gave_up';
            }
        }
    }
}
