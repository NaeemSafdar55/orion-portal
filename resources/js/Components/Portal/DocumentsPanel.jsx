import { useMemo, useState } from 'react';
import { router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    ChevronDown,
    ChevronRight,
    Clock,
    Download,
    FileText,
    Lock,
    Trash2,
    Upload,
    X,
} from 'lucide-react';

function formatDate(value) {
    if (!value) {
        return null;
    }

    const date = new Date(`${value}T00:00:00`);

    if (Number.isNaN(date.getTime())) {
        return value;
    }

    return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
}

function ExpiryPill({ document }) {
    if (!document.expires_on) {
        return <span className="text-xs text-slate-400">No expiry</span>;
    }

    const days = document.days_until_expiry;
    const on = formatDate(document.expires_on);

    if (document.status === 'expired') {
        return (
            <span className="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-medium text-[#E11D23]">
                <AlertTriangle className="h-3.5 w-3.5" />
                Expired {on}
            </span>
        );
    }

    if (document.status === 'warning') {
        return (
            <span className="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700">
                <Clock className="h-3.5 w-3.5" />
                {days} {days === 1 ? 'day' : 'days'} left
            </span>
        );
    }

    return (
        <span className="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">
            <CheckCircle2 className="h-3.5 w-3.5" />
            Valid to {on}
        </span>
    );
}

function Tag({ children, tone = 'slate' }) {
    const tones = {
        slate: 'bg-slate-100 text-slate-600',
        red: 'bg-red-50 text-[#E11D23]',
    };

    return (
        <span className={`rounded px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide ${tones[tone]}`}>
            {children}
        </span>
    );
}

function UploadForm({ type, uploadUrl, onCancel }) {
    const form = useForm({
        document_type_id: type.id,
        file: null,
        label: '',
        issued_on: '',
        expires_on: '',
        notes: '',
    });

    const submit = (event) => {
        event.preventDefault();

        form.post(uploadUrl, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                onCancel();
            },
        });
    };

    const field = 'mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#E11D23] focus:ring-[#E11D23]';
    const label = 'text-xs font-medium text-slate-600';

    return (
        <form onSubmit={submit} className="mt-3 rounded-lg border border-slate-200 bg-slate-50 p-4">
            <div className="grid gap-3 sm:grid-cols-2">
                <div className="sm:col-span-2">
                    <label className={label}>File</label>
                    <input
                        type="file"
                        onChange={(e) => form.setData('file', e.target.files[0])}
                        className="mt-1 w-full text-sm file:mr-3 file:rounded-md file:border-0 file:bg-slate-200 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-slate-700"
                    />
                    {form.errors.file && <p className="mt-1 text-xs text-[#E11D23]">{form.errors.file}</p>}
                </div>

                {type.allow_multiple && (
                    <div>
                        <label className={label}>Label</label>
                        <input
                            type="text"
                            value={form.data.label}
                            onChange={(e) => form.setData('label', e.target.value)}
                            placeholder="Front, Back, 2026"
                            className={field}
                        />
                    </div>
                )}

                <div>
                    <label className={label}>Issued</label>
                    <input
                        type="date"
                        value={form.data.issued_on}
                        onChange={(e) => form.setData('issued_on', e.target.value)}
                        className={field}
                    />
                    {form.errors.issued_on && <p className="mt-1 text-xs text-[#E11D23]">{form.errors.issued_on}</p>}
                </div>

                <div>
                    <label className={label}>
                        Expires {type.requires_expiry && <span className="text-[#E11D23]">required</span>}
                    </label>
                    <input
                        type="date"
                        value={form.data.expires_on}
                        onChange={(e) => form.setData('expires_on', e.target.value)}
                        className={field}
                    />
                    {form.errors.expires_on && <p className="mt-1 text-xs text-[#E11D23]">{form.errors.expires_on}</p>}
                </div>

                <div className="sm:col-span-2">
                    <label className={label}>Notes</label>
                    <input
                        type="text"
                        value={form.data.notes}
                        onChange={(e) => form.setData('notes', e.target.value)}
                        className={field}
                    />
                </div>
            </div>

            {!type.allow_multiple && (
                <p className="mt-3 text-xs text-slate-500">
                    The file currently on file will be kept as history, not deleted.
                </p>
            )}

            <div className="mt-3 flex items-center gap-2">
                <button
                    type="submit"
                    disabled={form.processing}
                    className="inline-flex items-center gap-1.5 rounded-lg bg-[#E11D23] px-4 py-2 text-sm font-semibold text-white hover:bg-[#c4161b] disabled:opacity-50"
                >
                    <Upload className="h-4 w-4" />
                    {form.processing ? 'Uploading...' : 'Upload'}
                </button>
                <button
                    type="button"
                    onClick={onCancel}
                    className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-600"
                >
                    <X className="h-4 w-4" />
                    Cancel
                </button>
            </div>
        </form>
    );
}

