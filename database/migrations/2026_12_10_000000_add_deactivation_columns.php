<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables that get the deactivation columns.
     */
    protected array $targets = ['companies', 'drivers', 'vehicles'];

    public function up(): void
    {
        foreach ($this->targets as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->timestamp('deactivated_at')->nullable()->index();
                $table->foreignId('deactivated_by')->nullable()
                    ->constrained('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->targets as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('deactivated_by');
                $table->dropColumn('deactivated_at');
            });
        }
    }
};
