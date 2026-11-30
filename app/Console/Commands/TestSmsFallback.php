<?php

namespace App\Console\Commands;

use App\Models\SmsDelivery;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class TestSmsFallback extends Command
{
    protected $signature = 'sms:test-fallback {phone : Numéro CI (10 chiffres)} {--sender=ZZTEST : Sender volontairement non enregistré} {--wait=20 : Secondes avant la vérification}';
    protected $description = 'Test fonctionnel du repli SMS (envoi avec un sender bidon, puis vérification de livraison)';

    public function handle(): int
    {
        $recipient = '225' . substr(preg_replace('/\D/', '', $this->argument('phone')), -10);
        $sender = (string) $this->option('sender');
        $token = '20|OCxFaENhPjLssgD7GpVWLyDVbRNBrKAsQfjeW67i41f1b7af';

        $this->info("1) Envoi vers $recipient avec le sender « $sender » (repli ROBUS)");
        $response = sendSmsWithFallback($recipient, 'ROBUS - test du repli SMS ' . now()->format('H:i:s'), $sender, $token);
        $this->line('   HTTP : ' . ($response ? $response->status() : 'aucune réponse'));
        $this->line('   Corps : ' . ($response ? $response->body() : '-'));

        $rows = SmsDelivery::where('recipient', $recipient)->orderByDesc('id')->limit(3)->get();
        $this->info('2) Enregistrements de suivi (sms_deliveries)');
        foreach ($rows as $r) {
            $this->line("   #{$r->id} uid=" . ($r->uid ?: 'VIDE') . " sender={$r->sender} status={$r->status} fallback=" . ($r->is_fallback ? 'oui' : 'non'));
        }

        $tracked = $rows->firstWhere('is_fallback', false);
        if (! $tracked || ! $tracked->uid) {
            $this->warn('   Pas de suivi asynchrone (soit le repli synchrone a joué, soit l\'uid est introuvable dans la réponse ci-dessus).');
            return self::SUCCESS;
        }

        $wait = (int) $this->option('wait');
        $this->info("3) Attente de {$wait}s puis consultation du statut chez smspro");
        sleep($wait);
        $raw = Http::timeout(15)->get("https://app.smspro.africa/api/http/sms/{$tracked->uid}", ['api_token' => $token]);
        $this->line('   HTTP : ' . $raw->status());
        $this->line('   Corps : ' . $raw->body());

        $this->info('4) sms:check-delivery');
        $this->call('sms:check-delivery');
        foreach (SmsDelivery::where('recipient', $recipient)->orderByDesc('id')->limit(4)->get() as $r) {
            $this->line("   #{$r->id} sender={$r->sender} status={$r->status} provider_status=" . ($r->provider_status ?: '-') . ' fallback=' . ($r->is_fallback ? 'oui' : 'non'));
        }

        return self::SUCCESS;
    }
}
