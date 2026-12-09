<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WeddingOrganizerInquiryNotification extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $name,
        public readonly string $brandName,
        public readonly string $email,
        public readonly string $whatsapp,
        public readonly ?int $clientsPerMonth,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Pendaftar lisensi Wedding Organizer baru: '.$this->brandName,
            replyTo: [new Address($this->email, $this->name)],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.wedding-organizer-inquiry-notification');
    }
}
