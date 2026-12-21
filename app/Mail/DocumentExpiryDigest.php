<?php

namespace App\Mail;

use App\Models\DocumentAlert;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;
use Illuminate\Queue\SerializesModels;

class DocumentExpiryDigest extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Collection $alerts,
        public User $recipient,
    ) {
    }

    public function envelope(): Envelope
    {
        $expired = $this->alerts->where('stage', DocumentAlert::STAGE_EXPIRED)->count();
        $warning = $this->alerts->where('stage', DocumentAlert::STAGE_WARNING)->count();

        $subject = match (true) {
            $expired > 0 && $warning > 0 => $expired.' expired and '.$warning.' expiring soon',
            $expired > 0 => $expired.' document'.($expired === 1 ? '' : 's').' expired',
            default => $warning.' document'.($warning === 1 ? '' : 's').' expiring soon',
        };

        return new Envelope(subject: 'Orion DOT Portal: '.$subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.document-expiry-digest',
            with: [
                'expired' => $this->alerts->where('stage', DocumentAlert::STAGE_EXPIRED),
                'warning' => $this->alerts->where('stage', DocumentAlert::STAGE_WARNING),
                'portalUrl' => config('app.url'),
            ],
        );
    }
}
