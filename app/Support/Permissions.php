<?php

namespace App\Support;

use App\Models\Permission;
use App\Models\User;

/**
 * One place that answers "is this user allowed to do that".
 *
 * It works with whatever shape the User model uses, and with a
 * hasPermission() method that expects either the name or the slug.
 */
class Permissions
{
    public const VIEW_DOCUMENTS = 'View Documents';
    public const UPLOAD_DOCUMENTS = 'Upload Documents';
    public const REPLACE_DOCUMENTS = 'Replace Documents';
    public const DOWNLOAD_DOCUMENTS = 'Download Documents';
    public const DELETE_DOCUMENTS = 'Delete Documents';

    // Added in Milestone 3, Administrator only by default.
    public const VIEW_SENSITIVE_DOCUMENTS = 'View Sensitive Documents';
    public const VIEW_SENSITIVE_FIELDS = 'View Sensitive Fields';

    /** @var array<string, string|null> name to slug, looked up once per request */
    protected static array $slugs = [];

    public static function allows(?User $user, string $permission): bool
    {
        if (! $user) {
            return false;
        }

        if (method_exists($user, 'hasPermission')) {
            if ($user->hasPermission($permission)) {
                return true;
            }

            $slug = static::slugFor($permission);

            return $slug !== null && $slug !== $permission && (bool) $user->hasPermission($slug);
        }

        if (method_exists($user, 'hasPermissionTo')) {
            return (bool) $user->hasPermissionTo($permission);
        }

        if (method_exists($user, 'permissions')) {
            return $user->permissions()->where('name', $permission)->exists();
        }

        if (method_exists($user, 'roles')) {
            return $user->roles()
                ->whereHas('permissions', fn ($q) => $q->where('name', $permission))
                ->exists();
        }

        if (method_exists($user, 'role')) {
            return (bool) $user->role?->permissions()->where('name', $permission)->exists();
        }

        return false;
    }

    protected static function slugFor(string $name): ?string
    {
        if (array_key_exists($name, static::$slugs)) {
            return static::$slugs[$name];
        }

        return static::$slugs[$name] = Permission::where('name', $name)->value('slug');
    }

    /**
     * Clear the cached lookups. Only needed in tests that change
     * permissions mid-run.
     */
    public static function forget(): void
    {
        static::$slugs = [];
    }

    /**
     * The permission names this user holds, for sharing with the front end.
     *
     * @return array<int, string>
     */
    public static function namesFor(?User $user): array
    {
        if (! $user) {
            return [];
        }

        if (method_exists($user, 'permissions')) {
            return $user->permissions()->pluck('name')->all();
        }

        if (method_exists($user, 'roles')) {
            return $user->roles()
                ->with('permissions:id,name')
                ->get()
                ->flatMap(fn ($role) => $role->permissions->pluck('name'))
                ->unique()
                ->values()
                ->all();
        }

        if (method_exists($user, 'role')) {
            return $user->role?->permissions()->pluck('name')->all() ?? [];
        }

        return [];
    }
}
