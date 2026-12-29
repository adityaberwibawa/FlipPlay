<script lang="ts">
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
	<nav class="mt-8 flex items-center justify-between gap-4" aria-label="Navigasi halaman">
		<button
			type="button"
			class="btn-secondary"
			disabled={loading || meta.current_page <= 1}
			onclick={goPrev}
		>
			Sebelumnya
		</button>
		<p class="text-center text-sm text-muted">
			Halaman <span class="font-semibold text-paper">{meta.current_page}</span> dari {meta.last_page}
			· {meta.total} konten
		</p>
		<button
			type="button"
			class="btn-secondary"
			disabled={loading || meta.current_page >= meta.last_page}
			onclick={goNext}
		>
			Berikutnya
		</button>
	</nav>
{/if}