function DocumentRow({ document, permissions, muted = false }) {
    const [removing, setRemoving] = useState(false);

    const remove = () => {
        router.delete(`/documents/${document.id}`, {
            preserveScroll: true,
            onFinish: () => setRemoving(false),
        });
    };

    return (
        <div className={`flex flex-wrap items-center gap-x-3 gap-y-1 py-2 ${muted ? 'opacity-60' : ''}`}>
            <FileText className="h-4 w-4 shrink-0 text-slate-400" />

            <span className="text-sm text-slate-900">
                {document.label ? `${document.label} - ` : ''}
                {document.original_name}
            </span>

            {document.size && <span className="text-xs text-slate-400">{document.size}</span>}

            {!muted && <ExpiryPill document={document} />}

            {muted && document.expires_on && (
                <span className="text-xs text-slate-400">
                    {document.status === 'expired' ? 'Expired' : 'Expires'} {formatDate(document.expires_on)}
                </span>
            )}

            <span className="ml-auto flex items-center gap-1">
                {permissions.download && (
                    <a
                        href={document.download_url}
                        className="rounded p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                        title="Download"
                    >
                        <Download className="h-4 w-4" />
                    </a>
                )}

                {permissions.delete && !removing && (
                    <button
                        type="button"
                        onClick={() => setRemoving(true)}
                        className="rounded p-1.5 text-slate-400 hover:bg-red-50 hover:text-[#E11D23]"
                        title="Remove"
                    >
                        <Trash2 className="h-4 w-4" />
                    </button>
                )}

                {removing && (
                    <>
                        <button
                            type="button"
                            onClick={remove}
                            className="rounded-md bg-[#E11D23] px-2 py-1 text-xs font-semibold text-white"
                        >
                            Remove
                        </button>
                        <button
                            type="button"
                            onClick={() => setRemoving(false)}
                            className="rounded-md border border-slate-300 px-2 py-1 text-xs font-medium text-slate-600"
                        >
                            Cancel
                        </button>
                    </>
                )}
            </span>
        </div>
    );
}

function TypeBlock({ type, documents, permissions, uploadUrl }) {
    const [uploading, setUploading] = useState(false);
    const [showHistory, setShowHistory] = useState(false);

    const current = documents.filter((d) => d.is_current);
    const history = documents.filter((d) => !d.is_current);

    return (
        <div className="border-t border-slate-100 py-3 first:border-t-0 first:pt-0">
            <div className="flex flex-wrap items-center gap-2">
                <span className="text-sm font-semibold text-slate-900">{type.name}</span>

                {type.required && <Tag>Required</Tag>}
                {type.restricted && (
                    <span className="inline-flex items-center gap-1 rounded bg-red-50 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-[#E11D23]">
                        <Lock className="h-3 w-3" />
                        Restricted
                    </span>
                )}

                {current.length === 0 && (
                    <span className="text-xs text-slate-400">Nothing on file</span>
                )}

                {permissions.upload && !uploading && (
                    <button
                        type="button"
                        onClick={() => setUploading(true)}
                        className="ml-auto inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:border-slate-400 hover:text-slate-900"
                    >
                        <Upload className="h-3.5 w-3.5" />
                        {current.length > 0 && !type.allow_multiple ? 'Replace' : 'Upload'}
                    </button>
                )}
            </div>

            {current.map((document) => (
                <DocumentRow key={document.id} document={document} permissions={permissions} />
            ))}

            {uploading && (
                <UploadForm type={type} uploadUrl={uploadUrl} onCancel={() => setUploading(false)} />
            )}

            {history.length > 0 && (
                <div className="mt-1">
                    <button
                        type="button"
                        onClick={() => setShowHistory((open) => !open)}
                        className="inline-flex items-center gap-1 text-xs font-medium text-slate-500 hover:text-slate-800"
                    >
                        {showHistory ? <ChevronDown className="h-3.5 w-3.5" /> : <ChevronRight className="h-3.5 w-3.5" />}
                        {history.length} earlier {history.length === 1 ? 'version' : 'versions'} on file
                    </button>

                    {showHistory && (
                        <div className="mt-1 border-l-2 border-slate-100 pl-3">
                            {history.map((document) => (
                                <DocumentRow
                                    key={document.id}
                                    document={document}
                                    permissions={permissions}
                                    muted
                                />
                            ))}
                        </div>
                    )}
                </div>
            )}
        </div>
    );
}

/**
 * The documents card for a driver, vehicle or company page.
 */
export default function DocumentsPanel({ documents = [], documentTypes = [], permissions = {}, uploadUrl }) {
    const byType = useMemo(() => {
        const map = new Map();

        documents.forEach((document) => {
            const list = map.get(document.document_type_id) ?? [];
            list.push(document);
            map.set(document.document_type_id, list);
        });

        return map;
    }, [documents]);

    const needingAttention = documents.filter(
        (d) => d.is_current && (d.status === 'expired' || d.status === 'warning'),
    ).length;

    return (
        <div className="mt-5 rounded-xl border border-slate-200 bg-white p-6">
            <div className="flex items-center justify-between">
                <h2 className="text-sm font-semibold text-slate-900">Documents</h2>

                {needingAttention > 0 ? (
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700">
                        <AlertTriangle className="h-3.5 w-3.5" />
                        {needingAttention} need attention
                    </span>
                ) : (
                    <span className="text-xs text-slate-400">Nothing expiring soon</span>
                )}
            </div>

            <div className="mt-4">
                {documentTypes.map((type) => (
                    <TypeBlock
                        key={type.id}
                        type={type}
                        documents={byType.get(type.id) ?? []}
                        permissions={permissions}
                        uploadUrl={uploadUrl}
                    />
                ))}
            </div>

            <p className="mt-4 border-t border-slate-100 pt-3 text-xs text-slate-500">
                Files are stored privately and served only to signed in users with the right
                permission. Uploading a replacement keeps the previous copy as history rather than
                deleting it.
            </p>
        </div>
    );
}
