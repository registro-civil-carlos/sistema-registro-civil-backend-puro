<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DownloadLinkMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $downloadUrl;
    public string $documentType;

    /**
     * Create a new message instance.
     */
    public function __construct(string $downloadUrl, string $documentType = 'documento')
    {
        $this->downloadUrl = $downloadUrl;
        $this->documentType = $documentType;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Enlace de Descarga - Registro Civil Nacional',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.download_link',
            with: [
                'downloadUrl' => $this->downloadUrl,
                'documentType' => $this->documentType,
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
