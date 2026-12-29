export type ToastKind = 'success' | 'error' | 'info';

export interface Toast {
	id: number;
	kind: ToastKind;
	message: string;
}

export const toasts = $state<Toast[]>([]);

let nextId = 1;

export function addToast(message: string, kind: ToastKind = 'info', duration = 4500): void {
	const id = nextId++;
	toasts.push({ id, kind, message });
	if (duration > 0) {
		setTimeout(() => dismissToast(id), duration);
	}
}

export function dismissToast(id: number): void {
	const index = toasts.findIndex((toast) => toast.id === id);
	if (index !== -1) toasts.splice(index, 1);
}
