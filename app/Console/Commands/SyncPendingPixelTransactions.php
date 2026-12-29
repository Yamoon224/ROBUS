<?php

namespace App\Console\Commands;

use App\Http\Controllers\PixelPaymentController;
use App\Models\Wallets\WalletReload;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SyncPendingPixelTransactions extends Command
{
    protected $signature   = 'pixel:sync-pending {--hours=168 : Fenêtre de rattrapage en heures} {--min-age=3 : Ancienneté minimale en minutes (attente de la notification Pixel)}';
    protected $description = 'Re-synchronise les transactions Pixel Innov PENDING via l\'API Pixel Innov (IPN manqué ou timeout)';

    public function handle(): void
    {
        $pending = WalletReload::where('status', 'PENDING')
            ->where(function ($q) {
                // robus_wallet : retraits débités du wallet Robus — à rembourser si Pixel Innov répond FAILED
                $q->where('payment_method', 'LIKE', 'pixel_innov_%')
                    ->orWhere('payment_method', 'robus_wallet');
            })
            ->whereNotNull('reference')
            ->where('created_at', '<=', now()->subMinutes(max(1, (int) $this->option('min-age'))))   // au moins N min sans IPN (3 par défaut)
            ->where('created_at', '>=', now()->subHours((int) $this->option('hours')))  // 7 jours par défaut (rattrapage)
            ->get();

        if ($pending->isEmpty()) {
            return;
        }

        Log::info('pixel:sync-pending — démarrage', ['count' => $pending->count()]);

        $controller = app(PixelPaymentController::class);

        foreach ($pending as $reload) {
            try {
                $request = Request::create('', 'POST', ['transaction_id' => $reload->reference]);
                $controller->checkStatus($request);
            } catch (\Throwable $e) {
                Log::error('pixel:sync-pending — erreur', [
                    'transaction_id' => $reload->reference,
                    'error'          => $e->getMessage(),
                ]);
            }
        }
    }
}
