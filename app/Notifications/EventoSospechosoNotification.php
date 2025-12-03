<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;

class EventoSospechosoNotification extends Notification
{
    use Queueable;

    public $evento;
    public $mensaje;
    public $tipo;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct($evento, $mensaje, $tipo = 'sospechoso')
    {
        $this->evento = $evento;
        $this->mensaje = $mensaje;
        $this->tipo = $tipo;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return ['broadcast', 'database'];
    }

    /**
     * Get the broadcastable representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return BroadcastMessage
     */
    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage([
            'evento' => $this->evento,
            'mensaje' => $this->mensaje,
            'tipo' => $this->tipo,
            'timestamp' => now()->toISOString(),
        ]);
    }

    /**
     * Get the array representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        return [
            'evento' => $this->evento,
            'mensaje' => $this->mensaje,
            'tipo' => $this->tipo,
            'timestamp' => now(),
        ];
    }
}