<?php

namespace App\Mail;

use App\Models\Business;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SalesReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Business $business,
        public string $subjectLine,
        public string $bodyMessage,
        public string $recipientName,
        public string $attachmentPdf,
        public string $attachmentFilename,
    ) {
    }

    public function envelope(): Envelope
    {
        $fromAddress = (string) config('mail.from.address', '');
        $fromName = trim((string) ($this->business->name ?: config('mail.from.name') ?: config('app.name') ?: 'Hardware'));
        if (strcasecmp($fromName, 'Laravel') === 0 || preg_match('/mauzo\s*link/i', $fromName)) {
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
            view: 'emails.sales-report',
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $filename = preg_replace('/[^A-Za-z0-9._-]+/', '-', $this->attachmentFilename).'.pdf';

        return [
            Attachment::fromData(fn () => $this->attachmentPdf, $filename)
                ->withMime('application/pdf'),
        ];
    }
}
