<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EmailVerification extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $verificationUrl;
    public $details;

    /**
     * Create a new message instance.
     */
    public function __construct($user, $verificationUrl, $details = [])
    {
        $this->user = $user;
        $this->verificationUrl = $verificationUrl;
        $this->details = $details;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $subject = 'Verificación de Cuenta - Registro Civil Nacional';
        
        if (isset($this->details['tipo_registro']) && $this->details['tipo_registro'] === 'automatico') {
            $subject = '¡Bienvenido al Sistema Nacional de Registro Civil!';
        }
        
        return new Envelope(
            subject: $subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $view = 'emails.verification';
        
        if (isset($this->details['tipo_registro']) && $this->details['tipo_registro'] === 'automatico') {
            $view = 'emails.bienvenida_automatica';
        }
        
        return new Content(
            view: $view,
            with: [
                'user' => $this->user,
                'verificationUrl' => $this->verificationUrl,
                'details' => $this->details,
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}