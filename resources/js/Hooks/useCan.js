import { usePage } from '@inertiajs/react';

/**
 * Returns a can('drivers.edit') check against the signed in user's role.
 * The server enforces the same permissions, so this only decides which
 * buttons are shown.
 */
export default function useCan() {
    const { auth } = usePage().props;
    const held = auth?.permissions ?? [];

    return (slug) => held.includes(slug);
}
