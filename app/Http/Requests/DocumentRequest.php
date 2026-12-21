<?php

namespace App\Http\Requests;

use App\Models\DocumentType;
use App\Support\Permissions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class DocumentRequest extends FormRequest
{
    protected ?DocumentType $documentType = null;

    public function authorize(): bool
    {
        return Permissions::allows($this->user(), Permissions::UPLOAD_DOCUMENTS);
    }

    public function rules(): array
    {
        return [
            'document_type_id' => ['required', 'integer', Rule::exists('document_types', 'id')->where('active', true)],
            'file' => [
                'required', 'file', 'max:20480',
                'mimes:pdf,jpg,jpeg,png,heic,webp,doc,docx,xls,xlsx',
            ],
            'label' => ['nullable', 'string', 'max:60'],
            'issued_on' => ['nullable', 'date', 'before_or_equal:today'],
            'expires_on' => ['nullable', 'date', 'after:issued_on'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.max' => 'The file must be 20 MB or smaller.',
            'file.mimes' => 'Upload a PDF, an image, or a Word or Excel file.',
            'expires_on.after' => 'The expiry date has to be after the issue date.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $type = $this->documentType();

            if (! $type) {
                return;
            }

            // The type decides whether an expiry date is compulsory.
            if ($type->requires_expiry && ! $this->filled('expires_on')) {
                $validator->errors()->add('expires_on', 'This document type needs an expiry date.');
            }

            // Only users with the sensitive permission may file a
            // restricted type such as drug testing records.
            if ($type->restricted && ! Permissions::allows($this->user(), Permissions::VIEW_SENSITIVE_DOCUMENTS)) {
                $validator->errors()->add('document_type_id', 'You do not have access to this document type.');
            }
        });
    }

    public function documentType(): ?DocumentType
    {
        return $this->documentType ??= DocumentType::find($this->integer('document_type_id'));
    }
}
