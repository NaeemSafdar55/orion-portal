<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentType;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Everything that happens when a file is attached to a record.
 *
 * Uploading never destroys what was there before. If the type does not
 * allow several current files, the previous one is marked superseded and
 * linked to its replacement, which is what keeps the history Richard
 * asked for.
 */
class DocumentManager
{
    public const DISK = 'documents';

    public function store(
        Model $owner,
        DocumentType $type,
        UploadedFile $file,
        array $attributes,
        ?User $user = null,
    ): Document {
        $path = $file->storeAs(
            $this->directoryFor($owner, $type),
            $this->filenameFor($file),
            ['disk' => self::DISK],
        );

        return DB::transaction(function () use ($owner, $type, $file, $attributes, $user, $path) {
            $document = new Document([
                'document_type_id' => $type->id,
                'disk' => self::DISK,
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'label' => $attributes['label'] ?? null,
                'mime_type' => $file->getClientMimeType(),
                'size_bytes' => $file->getSize(),
                'issued_on' => $attributes['issued_on'] ?? null,
                'expires_on' => $attributes['expires_on'] ?? null,
                'notes' => $attributes['notes'] ?? null,
                'is_current' => true,
                'uploaded_by' => $user?->id,
            ]);

            $document->documentable()->associate($owner);
            $document->save();

            if (! $type->allow_multiple) {
                $this->supersedePrevious($owner, $type, $document);
            }

            return $document->fresh(['documentType', 'uploader']);
        });
    }

    /**
     * Mark the earlier current file of this type as superseded and point
     * it at its replacement. The file itself stays on disk.
     */
    protected function supersedePrevious(Model $owner, DocumentType $type, Document $replacement): void
    {
        Document::query()
            ->where('documentable_type', $owner->getMorphClass())
            ->where('documentable_id', $owner->getKey())
            ->where('document_type_id', $type->id)
            ->where('id', '!=', $replacement->id)
            ->where('is_current', true)
            ->update([
                'is_current' => false,
                'replaced_by_id' => $replacement->id,
                'updated_at' => now(),
            ]);
    }

    /**
     * Soft delete only. The row and the file both stay, so a document
     * removed by mistake can be brought back and the retention history
     * is never broken.
     */
    public function remove(Document $document): void
    {
        DB::transaction(function () use ($document) {
            $document->delete();

            if (! $document->is_current) {
                return;
            }

            // Promote the most recent superseded version back to current,
            // so the record does not silently lose its only copy.
            // Files already removed are left out, or removing two in a row
            // would promote the one that was just removed.
            $previous = Document::query()
                ->where('documentable_type', $document->documentable_type)
                ->where('documentable_id', $document->documentable_id)
                ->where('document_type_id', $document->document_type_id)
                ->where('id', '!=', $document->id)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->first();

            $previous?->forceFill([
                'is_current' => true,
                'replaced_by_id' => null,
            ])->save();
        });
    }

    public function stream(Document $document)
    {
        $disk = Storage::disk($document->disk);

        abort_unless($disk->exists($document->path), 404, 'The file is no longer on the server.');

        return $disk->download($document->path, $document->original_name);
    }

    protected function directoryFor(Model $owner, DocumentType $type): string
    {
        return implode('/', [
            Str::of(class_basename($owner))->plural()->kebab(),
            $owner->getKey(),
            $type->slug,
        ]);
    }

    /**
     * Random filename, original kept in the database. Nothing about the
     * driver or the document is guessable from the path on disk.
     */
    protected function filenameFor(UploadedFile $file): string
    {
        $extension = Str::lower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');

        return Str::ulid().'.'.$extension;
    }
}
