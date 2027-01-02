import { Link, router } from '@inertiajs/react';
import { UserRound, Plus, ChevronRight } from 'lucide-react';
import PortalLayout from '@/Layouts/PortalLayout';
import SearchInput from '@/Components/UI/SearchInput';
import Pagination from '@/Components/UI/Pagination';
import EmptyState from '@/Components/UI/EmptyState';
import SortHeader from '@/Components/UI/SortHeader';
import ExpiryDate from '@/Components/UI/ExpiryDate';
import Flash from '@/Components/UI/Flash';
import useCan from '@/Hooks/useCan';

export default function Index({ drivers, companies, filters, total }) {
    const can = useCan();
    const searching = Boolean(filters?.search);

    const setCompany = (value) => {
        router.get('/drivers', {
            ...filters,
            company: value || undefined,
            page: undefined,
        }, { preserveState: true, replace: true, preserveScroll: true });
    };

    return (
        <PortalLayout
            title="Drivers"
            subtitle={`${total} ${total === 1 ? 'driver' : 'drivers'} across all companies`}
            actions={can('drivers.create') && (
                <Link
                    href={`/drivers/create${filters?.company ? `?company=${filters.company}` : ''}`}
                    className="inline-flex items-center gap-1.5 rounded-lg bg-[#E11D23] px-4 py-2 text-sm font-semibold text-white hover:bg-[#c4161b]"
                >
                    <Plus className="h-4 w-4" />
                    Add Driver
                </Link>
            )}
        >
            <Flash />

            <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div className="flex flex-col gap-3 border-b border-slate-200 px-4 py-3 lg:flex-row lg:items-center lg:justify-between">
                    <SearchInput
                        value={filters?.search ?? ''}
                        placeholder="Search name or license number"
                        routeName="/drivers"
                        extra={{ company: filters?.company, status: filters?.status, sort: filters?.sort, direction: filters?.direction }}
                    />

                    <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
                        <select
                            value={filters?.company ?? ''}
                            onChange={(e) => setCompany(e.target.value)}
                            className="rounded-lg border-slate-300 text-sm shadow-sm focus:border-[#E11D23] focus:ring-[#E11D23]"
                        >
                            <option value="">All companies</option>
                            {companies.map((c) => (
                                <option key={c.id} value={c.id}>{c.name}</option>
                            ))}
                        </select>

                        <div className="flex gap-1">
                            {[
                                { key: undefined, label: 'All' },
                                { key: 'active', label: 'Active' },
                                { key: 'inactive', label: 'Inactive' },
                            ].map(({ key, label }) => (
                                <Link
                                    key={label}
                                    href={`/drivers?${new URLSearchParams({
                                        ...(filters?.company ? { company: filters.company } : {}),
                                        ...(key ? { status: key } : {}),
                                        ...(filters?.sort ? { sort: filters.sort, direction: filters.direction ?? 'asc' } : {}),
                                    }).toString()}`}
                                    preserveScroll
                                    className={[
                                        'rounded-full px-3 py-1.5 text-xs font-medium transition-colors',
                                        (filters?.status ?? undefined) === key
                                            ? 'bg-[#E11D23] text-white'
                                            : 'text-slate-600 hover:bg-slate-100',
                                    ].join(' ')}
                                >
                                    {label}
                                </Link>
                            ))}
                        </div>
                    </div>
                </div>

                {drivers.data.length === 0 ? (
                    <EmptyState
                        icon={UserRound}
                        title={searching ? 'No drivers match that search' : 'No drivers yet'}
                        description={
                            searching
                                ? 'Try a different name, or the full license number. License searches have to match exactly because the numbers are stored encrypted.'
                                : 'Add a driver to get started.'
                        }
                        actionLabel={searching || ! can('drivers.create') ? null : 'Add Driver'}
                        actionHref={searching || ! can('drivers.create') ? null : '/drivers/create'}
                    />
                ) : (
                    <>
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b border-slate-200 bg-slate-50 text-left">
                                        <SortHeader path="/drivers" column="last_name" filters={filters} defaultSort="last_name">Driver</SortHeader>
                                        <th className="px-4 py-3 font-semibold text-slate-700">Company</th>
                                        <th className="px-4 py-3 font-semibold text-slate-700">License</th>
                                        <SortHeader path="/drivers" column="license_expires_on" filters={filters} defaultSort="last_name">CDL expires</SortHeader>
                                        <th className="px-4 py-3 font-semibold text-slate-700">Endorsements</th>
                                        <SortHeader path="/drivers" column="hazmat_expires_on" filters={filters} defaultSort="last_name">Hazmat expires</SortHeader>
                                        <th className="px-4 py-3 font-semibold text-slate-700">Status</th>
                                        <th className="w-10" />
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {drivers.data.map((driver) => (
                                        <tr key={driver.id} className="group hover:bg-slate-50">
                                            <td className="px-4 py-3">
                                                <Link
                                                    href={`/drivers/${driver.id}`}
                                                    className="font-medium text-slate-900 hover:text-[#E11D23]"
                                                >
                                                    {driver.last_name}, {driver.first_name}
                                                </Link>
                                            </td>
                                            <td className="px-4 py-3">
                                                <Link
                                                    href={`/companies/${driver.company?.id}`}
                                                    className="text-slate-500 hover:text-[#E11D23]"
                                                >
                                                    {driver.company?.name ?? '—'}
                                                </Link>
                                            </td>
                                            <td className="px-4 py-3 text-slate-500">
                                                {driver.license_class ? `Class ${driver.license_class}` : '—'}
                                                {driver.license_state && (
                                                    <span className="ml-1.5 text-xs text-slate-400">{driver.license_state}</span>
                                                )}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-slate-500"><ExpiryDate value={driver.license_expires_on} /></td>
                                            <td className="px-4 py-3 text-slate-500">{driver.endorsements || '—'}</td>
                                            <td className="whitespace-nowrap px-4 py-3 text-slate-500"><ExpiryDate value={driver.hazmat_expires_on} /></td>
                                            <td className="px-4 py-3">
                                                <span
                                                    className={[
                                                        'inline-flex rounded-full px-2 py-0.5 text-xs font-medium',
                                                        driver.active
                                                            ? 'bg-emerald-50 text-emerald-700'
                                                            : 'bg-slate-100 text-slate-500',
                                                    ].join(' ')}
                                                >
                                                    {driver.active ? 'Active' : 'Inactive'}
                                                </span>
                                            </td>
                                            <td className="px-2">
                                                <Link href={`/drivers/${driver.id}`} aria-label="Open driver">
                                                    <ChevronRight className="h-4 w-4 text-slate-300 group-hover:text-slate-500" />
                                                </Link>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <Pagination links={drivers.links} from={drivers.from} to={drivers.to} total={drivers.total} />
                    </>
                )}
            </div>
        </PortalLayout>
    );
}
