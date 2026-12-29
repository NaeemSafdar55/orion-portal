<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\DocumentAlert;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        abort_unless(Permissions::allows($user, Permissions::VIEW_DOCUMENTS), 403);

        $status = in_array($request->get('status'), ['open', 'acknowledged', 'all'], true)
            ? $request->get('status')
            : 'open';

        $stage = in_array($request->get('stage'), ['expired', 'warning'], true)
            ? $request->get('stage')
            : null;

        $companyId = $request->integer('company') ?: null;

        $base = fn () => DocumentAlert::query()
            ->visibleTo($user)
            ->live()
            ->when(
                $user?->company_id,
                fn ($q) => $q->where('company_id', $user->company_id),
            );

        $alerts = $base()
            ->with(['documentType:id,name', 'company:id,name', 'documentable', 'acknowledgedBy:id,name'])
            ->when($status === 'open', fn ($q) => $q->open())
            ->when($status === 'acknowledged', fn ($q) => $q->acknowledged())
            ->when($stage, fn ($q) => $q->where('stage', $stage))
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            // Expired first, then the soonest to expire.
            ->orderByRaw("FIELD(stage, 'expired', 'warning')")
            ->orderBy('expires_on')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (DocumentAlert $alert) => [
                'id' => $alert->id,
                'stage' => $alert->stage,
                'type_name' => $alert->documentType?->name,
                'company' => $alert->company?->name,
                'record_label' => $alert->record_label,
                'record_url' => $alert->record_url,
                'record_kind' => class_basename($alert->documentable_type),
                'expires_on' => $alert->expires_on?->toDateString(),
                'acknowledged_at' => $alert->acknowledged_at?->toDateString(),
                'acknowledged_by' => $alert->acknowledgedBy?->name,
            ]);

        return Inertia::render('Portal/Notifications', [
            'alerts' => $alerts,
            'filters' => [
                'status' => $status,
                'stage' => $stage,
                'company' => $companyId,
            ],
            'counts' => [
                'expired' => (clone $base())->open()->where('stage', 'expired')->count(),
                'warning' => (clone $base())->open()->where('stage', 'warning')->count(),
                'acknowledged' => (clone $base())->acknowledged()->count(),
            ],
            'companies' => Company::orderBy('name')->get(['id', 'name']),
            'can' => [
                'acknowledge' => Permissions::allows($user, Permissions::UPLOAD_DOCUMENTS),
            ],
        ]);
    }

    public function acknowledge(Request $request, DocumentAlert $alert): RedirectResponse
    {
        $this->guard($request, $alert);

        $alert->update([
            'acknowledged_at' => now(),
            'acknowledged_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Alert acknowledged.');
    }

    public function unacknowledge(Request $request, DocumentAlert $alert): RedirectResponse
    {
        $this->guard($request, $alert);

        $alert->update([
            'acknowledged_at' => null,
            'acknowledged_by' => null,
        ]);

        return back()->with('success', 'Alert reopened.');
    }

    /**
     * Clears everything currently matching the filters on screen, which
     * is how a backlog gets dealt with without 300 clicks.
     */
    public function acknowledgeAll(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless(Permissions::allows($user, Permissions::UPLOAD_DOCUMENTS), 403);

        $stage = in_array($request->get('stage'), ['expired', 'warning'], true)
            ? $request->get('stage')
            : null;

        $companyId = $request->integer('company') ?: null;

        // Same rows the page lists, so the number confirmed is the number cleared
        $count = DocumentAlert::query()
            ->visibleTo($user)
            ->open()
            ->live()
            ->when($user?->company_id, fn ($q) => $q->where('company_id', $user->company_id))
            ->when($stage, fn ($q) => $q->where('stage', $stage))
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->update([
                'acknowledged_at' => now(),
                'acknowledged_by' => $user->id,
            ]);

        return back()->with('success', $count.' alert'.($count === 1 ? '' : 's').' acknowledged.');
    }

    protected function guard(Request $request, DocumentAlert $alert): void
    {
        $user = $request->user();

        abort_unless(Permissions::allows($user, Permissions::UPLOAD_DOCUMENTS), 403);

        if ($alert->documentType?->restricted) {
            abort_unless(
                Permissions::allows($user, Permissions::VIEW_SENSITIVE_DOCUMENTS),
                403,
                'This alert is about a restricted document type.',
            );
        }
    }
}
