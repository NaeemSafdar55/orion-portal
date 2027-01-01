import { formatDate, isPast } from '@/Utils/dates';

/** An expiry date, in red once it has passed. */
export default function ExpiryDate({ value }) {
    if (!value) return '—';

    if (isPast(value)) {
        return <span className="font-medium text-red-600">Expired {formatDate(value)}</span>;
    }

    return formatDate(value);
}
