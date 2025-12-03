<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CleanupExpiredTransactions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:cleanup-expired-transactions';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Limpia transacciones de pago expiradas y pendientes';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Iniciando limpieza de transacciones expiradas...');

        $expiredTransactions = \App\Models\PaymentTransaction::where('status', 'pending')
            ->where('expires_at', '<', now())
            ->get();

        $count = $expiredTransactions->count();

        if ($count > 0) {
            foreach ($expiredTransactions as $transaction) {
                $transaction->markAsExpired();
            }

            $this->info("Se marcaron {$count} transacciones como expiradas.");
        } else {
            $this->info('No hay transacciones expiradas para limpiar.');
        }

        $this->info('Limpieza completada.');
    }
}
