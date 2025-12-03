<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BackupDatabaseCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'backup:database {--filename=} {--path=storage/app/backups}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Crear un backup de la base de datos';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Iniciando proceso de backup de la base de datos...');
        
        try {
            // Generar nombre de archivo único si no se proporciona
            $filename = $this->option('filename') ?: 'backup_' . date('Y-m-d_H-i-s') . '.sql';
            $path = $this->option('path');
            
            // Asegurarse de que el directorio exista
            if (!Storage::exists($path)) {
                Storage::makeDirectory($path);
            }
            
            // Obtener configuración de la base de datos
            $dbConnection = config('database.connections.mysql');
            $host = $dbConnection['host'];
            $port = $dbConnection['port'];
            $database = $dbConnection['database'];
            $username = $dbConnection['username'];
            $password = $dbConnection['password'];
            
            // Comando mysqldump
            $command = sprintf(
                'mysqldump --host=%s --port=%s --user=%s --password=%s --single-transaction --routines --triggers %s > %s',
                escapeshellarg($host),
                escapeshellarg($port),
                escapeshellarg($username),
                escapeshellarg($password),
                escapeshellarg($database),
                escapeshellarg(storage_path("app/{$path}/{$filename}"))
            );
            
            // Ejecutar comando de backup
            $exitCode = 0;
            exec($command, $output, $exitCode);
            
            if ($exitCode === 0) {
                $fileSize = Storage::size("{$path}/{$filename}");
                $this->info("Backup completado exitosamente: {$path}/{$filename}");
                $this->info("Tamaño del archivo: " . number_format($fileSize / (1024*1024), 2) . " MB");
                
                // Registrar en logs
                Log::channel('system')->info('Database backup completed', [
                    'filename' => "{$path}/{$filename}",
                    'size' => $fileSize,
                    'timestamp' => now()->toISOString()
                ]);
                
                return 0;
            } else {
                $this->error('Error al crear el backup de la base de datos');
                return 1;
            }
        } catch (\Exception $e) {
            $this->error('Error durante el backup: ' . $e->getMessage());
            Log::channel('system')->error('Database backup failed', [
                'error' => $e->getMessage(),
                'timestamp' => now()->toISOString()
            ]);
            return 1;
        }
    }
}