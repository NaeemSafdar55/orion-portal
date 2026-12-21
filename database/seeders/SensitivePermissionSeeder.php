<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Support\Permissions;
use Illuminate\Database\Seeder;

/**
 * Adds the two Milestone 3 permissions and gives them to Administrator
 * only. Richard can tick them onto Manager or Supervisor himself from
 * the Roles and Permissions screen whenever he wants to.
 *
 * Name, slug and group are set explicitly to match the existing
 * convention, which is group.action. Any other column the permissions
 * table carries is copied from an existing row so nothing is missed.
 */
class SensitivePermissionSeeder extends Seeder
{
    protected function definitions(): array
    {
        return [
            [
                'name' => Permissions::VIEW_SENSITIVE_DOCUMENTS,
                'slug' => 'documents.view_sensitive',
                'group' => 'Documents',
            ],
            [
                'name' => Permissions::VIEW_SENSITIVE_FIELDS,
                'slug' => 'drivers.view_sensitive',
                'group' => 'Drivers',
            ],
        ];
    }

    public function run(): void
    {
        $template = Permission::where('name', Permissions::VIEW_DOCUMENTS)->first();

        if (! $template) {
            $this->command?->error('Could not find the "View Documents" permission to model the new ones on.');

            return;
        }

        $ids = [];

        foreach ($this->definitions() as $definition) {
            $permission = $this->upsert($template, $definition);

            $ids[] = $permission->id;

            $this->command?->line('  '.$permission->name.'  ('.$permission->slug.')');
        }

        $administrator = Role::where('name', 'Administrator')->first();

        if (! $administrator) {
            $this->command?->error('Could not find the Administrator role.');

            return;
        }

        $administrator->permissions()->syncWithoutDetaching($ids);

        $this->command?->info('Granted to Administrator only.');
    }

    protected function upsert(Permission $template, array $definition): Permission
    {
        $existing = Permission::where('name', $definition['name'])
            ->orWhere('slug', $definition['slug'])
            ->first();

        if ($existing) {
            $existing->forceFill($definition)->save();

            return $existing;
        }

        $attributes = $template->getAttributes();

        unset($attributes[$template->getKeyName()], $attributes['created_at'], $attributes['updated_at']);

        // Start from the template so any extra columns come across, then
        // overwrite the three that identify the permission.
        $attributes = array_merge($attributes, $definition);

        $permission = new Permission();
        $permission->forceFill($attributes)->save();

        return $permission;
    }
}
