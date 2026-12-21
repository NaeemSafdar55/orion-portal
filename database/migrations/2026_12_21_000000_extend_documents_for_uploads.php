<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_types', function (Blueprint $table) {
            // Drug testing records and anything else that should not be
            // visible to every user who can open a driver record.
            $table->boolean('restricted')->default(false)->after('required');

            // True where several files are current at once, such as the
            // front and back of a CDL. False means a new upload replaces
            // the one before it and the old one moves into history.
            $table->boolean('allow_multiple')->default(false)->after('restricted');
        });

        Schema::table('documents', function (Blueprint $table) {
            // Short label to tell multiple current files apart, "Front",
            // "Back", "2026 renewal".
            $table->string('label', 60)->nullable()->after('original_name');
        });
    }

    public function down(): void
    {
        Schema::table('document_types', function (Blueprint $table) {
            $table->dropColumn(['restricted', 'allow_multiple']);
        });

        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn('label');
        });
    }
};
