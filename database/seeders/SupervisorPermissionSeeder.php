<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Supervisor is "read and print only". That means they can view records
 * and download ordinary documents to print them, but they do not see the
 * user and role administration screens.
 *
 * Restricted document types such as Drug Test stay Administrator only,
 * because those are guarded by documents.view_sensitive, which is not
 * given here.
 *
 * Safe to run more than once:
 *
 *     php artisan db:seed --class=SupervisorPermissionSeeder --force
 */
class SupervisorPermissionSeeder extends Seeder
{
    /** Read permissions a Supervisor should not hold. */
    public const EXCLUDED = ['users.view', 'roles.view'];

    /** Extra permissions on top of the read ones. */
    public const EXTRA = ['reports.print', 'documents.download'];

    public function run(): void
    {
        $supervisor = Role::where('slug', 'supervisor')->first();

        if (! $supervisor) {
            $this->command?->warn('No Supervisor role found, nothing changed.');

            return;
        }

        $ids = Permission::query()
            ->where(function ($q) {
                $q->where('slug', 'like', '%.view')
                    ->orWhereIn('slug', self::EXTRA);
            })
            ->whereNotIn('slug', self::EXCLUDED)
            ->pluck('id');

        $supervisor->permissions()->sync($ids);

        $this->command?->info('Supervisor now holds: '
            .$supervisor->permissions()->orderBy('slug')->pluck('slug')->implode(', '));
    }
}
