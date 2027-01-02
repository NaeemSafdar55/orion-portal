import { useState } from 'react';
import { router } from '@inertiajs/react';
import { Ban, RotateCcw } from 'lucide-react';

/**
 * Small pill showing whether a record is in service.
 * Exported on its own so it can be dropped into list pages later.
 */
export function StatusBadge({ active }) {
    if (! active) {
        return (
            <span className="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">
                <span className="h-1.5 w-1.5 rounded-full bg-slate-400" />
                Inactive
            </span>
        );
    }

    return (
        <span className="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">
            <span className="h-1.5 w-1.5 rounded-full bg-emerald-500" />
            Active
        </span>
    );
}

/**
 * Status pill plus the Deactivate / Mark active control.
 *
 * Sits in the page header action row, so it stays on one line and does
 * not open a modal. Deactivating asks for a second click first.
 *
 * Props:
 *   statusUrl   `/drivers/${driver.id}/status`
 *   record      the model, needs deactivated_at
 *   label       'driver', 'vehicle', 'company'
 */
export default function RecordStatus({ statusUrl, record, label, canChange = true }) {
    const [confirming, setConfirming] = useState(false);
    const [working, setWorking] = useState(false);

    // `active` is the single source of truth, the same column the list
    // pages and their filters use.
    const inactive = record?.active === false || record?.active === 0;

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

    const outline =
        'inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-600 hover:border-slate-400 hover:text-slate-900 disabled:opacity-50';

    // Roles without the edit permission see the status but cannot change it
    if (! canChange) {
        return <StatusBadge active={! inactive} />;
    }

    if (confirming && ! inactive) {
        return (
            <>
                <button
                    type="button"
                    onClick={submit}
                    disabled={working}
                    title={`The ${label} and all of its history are kept. It leaves the active list and will not raise expiry alerts.`}
                    className="inline-flex items-center gap-1.5 rounded-lg bg-[#E11D23] px-3 py-2 text-sm font-semibold text-white hover:bg-[#c4161b] disabled:opacity-50"
                >
                    <Ban className="h-4 w-4" />
                    {working ? 'Working...' : 'Confirm deactivate'}
                </button>
                <button type="button" onClick={() => setConfirming(false)} className={outline}>
                    Cancel
                </button>
            </>
        );
    }

    return (
        <>
            <StatusBadge active={! inactive} />
            <button
                type="button"
                onClick={() => (inactive ? submit() : setConfirming(true))}
                disabled={working}
                title={
                    inactive
                        ? `Put this ${label} back into service.`
                        : `Take this ${label} out of service. The record and its history are kept.`
                }
                className={outline}
            >
                {inactive ? <RotateCcw className="h-4 w-4" /> : <Ban className="h-4 w-4" />}
                {working ? 'Working...' : inactive ? 'Mark active' : 'Deactivate'}
            </button>
        </>
    );
}
