<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CleanupTokens extends Command
{
    protected $signature = 'tokens:cleanup';
    protected $description = 'Limpiar tokens expirados';

    public function handle(): void
    {
        DB::table('personal_access_tokens')
            ->where('expires_at', '<', now())
            ->delete();

        $this->info('Tokens expirados eliminados.');
    }
}
