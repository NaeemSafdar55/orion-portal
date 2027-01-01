<?php

namespace Tests\Feature;

use App\Http\Controllers\Concerns\SharesDocuments;
use App\Models\Company;
use App\Models\Document;
use App\Models\DocumentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentWarningWindowTest extends TestCase
{
    use RefreshDatabase;

    public function test_record_pages_use_the_warning_window_of_the_document_type(): void
    {
        $company = Company::forceCreate(['name' => 'Sample Company']);
        $type = DocumentType::forceCreate([
            'name' => 'MCS-150',
            'slug' => 'mcs-150-test',
            'applies_to' => 'company',
            'warning_days' => 60,
        ]);

        foreach ([50 => 'inside.pdf', 70 => 'outside.pdf'] as $days => $name) {
            $document = new Document([
                'document_type_id' => $type->id,
                'disk' => 'documents',
                'path' => $name,
                'original_name' => $name,
                'expires_on' => now()->addDays($days)->toDateString(),
                'is_current' => true,
            ]);
            $document->documentable()->associate($company);
            $document->save();
        }

        $page = new class
        {
            use SharesDocuments;

            public function props(Model $owner): array
            {
                return $this->documentProps($owner);
            }
        };

        $statuses = collect($page->props($company)['documents'])->pluck('status', 'original_name');

        $this->assertSame(Document::STATUS_WARNING, $statuses['inside.pdf']);
        $this->assertSame(Document::STATUS_OK, $statuses['outside.pdf']);
    }
}
