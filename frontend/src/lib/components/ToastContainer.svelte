<script lang="ts">
	import { X } from '@lucide/svelte';
	import { dismissToast, toasts } from '#lib/toast.svelte';

	function alertClass(kind: 'success' | 'error' | 'info'): string {
		if (kind === 'success') return 'alert-success';
		if (kind === 'error') return 'alert-error';
		return 'alert-info';
	}
</script>

<div
	class="pointer-events-none fixed inset-x-0 top-4 z-50 flex flex-col items-center gap-2 px-4 sm:items-end sm:px-6"
	aria-live="polite"
>
	{#each toasts as toast (toast.id)}
		<div
			class="alert pointer-events-auto flex w-full max-w-md items-start gap-3 {alertClass(toast.kind)}"
			role="status"
		>
			<p class="flex-1">{toast.message}</p>
			<button
				type="button"
				class="-m-1 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full border-2 border-foreground/40 transition-colors duration-150 hover:bg-foreground hover:text-background"
				onclick={() => dismissToast(toast.id)}
				aria-label="Tutup notifikasi"
			>
				<X size={18} strokeWidth={2} aria-hidden="true" />
			</button>
		</div>
	{/each}
</div>
