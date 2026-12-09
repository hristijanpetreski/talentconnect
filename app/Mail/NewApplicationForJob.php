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

class NewApplicationForJob extends Mailable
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
            markdown: 'mail.new-application-for-job',
            with: [
                'line' => $this->line(),
                'applicationUrl' => route('employer.applications.show', $this->application),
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
     * The sentence shown to the job owner.
     */
    private function line(): string
    {
        $line = __(':candidate applied for :job.', [
            'candidate' => $this->application->candidate->name,
            'job' => $this->application->job->title,
        ]);

        if (! is_string($line)) {
            throw new LogicException('The new application email line must be a string.');
        }

        return $line;
    }
}
