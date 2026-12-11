<?php

namespace App\Mail;

use App\Models\NotificationDelivery;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class OperationalNotice extends Mailable
{
    public function __construct(public readonly NotificationDelivery $delivery) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('notices.'.$this->delivery->purpose.'.subject'));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.operational-notice');
    }
}
