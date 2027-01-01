/**
 * Dates with no time of day, such as an expiry or a hire date, arrive as
 * midnight UTC. Reading one straight into new Date() shows the day before
 * anywhere west of London, so only the date part is used.
 */
const dayOf = (value) => value.substring(0, 10);

export function formatDate(value) {
    if (!value) return null;

    return new Date(`${dayOf(value)}T00:00:00`).toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });
}

/** True once the day itself has passed. A date of today still counts as valid. */
export function isPast(value) {
    return Boolean(value) && new Date(`${dayOf(value)}T23:59:59`) < new Date();
}
