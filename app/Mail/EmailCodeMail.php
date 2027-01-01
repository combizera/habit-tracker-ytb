<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\EmailCode;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class EmailCodeMail extends Mailable
{
    public function __construct(public readonly string $code) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->code} é o seu código do ".config('app.name'));
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.code',
            text: 'emails.code-text',
            with: ['minutes' => EmailCode::MINUTES],
        );
    }
}
