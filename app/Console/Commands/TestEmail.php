<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class TestEmail extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:test-email {email?}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Enviar email de prueba para verificar configuración de Mailtrap';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $email = $this->argument('email') ?: 'test@example.com';

        $this->info('Enviando email de prueba a: ' . $email);
        $this->info('Configuración de mail:');
        $this->info('  Driver: ' . env('MAIL_MAILER', 'smtp'));
        $this->info('  Host: ' . env('MAIL_HOST', 'no-configurado'));
        $this->info('  Port: ' . env('MAIL_PORT', 'no-configurado'));
        $this->info('  Username: ' . env('MAIL_USERNAME', 'no-configurado'));
        $this->info('  From: ' . env('MAIL_FROM_ADDRESS', 'no-configurado'));

        try {
            \Illuminate\Support\Facades\Mail::raw('Este es un email de prueba desde Registro Civil Nacional', function ($message) use ($email) {
                $message->to($email)
                        ->subject('Prueba de Email - Registro Civil');
            });

            $this->info('✅ Email enviado exitosamente a ' . $email);
            $this->info('Revisa tu bandeja de entrada en Mailtrap');

        } catch (\Exception $e) {
            $this->error('❌ Error al enviar email: ' . $e->getMessage());
            $this->error('Detalles: ' . $e->getTraceAsString());
        }
    }
}
