<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WeddingOrganizerInquiryConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $name,
        public readonly string $brandName,
        public readonly string $contactName,
        public readonly string $contactEmail,
        public readonly string $whatsappUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Terima kasih, '.$this->name.' — permintaan demo Wedding Organizer',
            replyTo: [new Address($this->contactEmail, $this->contactName)],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.wedding-organizer-inquiry-confirmation');
    }
}
