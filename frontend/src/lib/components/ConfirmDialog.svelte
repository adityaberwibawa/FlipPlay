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
	let dialogPanel: HTMLDivElement | undefined = $state();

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

	function handleDialogKeydown(event: KeyboardEvent) {
		if (event.key !== 'Tab' || !dialogPanel) return;
		const focusables = Array.from(
			dialogPanel.querySelectorAll<HTMLElement>(
				'button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
			)
		);
		if (focusables.length === 0) return;
		const first = focusables[0];
		const last = focusables[focusables.length - 1];
		if (event.shiftKey && document.activeElement === first) {
			event.preventDefault();
			last.focus();
		} else if (!event.shiftKey && document.activeElement === last) {
			event.preventDefault();
			first.focus();
		}
	}
</script>

<svelte:window onkeydown={handleWindowKeydown} />

{#if open}
	<div
		class="dialog-overlay"
		role="dialog"
		tabindex="-1"
		aria-modal="true"
		aria-labelledby="confirm-dialog-title"
		aria-describedby="confirm-dialog-message"
		onkeydown={handleDialogKeydown}
	>
		<div class="dialog-panel" bind:this={dialogPanel}>
			<h2 id="confirm-dialog-title" class="type-h2 text-paper">{title}</h2>
			<p id="confirm-dialog-message" class="mt-3 text-sm leading-relaxed text-muted-foreground">
				{message}
			</p>
			<div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
				<button
					bind:this={cancelButton}
					type="button"
					class="btn-secondary w-full sm:w-auto"
					onclick={onCancel}
					disabled={busy}
				>
					{cancelLabel}
				</button>
				<button
					type="button"
					class="btn-danger w-full sm:w-auto"
					onclick={onConfirm}
					disabled={busy}
				>
					{busy ? 'Memproses...' : confirmLabel}
				</button>
			</div>
		</div>
	</div>
{/if}
