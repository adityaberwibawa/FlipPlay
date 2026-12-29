<script lang="ts">
	let {
		open,
		title,
		message,
		confirmLabel = 'Hapus',
		cancelLabel = 'Batal',
		busy = false,
		onConfirm,
		onCancel
	}: {
		open: boolean;
		title: string;
		message: string;
		confirmLabel?: string;
		cancelLabel?: string;
		busy?: boolean;
		onConfirm: () => void;
		onCancel: () => void;
	} = $props();

	let cancelButton: HTMLButtonElement | undefined = $state();

	$effect(() => {
		if (!open) return;
		const trigger = document.activeElement instanceof HTMLElement ? document.activeElement : null;
		cancelButton?.focus();
		return () => trigger?.focus();
	});

	function handleWindowKeydown(event: KeyboardEvent) {
		if (open && event.key === 'Escape' && !busy) {
			event.preventDefault();
			onCancel();
		}
	}
</script>

<svelte:window onkeydown={handleWindowKeydown} />

{#if open}
	<div
		class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4"
		role="dialog"
		aria-modal="true"
		aria-labelledby="confirm-dialog-title"
	>
		<div class="dialog-panel">
			<h2 id="confirm-dialog-title" class="text-lg font-bold text-paper">{title}</h2>
			<p class="mt-2 text-sm leading-relaxed text-muted">{message}</p>
			<div class="mt-6 flex justify-end gap-3">
				<button
					bind:this={cancelButton}
					type="button"
					class="btn-secondary"
					onclick={onCancel}
					disabled={busy}
				>
					{cancelLabel}
				</button>
				<button type="button" class="btn-danger" onclick={onConfirm} disabled={busy}>
					{busy ? 'Memproses...' : confirmLabel}
				</button>
			</div>
		</div>
	</div>
{/if}
