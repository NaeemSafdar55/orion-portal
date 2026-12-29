<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Document;
use App\Models\DocumentType;
use App\Services\DocumentManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentRemovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_removing_two_versions_in_a_row_promotes_the_oldest_copy(): void
    {
        Storage::fake(DocumentManager::DISK);

        $company = Company::forceCreate(['name' => 'Sample Company']);
        $type = DocumentType::forceCreate([
            'name' => 'MCS-150',
            'slug' => 'mcs-150-test',
            'applies_to' => 'company',
        ]);

        $manager = app(DocumentManager::class);
        $ids = [];

        foreach (['first', 'second', 'third'] as $name) {
            $this->travelTo(now()->addDay());
            $ids[] = $manager->store(
                $company,
                $type,
                UploadedFile::fake()->create("{$name}.pdf", 10, 'application/pdf'),
                ['expires_on' => now()->addYear()->toDateString()],
            )->id;
        }

        $current = fn () => Document::query()->current()->pluck('id')->all();

        $this->assertSame([$ids[2]], $current());

        $manager->remove(Document::findOrFail($ids[2]));
        $this->assertSame([$ids[1]], $current());

        $manager->remove(Document::findOrFail($ids[1]));
        $this->assertSame([$ids[0]], $current());
    }
}
