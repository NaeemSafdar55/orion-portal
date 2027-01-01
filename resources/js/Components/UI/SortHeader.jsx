import { Link } from '@inertiajs/react';
import { ArrowDown, ArrowUp, ChevronsUpDown } from 'lucide-react';

/**
 * Table heading that sorts the list. Clicking the column already in use
 * reverses it. The search and filters are kept, and the list goes back to
 * page one.
 */
export default function SortHeader({ path, column, filters, defaultSort, children }) {
    const active = (filters?.sort ?? defaultSort) === column;
    const descending = active && filters?.direction === 'desc';
    const Icon = !active ? ChevronsUpDown : descending ? ArrowDown : ArrowUp;

    const query = Object.fromEntries(
        Object.entries({
            ...filters,
            sort: column,
            direction: active && !descending ? 'desc' : 'asc',
        }).filter(([, value]) => value),
    );

    return (
        <th
            className="whitespace-nowrap px-4 py-3 font-semibold text-slate-700"
            aria-sort={active ? (descending ? 'descending' : 'ascending') : undefined}
        >
            <Link
                href={`${path}?${new URLSearchParams(query)}`}
                preserveScroll
                className="inline-flex items-center gap-1 hover:text-[#E11D23]"
            >
                {children}
                <Icon className={`h-3.5 w-3.5 ${active ? 'text-[#E11D23]' : 'text-slate-300'}`} />
            </Link>
        </th>
    );
}
