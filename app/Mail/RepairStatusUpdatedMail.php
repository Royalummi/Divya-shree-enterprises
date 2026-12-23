<?php

namespace App\Mail;

use App\Models\RepairTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RepairStatusUpdatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly RepairTicket $ticket,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Repair Update ({$this->ticket->status->label()}): {$this->ticket->ticket_number}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.repair-status-updated',
        );
    }
}
