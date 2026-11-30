import type { ReactElement } from 'react';
import React, { createContext, useState, useCallback } from 'react';

type ToastType = 'success' | 'error' | 'warning' | 'info';

interface Toast {
    id: string;
    type: ToastType;
    title: string;
    description?: string;
}

interface ToastContextValue {
    toasts: Toast[];
    addToast: (toast: Omit<Toast, 'id'>) => void;
    removeToast: (id: string) => void;
}

const ToastContext = createContext<ToastContextValue | undefined>(undefined);

const TOAST_DURATION = 5000;

export function ToastProvider({ children }: { children: React.ReactNode }): ReactElement {
    const [toasts, setToasts] = useState<Toast[]>([]);

    const removeToast = useCallback((id: string) => {
        setToasts((prev) => prev.filter((t) => t.id !== id));
    }, []);

    const addToast = useCallback(
        (toast: Omit<Toast, 'id'>) => {
            const id = `toast-${String(Date.now())}-${Math.random().toString(36).slice(2)}`;
            setToasts((prev) => [...prev, { ...toast, id }]);
            setTimeout(() => {
                removeToast(id);
            }, TOAST_DURATION);
        },
        [removeToast],
    );

    return (
        <ToastContext.Provider value={{ toasts, addToast, removeToast }}>
            {children}
            <ToastContainer toasts={toasts} onDismiss={removeToast} />
        </ToastContext.Provider>
    );
}

const typeStyles: Record<ToastType, string> = {
    success:
        'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-100',
    error: 'border-red-200 bg-red-50 text-red-900 dark:border-red-800 dark:bg-red-950 dark:text-red-100',
    warning: 'border-border bg-muted text-orange-700 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-100',
    info: 'border-blue-200 bg-blue-50 text-blue-900 dark:border-blue-800 dark:bg-blue-950 dark:text-blue-100',
};

function ToastContainer({ toasts, onDismiss }: { toasts: Toast[]; onDismiss: (id: string) => void }) {
    if (toasts.length === 0) return null;

    return (
        <div className="fixed right-4 bottom-4 z-[100] flex max-w-sm flex-col gap-2">
            {toasts.map((toast) => (
                <div
                    key={toast.id}
                    className={`animate-slideUp rounded-lg border px-4 py-3 shadow-md ${typeStyles[toast.type]}`}
                    role="alert"
                >
                    <div className="flex items-start justify-between gap-2">
                        <div>
                            <p className="text-sm font-medium">{toast.title}</p>
                            {toast.description && <p className="mt-1 text-xs opacity-80">{toast.description}</p>}
                        </div>
                        <button
                            onClick={() => {
                                onDismiss(toast.id);
                            }}
                            className="shrink-0 rounded p-0.5 opacity-60 transition-opacity hover:opacity-100"
                            aria-label="Dismiss notification"
                        >
                            <svg
                                width="14"
                                height="14"
                                viewBox="0 0 14 14"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="2"
                            >
                                <path d="M1 1l12 12M13 1L1 13" />
                            </svg>
                        </button>
                    </div>
                </div>
            ))}
        </div>
    );
}
