<script lang="ts">
	import { ChevronLeft, ChevronRight } from '@lucide/svelte';
	import type { PaginationMeta } from '#lib/types';

	let {
		meta,
		loading = false,
		onPage
	}: {
		meta: PaginationMeta | null;
		loading?: boolean;
		onPage: (page: number) => void;
	} = $props();

	function goPrev() {
		if (meta && meta.current_page > 1) onPage(meta.current_page - 1);
	}

	function goNext() {
		if (meta && meta.current_page < meta.last_page) onPage(meta.current_page + 1);
	}
</script>

{#if meta && meta.last_page > 1}
	<nav
		class="mt-10 flex flex-col items-stretch gap-4 sm:flex-row sm:items-center sm:justify-between"
		aria-label="Navigasi halaman"
	>
		<button
			type="button"
			class="btn-secondary order-2 sm:order-1"
			disabled={loading || meta.current_page <= 1}
			onclick={goPrev}
		>
			<ChevronLeft size={18} strokeWidth={2} aria-hidden="true" />
			Sebelumnya
		</button>
		<p class="type-mono order-1 text-center text-muted-foreground sm:order-2">
			Halaman <span class="font-bold text-paper">{meta.current_page}</span> dari {meta.last_page} / {meta.total}
			konten
		</p>
		<button
			type="button"
			class="btn-secondary order-3"
			disabled={loading || meta.current_page >= meta.last_page}
			onclick={goNext}
		>
			Berikutnya
			<ChevronRight size={18} strokeWidth={2} aria-hidden="true" />
		</button>
	</nav>
{/if}
