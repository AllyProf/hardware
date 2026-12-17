<?php

namespace App\Mail;

use App\Models\Business;
use App\Models\Customer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CustomerCommunicationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Business $business,
        public Customer $customer,
        public string $subjectLine,
        public string $body,
        public string $purpose = 'general',
    ) {}

    public function envelope(): Envelope
    {
        $fromAddress = (string) config('mail.from.address', '');
        $fromName = trim((string) ($this->business->name ?: config('mail.from.name') ?: config('app.name') ?: 'Hardware'));
        if (preg_match('/mauzo\s*link/i', $fromName)) {
            $fromName = trim((string) ($this->business->name ?: 'Hardware'));
        }

        $envelope = ['subject' => $this->subjectLine];
        if ($fromAddress !== '') {
            $envelope['from'] = new Address($fromAddress, $fromName);
        }

        return new Envelope(...$envelope);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.customer-communication',
        );
    }
}
