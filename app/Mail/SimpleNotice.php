<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Notificación genérica (constancias de denuncia y de mesa de partes). */
class SimpleNotice extends Mailable
{
    use Queueable;

    public function __construct(public string $subjectLine, public string $body, public ?string $pdf = null, public ?string $pdfName = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(text: 'mail.simple');
    }

    public function attachments(): array
    {
        return $this->pdf ? [Attachment::fromData(fn () => $this->pdf, $this->pdfName)->withMime('application/pdf')] : [];
    }
}
