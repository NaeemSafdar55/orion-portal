import { useState } from 'react';
import { router } from '@inertiajs/react';

/**
 * Small pill showing whether a record is in service.
 * Exported on its own so it can be dropped into list pages later.
 */
export function StatusBadge({ deactivatedAt, className = '' }) {
    const inactive = Boolean(deactivatedAt);

    return (
        <span
            className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium ${className}`}
            style={
                inactive
                    ? { backgroundColor: '#F3F4F6', color: '#4B5563' }
                    : { backgroundColor: '#ECFDF5', color: '#047857' }
            }
        >
            <span
                className="h-1.5 w-1.5 rounded-full"
                style={{ backgroundColor: inactive ? '#9CA3AF' : '#10B981' }}
            />
            {inactive ? 'Inactive' : 'Active'}
        </span>
    );
}

function formatDate(value) {
    if (!value) {
        return null;
    }

    const date = new Date(String(value).replace(' ', 'T'));

    if (Number.isNaN(date.getTime())) {
        return null;
    }

    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
}

/**
 * Status pill plus the Deactivate / Mark active control.
 *
 * Props:
 *   statusUrl   route('drivers.status', driver.id)
 *   record      the model, needs deactivated_at
 *   label       'driver', 'vehicle', 'company'
 */
export default function RecordStatus({ statusUrl, record, label }) {
    const [confirming, setConfirming] = useState(false);
    const [working, setWorking] = useState(false);

    const inactive = Boolean(record?.deactivated_at);
    const on = formatDate(record?.deactivated_at);

    const submit = () => {
        setWorking(true);

        router.patch(
            statusUrl,
            {},
            {
                preserveScroll: true,
                onFinish: () => {
                    setWorking(false);
                    setConfirming(false);
                },
            },
        );
    };

    const outline = {
        borderColor: '#D1D5DB',
        color: '#374151',
        backgroundColor: '#FFFFFF',
    };

    if (confirming) {
        return (
            <div
                className="w-full max-w-sm rounded-lg border p-4"
                style={{ borderColor: '#E5E7EB', backgroundColor: '#F9FAFB' }}
            >
                <p className="text-sm font-semibold" style={{ color: '#111827' }}>
                    Deactivate this {label}?
                </p>
                <p className="mt-1 text-sm" style={{ color: '#4B5563' }}>
                    The record and all of its history are kept. It is taken out of the
                    active list and will not raise expiry alerts. You can mark it
                    active again at any time.
                </p>
                <div className="mt-3 flex items-center gap-2">
                    <button
                        type="button"
                        onClick={submit}
                        disabled={working}
                        className="inline-flex items-center rounded-md px-3 py-2 text-sm font-semibold text-white transition disabled:opacity-50"
                        style={{ backgroundColor: '#E11D23' }}
                    >
                        {working ? 'Working...' : 'Yes, deactivate'}
                    </button>
                    <button
                        type="button"
                        onClick={() => setConfirming(false)}
                        className="inline-flex items-center rounded-md border px-3 py-2 text-sm font-semibold transition"
                        style={outline}
                    >
                        Cancel
                    </button>
                </div>
            </div>
        );
    }

    return (
        <div className="flex flex-col items-start gap-1">
            <div className="flex items-center gap-2">
                <StatusBadge deactivatedAt={record?.deactivated_at} />
                <button
                    type="button"
                    onClick={() => (inactive ? submit() : setConfirming(true))}
                    disabled={working}
                    className="inline-flex items-center rounded-md border px-3 py-2 text-sm font-semibold transition disabled:opacity-50"
                    style={outline}
                >
                    {working ? 'Working...' : inactive ? 'Mark active' : 'Deactivate'}
                </button>
            </div>
            {inactive && on && (
                <p className="text-xs" style={{ color: '#6B7280' }}>
                    Inactive since {on}
                </p>
            )}
        </div>
    );
}
