<?php

namespace App\Mail;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use LogicException;

class ApplicationShortlisted extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(public Application $application)
    {
        $this->application->loadMissing(['candidate', 'job.employer']);
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->line(),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'mail.application-shortlisted',
            with: [
                'line' => $this->line(),
                'applicationsUrl' => route('applications.mine'),
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }

    /**
     * The sentence shown to the candidate.
     *
     * Company uses the same fallback as the job board.
     */
    private function line(): string
    {
        $line = __('You\'ve been shortlisted for :job at :company.', [
            'job' => $this->application->job->title,
            'company' => $this->application->job->companyName(),
        ]);

        if (! is_string($line)) {
            throw new LogicException('The application shortlisted email line must be a string.');
        }

        return $line;
    }
}
