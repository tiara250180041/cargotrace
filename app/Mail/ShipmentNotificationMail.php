<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Email copy of an in-app notification (advanced feature, disabled by default). */
class ShipmentNotificationMail extends Mailable
{
    public function __construct(public readonly string $title, public readonly string $body) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[CargoTrace] '.$this->title);
    }

    public function content(): Content
    {
        return new Content(
            htmlString: '<h3>'.e($this->title).'</h3><p>'.e($this->body).'</p><p style="color:#888">Sent by CargoTrace.</p>'
        );
    }
}
