<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_alerts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->foreignId('document_type_id')->constrained()->restrictOnDelete();

            // Copied from the document so the list can be filtered and
            // sorted without joining through to the record every time.
            $table->string('documentable_type');
            $table->unsignedBigInteger('documentable_id');
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();

            // warning while inside the window, expired once past the date
            $table->enum('stage', ['warning', 'expired']);
            $table->date('expires_on');

            $table->timestamp('notified_at')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            // One alert per document per stage. A document that is first
            // warned about and later expires raises a second alert, which
            // is what you want, but it never raises the same one twice.
            $table->unique(['document_id', 'stage']);

            $table->index(['company_id', 'acknowledged_at']);
            $table->index(['documentable_type', 'documentable_id']);
            $table->index('notified_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_alerts');
    }
};
