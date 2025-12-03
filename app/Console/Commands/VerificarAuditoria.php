<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class VerificarAuditoria extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'verificar:auditoria';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Verificar datos de auditoría en la base de datos';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('=== Verificación de datos de auditoría ===');
        
        try {
            // Contar total de registros de auditoría
            $totalAuditoria = DB::table('auditoria')->count();
            $this->info("Total registros de auditoría: $totalAuditoria");
            
            // Verificar creaciones de usuarios
            $this->info("\n=== Registros de CREACION_USUARIO ===");
            $creacionesUsuario = DB::table('auditoria')
                ->where('accion', 'CREACION_USUARIO')
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();
            
            foreach ($creacionesUsuario as $registro) {
                $this->line("ID: {$registro->id}, Acción: {$registro->accion}, Descripción: {$registro->descripcion}, Fecha: {$registro->created_at}");
            }
            
            $this->info("\n=== Registros con 'Admin' en la descripción ===");
            $adminRegistros = DB::table('auditoria')
                ->where('descripcion', 'LIKE', '%Admin%')
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();
            
            foreach ($adminRegistros as $registro) {
                $this->line("ID: {$registro->id}, Acción: {$registro->accion}, Descripción: {$registro->descripcion}, Tipo: {$registro->tabla_afectada}, Fecha: {$registro->created_at}");
            }
            
            $this->info("\n=== Registros de diferentes acciones ===");
            $accionesUnicas = DB::table('auditoria')
                ->select('accion', DB::raw('COUNT(*) as count'))
                ->groupBy('accion')
                ->orderBy('count', 'desc')
                ->limit(20)
                ->get();
            
            foreach ($accionesUnicas as $accion) {
                $this->line("{$accion->accion}: {$accion->count}");
            }
            
            $this->info("\n=== Usuarios existentes ===");
            $usuarios = DB::table('users')
                ->select('id', 'dni', 'email', 'tipo', 'created_at')
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();
                
            foreach ($usuarios as $usuario) {
                $this->line("ID: {$usuario->id}, DNI: {$usuario->dni}, Email: {$usuario->email}, Tipo: {$usuario->tipo}, Fecha: {$usuario->created_at}");
            }
            
        } catch (\Exception $e) {
            $this->error("Error: " . $e->getMessage());
        }
        
        $this->info("\nVerificación completada.");
    }
}
