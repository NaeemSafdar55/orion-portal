import { useState } from 'react';
import { Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    Check,
    CheckCircle2,
    Clock,
    RotateCcw,
    Truck,
    User as UserIcon,
    Building2,
} from 'lucide-react';
import PortalLayout from '@/Layouts/PortalLayout';
import Flash from '@/Components/UI/Flash';
import ConfirmDialog from '@/Components/UI/ConfirmDialog';

function formatDate(value) {
    if (!value) {
        return null;
    }

    const date = new Date(`${value.toLocaleString()}T00:00:00`);

    if (Number.isNaN(date.getTime())) {
        return value;
    }

    return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
}

const recordIcons = {
    Driver: UserIcon,
    Vehicle: Truck,
    Company: Building2,
};

function Tile({ label, value, tone, active, onClick }) {
    const tones = {
        red: 'border-red-200 bg-red-50 text-[#E11D23]',
        amber: 'border-amber-200 bg-amber-50 text-amber-700',
        slate: 'border-slate-200 bg-white text-slate-600',
    };

    return (
        <button
            type="button"
            onClick={onClick}
            className={`flex-1 rounded-xl border px-5 py-4 text-left transition ${tones[tone]} ${
                active ? 'ring-2 ring-offset-1 ring-slate-300' : 'hover:border-slate-300'
            }`}
        >
            <div className="text-2xl font-semibold">{value.toLocaleString()}</div>
            <div className="mt-0.5 text-xs font-medium uppercase tracking-wide">{label}</div>
        </button>
    );
}

function StagePill({ stage }) {
    if (stage === 'expired') {
        return (
            <span className="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-medium text-[#E11D23]">
                <AlertTriangle className="h-3.5 w-3.5" />
                Expired
            </span>
        );
    }

    return (
        <span className="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700">
            <Clock className="h-3.5 w-3.5" />
            Expiring
        </span>
    );
}

