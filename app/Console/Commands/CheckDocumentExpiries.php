<?php

namespace App\Console\Commands;

use App\Mail\DocumentExpiryDigest;
use App\Models\Document;
use App\Models\DocumentAlert;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

/**
 * Raises an alert for every current document that is expired or inside
 * its type's warning window, then emails a digest.
 *
 * Built for shared hosting. No queue worker, no long running process.
 * The whole thing is one pass over an indexed query, and it is safe to
 * run as often as the cron fires because an alert is unique per
 * document and stage.
 */
class CheckDocumentExpiries extends Command
{
    protected $signature = 'documents:check-expiries
                            {--dry-run : Report what would happen without writing or sending anything}
                            {--no-mail : Raise the alerts but send no email}';

    protected $description = 'Raise alerts for expiring and expired documents, and email the digest';

    /**
     * How far back an unsent alert is still retried. A mail outage
     * longer than this is better handled from the Notifications page
     * than by a sudden flood of old alerts.
     */
    private const RETRY_DAYS = 3;

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $documents = Document::query()
            ->needsAttention()
            ->with(['documentType', 'documentable'])
            ->get();

        $this->info($documents->count().' current document(s) expired or inside their warning window.');

        $raised = collect();

        foreach ($documents as $document) {
            $stage = $document->days_until_expiry < 0
                ? DocumentAlert::STAGE_EXPIRED
                : DocumentAlert::STAGE_WARNING;

            $exists = DocumentAlert::where('document_id', $document->id)
                ->where('stage', $stage)
                ->exists();

            if ($exists) {
                continue;
            }

            if ($dryRun) {
                $this->line('  would raise '.$stage.' for document #'.$document->id
                    .' ('.$document->documentType?->name.', expires '.$document->expires_on?->toDateString().')');

                continue;
            }

            $raised->push(DocumentAlert::create([
                'document_id' => $document->id,
                'document_type_id' => $document->document_type_id,
                'documentable_type' => $document->documentable_type,
                'documentable_id' => $document->documentable_id,
                'company_id' => $this->companyIdFor($document),
                'stage' => $stage,
                'expires_on' => $document->expires_on,
            ]));
        }

        if ($dryRun) {
            $this->info('Dry run, nothing written.');

            return self::SUCCESS;
        }

        $this->info($raised->count().' new alert(s) raised.');

        if ($this->option('no-mail') || ! config('portal.alerts.enabled', true)) {
            // notified_at means "no longer owed an email". Alerts raised
            // while email is switched off are stamped now, so turning email
            // back on later does not send a backlog nobody asked for.
            if ($raised->isNotEmpty()) {
                DocumentAlert::whereIn('id', $raised->pluck('id')->all())
                    ->update(['notified_at' => now()]);
            }

            $this->warn('Email skipped.');

            return self::SUCCESS;
        }

        // The new alerts, plus any from recent runs whose email failed.
        $pending = DocumentAlert::query()
            ->open()
            ->unsent()
            ->live()
            ->where('created_at', '>=', now()->subDays(self::RETRY_DAYS))
            ->with(['documentType', 'documentable'])
            ->get();

        if ($pending->isEmpty()) {
            return self::SUCCESS;
        }

        $retried = $pending->count() - $raised->count();

        if ($retried > 0) {
            $this->info($retried.' unsent alert(s) from earlier runs included.');
        }

        $this->sendDigests($pending);

        return self::SUCCESS;
    }

    /**
     * One email per recipient, covering everything they can see, rather
     * than one email per document. Forty expiring medical cards should
     * not mean forty emails.
     */
    protected function sendDigests(Collection $raised): void
    {
        $sent = 0;
        $failures = 0;

        // Only alerts that actually reached someone are stamped as
        // notified. If the mail server is down, they stay unsent and the
        // next run picks them up rather than losing them silently.
        $delivered = collect();

        foreach ($this->recipients() as $user) {
            $theirs = $raised->filter(function (DocumentAlert $alert) use ($user) {
                if ($alert->documentType?->restricted
                    && ! \App\Support\Permissions::allows($user, \App\Support\Permissions::VIEW_SENSITIVE_DOCUMENTS)) {
                    return false;
                }

                // A user tied to one company only hears about that company.
                return $user->company_id === null || $user->company_id === $alert->company_id;
            });

            if ($theirs->isEmpty()) {
                continue;
            }

            try {
                Mail::to($user->email)->send(new DocumentExpiryDigest($theirs->values(), $user));
                $sent++;
                $delivered = $delivered->merge($theirs->pluck('id'));
            } catch (\Throwable $e) {
                $failures++;
                $this->error('Could not email '.$user->email.': '.$e->getMessage());

                continue;
            }
        }

        if ($delivered->isNotEmpty()) {
            DocumentAlert::whereIn('id', $delivered->unique()->all())
                ->update(['notified_at' => now()]);
        }

        $this->info($sent.' digest email(s) sent.');

        if ($failures > 0) {
            $this->warn($failures.' recipient(s) could not be emailed. Their alerts are still '
                .'marked unsent and will be included in the next run.');
        }
    }

    /**
     * Administrators and Managers, which is who acts on compliance.
     * Supervisors and Clients read the portal but do not chase renewals.
     */
    protected function recipients(): Collection
    {
        $roles = config('portal.alerts.roles', ['Administrator', 'Manager']);

        return User::query()
            ->when(
                method_exists(User::class, 'role'),
                fn ($q) => $q->whereHas('role', fn ($r) => $r->whereIn('name', $roles)),
                fn ($q) => $q->whereHas('roles', fn ($r) => $r->whereIn('name', $roles)),
            )
            ->when(
                in_array('active', app(User::class)->getFillable(), true),
                fn ($q) => $q->where('active', true),
            )
            ->whereNotNull('email')
            ->get();
    }

    protected function companyIdFor(Document $document): ?int
    {
        $record = $document->documentable;

        if (! $record) {
            return null;
        }

        return $record->company_id ?? ($record instanceof \App\Models\Company ? $record->id : null);
    }
}
