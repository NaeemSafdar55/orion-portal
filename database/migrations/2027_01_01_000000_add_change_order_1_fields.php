<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Change Order 1, the new driver, vehicle and company fields.
 *
 * Every column is nullable, so existing records stay valid as they are.
 */
return new class extends Migration
{
    private const COMPANY_COLUMNS = [
        'txdmv_number', 'ein',
        'owner_name', 'owner_phone', 'owner_email',
        'contact_phone', 'contact_email',
        'consortium_name', 'consortium_phone', 'consortium_email',
        'insurance_company', 'insurance_policy_number',
        'insurance_agent_name', 'insurance_agent_phone', 'insurance_coverage',
    ];

    public function up(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->date('license_expires_on')->nullable()->index();
            $table->date('hazmat_expires_on')->nullable()->index();
            $table->date('terminated_on')->nullable();

            // Ciphertext, so text rather than a four character column. There is
            // no blind index on purpose: only 10,000 values are possible, so a
            // hash of one would be trivial to reverse.
            $table->text('ssn_last_four')->nullable();
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->unsignedInteger('gvwr')->nullable(); // pounds
            $table->string('body_type', 50)->nullable(); // tractor, trailer, straight truck
        });

        // vehicle_type becomes the DOT / non-DOT selection. What it held until
        // now (tractor, trailer, straight truck) moves to body_type, so nothing
        // already entered is lost.
        DB::table('vehicles')->whereNotNull('vehicle_type')->update([
            'body_type' => DB::raw('vehicle_type'),
        ]);
        DB::table('vehicles')->whereNotNull('vehicle_type')->update(['vehicle_type' => null]);

        Schema::table('companies', function (Blueprint $table) {
            $table->string('txdmv_number', 50)->nullable()->index();
            $table->string('ein', 10)->nullable()->index();

            $table->string('owner_name')->nullable();
            $table->string('owner_phone', 40)->nullable();
            $table->string('owner_email')->nullable();

            $table->string('contact_phone', 40)->nullable();
            $table->string('contact_email')->nullable();

            $table->string('consortium_name')->nullable();
            $table->string('consortium_phone', 40)->nullable();
            $table->string('consortium_email')->nullable();

            $table->string('insurance_company')->nullable();
            $table->string('insurance_policy_number', 100)->nullable();
            $table->string('insurance_agent_name')->nullable();
            $table->string('insurance_agent_phone', 40)->nullable();
            $table->text('insurance_coverage')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropIndex(['txdmv_number']);
            $table->dropIndex(['ein']);
        });
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(self::COMPANY_COLUMNS);
        });

        DB::table('vehicles')->update(['vehicle_type' => DB::raw('body_type')]);
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn(['gvwr', 'body_type']);
        });

        Schema::table('drivers', function (Blueprint $table) {
            $table->dropIndex(['license_expires_on']);
            $table->dropIndex(['hazmat_expires_on']);
        });
        Schema::table('drivers', function (Blueprint $table) {
            $table->dropColumn(['license_expires_on', 'hazmat_expires_on', 'terminated_on', 'ssn_last_four']);
        });
    }
};
