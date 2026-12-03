<?php

namespace App\Mail;

use App\Mail\Concerns\UsesModuleEnvelope;
use App\Support\ModuleMail;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MobileAppReleasePublishedMail extends Mailable
{
    use Queueable, SerializesModels, UsesModuleEnvelope;

    public function __construct(
        public string $recipientName,
        public string $platformLabel,
        public string $versionLabel,
        public int $buildNumber,
        public string $downloadPageUrl,
        public string $primaryDownloadUrl,
        public ?string $releaseNotes,
    ) {}

    protected function mailModule(): string
    {
        return ModuleMail::ICT;
    }

    public function envelope(): Envelope
    {
        $subject = "TICH Mobile – New {$this->platformLabel} release {$this->versionLabel} (build {$this->buildNumber})";

        return $this->moduleEnvelope($subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.mobile-app-release-published',
        );
    }
}