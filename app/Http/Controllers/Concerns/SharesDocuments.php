<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Document;
use App\Models\DocumentType;
use App\Support\Permissions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Gives a record's Show page everything the documents panel needs.
 *
 * Restricted types are filtered out of both lists in the query, not in
 * the browser, so a user without the permission never receives the data
 * in the first place.
 */
trait SharesDocuments
{
    protected function documentProps(Model $owner): array
    {
        $user = request()->user();
        $appliesTo = Str::lower(class_basename($owner));

        $types = DocumentType::query()
            ->for($appliesTo)
            ->visibleTo($user)
            ->get(['id', 'name', 'slug', 'requires_expiry', 'warning_days', 'required', 'restricted', 'allow_multiple', 'sort_order']);

        $documents = $owner->documents()
            ->visibleTo($user)
            ->with(['documentType:id,name,slug,requires_expiry,warning_days,restricted,allow_multiple', 'uploader:id,name'])
            ->orderByDesc('is_current')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (Document $document) => [
                'id' => $document->id,
                'document_type_id' => $document->document_type_id,
                'type_name' => $document->documentType?->name,
                'label' => $document->label,
                'original_name' => $document->original_name,
                'mime_type' => $document->mime_type,
                'size' => $document->size_for_humans,
                'issued_on' => $document->issued_on?->toDateString(),
                'expires_on' => $document->expires_on?->toDateString(),
                'status' => $document->status,
                'days_until_expiry' => $document->days_until_expiry,
                'is_current' => $document->is_current,
                'uploaded_by' => $document->uploader?->name,
                'uploaded_at' => $document->created_at?->toDateString(),
                'notes' => $document->notes,
                'download_url' => route('documents.download', $document->id),
            ])
            ->values();

        return [
            'documents' => $documents,
            'documentTypes' => $types,
            'documentUploadUrl' => url(Str::of(class_basename($owner))->plural()->lower().'/'.$owner->getKey().'/documents'),
            'documentPermissions' => [
                'upload' => Permissions::allows($user, Permissions::UPLOAD_DOCUMENTS),
                'replace' => Permissions::allows($user, Permissions::REPLACE_DOCUMENTS),
                'download' => Permissions::allows($user, Permissions::DOWNLOAD_DOCUMENTS),
                'delete' => Permissions::allows($user, Permissions::DELETE_DOCUMENTS),
                'sensitive' => Permissions::allows($user, Permissions::VIEW_SENSITIVE_DOCUMENTS),
            ],
        ];
    }
}
