<script lang="ts">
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
				class="-m-2 inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-[8px] opacity-70 transition hover:opacity-100"
				onclick={() => dismissToast(toast.id)}
				aria-label="Tutup notifikasi"
			>
				<span aria-hidden="true">✕</span>
			</button>
		</div>
	{/each}
</div>
