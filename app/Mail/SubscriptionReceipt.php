<?php

namespace App\Mail;

use App\Models\Payment;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SubscriptionReceipt extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Payment $payment)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new \Illuminate\Mail\Mailables\Address(
                (string) Setting::get('email.from_address', config('mail.from.address')),
                (string) Setting::get('email.from_name', config('mail.from.name')),
            ),
            subject: 'Payment Receipt — OnLink Net',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.subscription-receipt',
            with: ['payment' => $this->payment],
        );
    }
}
