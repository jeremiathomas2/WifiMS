<?php

namespace App\Mail;

use App\Models\Setting;
use App\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ExpiryReminder extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Subscription $subscription)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new \Illuminate\Mail\Mailables\Address(
                (string) Setting::get('email.from_address', config('mail.from.address')),
                (string) Setting::get('email.from_name', config('mail.from.name')),
            ),
            subject: 'Your subscription expires soon — OnLink Net',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.expiry-reminder',
            with: ['subscription' => $this->subscription],
        );
    }
}