export default function Notifications({ alerts, filters, counts, companies, can }) {
    const [working, setWorking] = useState(null);

    const go = (changes) => {
        router.get(
            '/notifications',
            { ...filters, ...changes },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const acknowledge = (id) => {
        setWorking(id);

        router.patch(`/notifications/${id}/acknowledge`, {}, {
            preserveScroll: true,
            onFinish: () => setWorking(null),
        });
    };

    const reopen = (id) => {
        setWorking(id);

        router.patch(`/notifications/${id}/reopen`, {}, {
            preserveScroll: true,
            onFinish: () => setWorking(null),
        });
    };

    const [confirmAll, setConfirmAll] = useState(false);
    const [acknowledgingAll, setAcknowledgingAll] = useState(false);

    const acknowledgeAll = () => {
        setAcknowledgingAll(true);

        router.post('/notifications/acknowledge-all', {
            stage: filters.stage ?? '',
            company: filters.company ?? '',
        }, {
            preserveScroll: true,
            onFinish: () => {
                setAcknowledgingAll(false);
                setConfirmAll(false);
            },
        });
    };

    // How many open alerts the current filters match, across every page
    const matching = alerts.total ?? alerts.data.length;

    const tab = (key, label) => (
        <button
            type="button"
            onClick={() => go({ status: key, page: 1 })}
            className={`rounded-full px-3 py-1.5 text-sm font-medium transition ${
                filters.status === key
                    ? 'bg-[#E11D23] text-white'
                    : 'text-slate-600 hover:bg-slate-100'
            }`}
        >
            {label}
        </button>
    );

    const open = filters.status !== 'acknowledged';

    const openCount = counts.expired + counts.warning;

    const subtitle = filters.status === 'acknowledged'
        ? counts.acknowledged.toLocaleString()+' acknowledged'
        : openCount.toLocaleString()+' open '+(openCount === 1 ? 'alert' : 'alerts')
            +(filters.stage ? ', filtered' : '');

    return (
        <PortalLayout title="Notifications" subtitle={subtitle}>
            <Flash />

            <div className="flex gap-3">
                <Tile
                    label="Expired"
                    value={counts.expired}
                    tone="red"
                    active={filters.stage === 'expired'}
                    onClick={() => go({ stage: filters.stage === 'expired' ? '' : 'expired', status: 'open', page: 1 })}
                />
                <Tile
                    label="Expiring soon"
                    value={counts.warning}
                    tone="amber"
                    active={filters.stage === 'warning'}
                    onClick={() => go({ stage: filters.stage === 'warning' ? '' : 'warning', status: 'open', page: 1 })}
                />
                <Tile
                    label="Acknowledged"
                    value={counts.acknowledged}
                    tone="slate"
                    active={filters.status === 'acknowledged'}
                    onClick={() => go({ status: 'acknowledged', stage: '', page: 1 })}
                />
            </div>

            <div className="mt-5 rounded-xl border border-slate-200 bg-white">
                <div className="flex flex-wrap items-center gap-3 border-b border-slate-100 p-4">
                    <div className="flex items-center gap-1">
                        {tab('open', 'Open')}
                        {tab('acknowledged', 'Acknowledged')}
                        {tab('all', 'All')}
                    </div>

                    <select
                        value={filters.company ?? ''}
                        onChange={(e) => go({ company: e.target.value, page: 1 })}
                        className="rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    >
                        <option value="">All companies</option>
                        {companies.map((company) => (
                            <option key={company.id} value={company.id}>
                                {company.name}
                            </option>
                        ))}
                    </select>

                    {can.acknowledge && open && alerts.data.length > 0 && (
                        <button
                            type="button"
                            onClick={() => setConfirmAll(true)}
                            className="ml-auto inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-600 hover:border-slate-400 hover:text-slate-900"
                        >
                            <Check className="h-4 w-4" />
                            Acknowledge everything matching these filters
                        </button>
                    )}
                </div>

                {alerts.data.length === 0 ? (
                    <div className="flex flex-col items-center gap-2 px-6 py-16 text-center">
                        <CheckCircle2 className="h-8 w-8 text-emerald-500" />
                        <p className="text-sm font-medium text-slate-900">Nothing needs attention</p>
                        <p className="text-sm text-slate-500">
                            Alerts appear here as documents approach their expiry date.
                        </p>
                    </div>
                ) : (
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b border-slate-100 text-left text-xs uppercase tracking-wide text-slate-500">
                                <th className="px-4 py-3 font-medium">Record</th>
                                <th className="px-4 py-3 font-medium">Document</th>
                                <th className="px-4 py-3 font-medium">Company</th>
                                <th className="px-4 py-3 font-medium">Expiry</th>
                                <th className="px-4 py-3 font-medium">Status</th>
                                <th className="px-4 py-3" />
                            </tr>
                        </thead>
                        <tbody>
                            {alerts.data.map((alert) => {
                                const Icon = recordIcons[alert.record_kind] ?? UserIcon;

                                return (
                                    <tr key={alert.id} className="border-b border-slate-50 last:border-0">
                                        <td className="px-4 py-3">
                                            <Link
                                                href={alert.record_url}
                                                className="inline-flex items-center gap-2 font-medium text-slate-900 hover:text-[#E11D23]"
                                            >
                                                <Icon className="h-4 w-4 text-slate-400" />
                                                {alert.record_label}
                                            </Link>
                                        </td>
                                        <td className="px-4 py-3 text-slate-600">{alert.type_name}</td>
                                        <td className="px-4 py-3 text-slate-500">{alert.company ?? '-'}</td>
                                        <td className="px-4 py-3 text-slate-600">{formatDate(alert.expires_on)}</td>
                                        <td className="px-4 py-3">
                                            {alert.acknowledged_at ? (
                                                <span className="text-xs text-slate-500">
                                                    Acknowledged {formatDate(alert.acknowledged_at)}
                                                    {alert.acknowledged_by ? ` by ${alert.acknowledged_by}` : ''}
                                                </span>
                                            ) : (
                                                <StagePill stage={alert.stage} />
                                            )}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            {can.acknowledge && !alert.acknowledged_at && (
                                                <button
                                                    type="button"
                                                    onClick={() => acknowledge(alert.id)}
                                                    disabled={working === alert.id}
                                                    className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:border-slate-400 hover:text-slate-900 disabled:opacity-50"
                                                >
                                                    <Check className="h-3.5 w-3.5" />
                                                    Acknowledge
                                                </button>
                                            )}

                                            {can.acknowledge && alert.acknowledged_at && (
                                                <button
                                                    type="button"
                                                    onClick={() => reopen(alert.id)}
                                                    disabled={working === alert.id}
                                                    className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-medium text-slate-500 hover:border-slate-400 disabled:opacity-50"
                                                >
                                                    <RotateCcw className="h-3.5 w-3.5" />
                                                    Reopen
                                                </button>
                                            )}
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                )}

                {alerts.links && alerts.last_page > 1 && (
                    <div className="flex flex-wrap items-center gap-1 border-t border-slate-100 p-4">
                        {alerts.links.map((link, index) => (
                            <button
                                key={index}
                                type="button"
                                disabled={!link.url}
                                onClick={() => link.url && router.get(link.url, {}, { preserveScroll: true, preserveState: true })}
                                className={`rounded-md px-3 py-1.5 text-sm ${
                                    link.active
                                        ? 'bg-[#E11D23] text-white'
                                        : link.url
                                          ? 'text-slate-600 hover:bg-slate-100'
                                          : 'text-slate-300'
                                }`}
                                dangerouslySetInnerHTML={{ __html: link.label }}
                            />
                        ))}
                    </div>
                )}
            </div>

            <p className="mt-4 text-xs text-slate-500">
                Each document raises one alert when it enters its warning window and one if it
                expires. Acknowledging does not change the document, it only clears the alert from
                this list.
            </p>

            <ConfirmDialog
                open={confirmAll}
                title={`Acknowledge ${matching.toLocaleString()} ${matching === 1 ? 'alert' : 'alerts'}?`}
                message="This clears every open alert that matches the current filters, on every page, not just the rows you can see. The documents themselves are not changed, and any alert can be reopened from the Acknowledged tab."
                confirmLabel="Acknowledge all"
                processingLabel="Acknowledging..."
                processing={acknowledgingAll}
                onConfirm={acknowledgeAll}
                onCancel={() => setConfirmAll(false)}
            />
        </PortalLayout>
    );
}
