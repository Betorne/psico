<?php

namespace App\Mail;

use App\Models\Evaluation;
use App\Models\QuestionnaireLink;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class QuestionnaireLinksMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<int, QuestionnaireLink>  $links
     */
    public function __construct(
        public Evaluation $evaluation,
        public array $links,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Cuestionarios psicológicos asignados · '.$this->evaluation->code,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.questionnaire-links',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
