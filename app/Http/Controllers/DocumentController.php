<?php

namespace App\Http\Controllers;

use App\Http\Requests\DocumentRequest;
use App\Models\Company;
use App\Models\Document;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Services\DocumentManager;
use App\Support\Permissions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DocumentController extends Controller
{
    public function __construct(protected DocumentManager $documents)
    {
    }

    public function storeForCompany(DocumentRequest $request, Company $company): RedirectResponse
    {
        return $this->store($request, $company);
    }

    public function storeForDriver(DocumentRequest $request, Driver $driver): RedirectResponse
    {
        return $this->store($request, $driver);
    }

    public function storeForVehicle(DocumentRequest $request, Vehicle $vehicle): RedirectResponse
    {
        return $this->store($request, $vehicle);
    }

    protected function store(DocumentRequest $request, Model $owner): RedirectResponse
    {
        $type = $request->documentType();

        $this->documents->store(
            $owner,
            $type,
            $request->file('file'),
            $request->safe()->only(['label', 'issued_on', 'expires_on', 'notes']),
            $request->user(),
        );

        return back()->with('success', $type->name.' uploaded.');
    }

    public function download(Request $request, Document $document)
    {
        $this->guard($request, $document, Permissions::DOWNLOAD_DOCUMENTS);

        return $this->documents->stream($document);
    }

    public function update(Request $request, Document $document): RedirectResponse
    {
        $this->guard($request, $document, Permissions::REPLACE_DOCUMENTS);

        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:60'],
            'issued_on' => ['nullable', 'date', 'before_or_equal:today'],
            'expires_on' => ['nullable', 'date', 'after:issued_on'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($document->documentType?->requires_expiry && empty($data['expires_on'])) {
            return back()->withErrors(['expires_on' => 'This document type needs an expiry date.']);
        }

        $document->update($data);

        return back()->with('success', 'Document updated.');
    }

    public function destroy(Request $request, Document $document): RedirectResponse
    {
        $this->guard($request, $document, Permissions::DELETE_DOCUMENTS);

        $this->documents->remove($document);

        return back()->with('success', 'Document removed. It can be restored from the audit log if that was a mistake.');
    }

    /**
     * Every path through this controller checks two things: the ordinary
     * document permission, and whether the type is restricted.
     */
    protected function guard(Request $request, Document $document, string $permission): void
    {
        $user = $request->user();

        abort_unless(Permissions::allows($user, $permission), 403);

        if ($document->documentType?->restricted) {
            abort_unless(
                Permissions::allows($user, Permissions::VIEW_SENSITIVE_DOCUMENTS),
                403,
                'This document type is restricted.',
            );
        }
    }
}
