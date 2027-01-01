<script lang="ts">
	import { page } from '$app/state';
	import { api, ApiError } from '#lib/api';
	import { auth } from '#lib/auth.svelte';
	import { METADATA_FIELDS } from '#lib/media';
	import type { Media } from '#lib/types';
	import Spinner from '#lib/components/Spinner.svelte';

	let media = $state<Media | null>(null);
	let loading = $state(true);
	let errorMessage = $state('');
	let requestSeq = 0;

	$effect(() => {
		const id = page.params.id;
		if (id) void loadMedia(id);
	});

	async function loadMedia(id: string): Promise<void> {
		const seq = ++requestSeq;
		loading = true;
		errorMessage = '';
		media = null;
		try {
			const result = await api.getMedia(id);
			if (seq !== requestSeq) return;
			media = result;
			recordVisit(result.id);
		} catch (error) {
			if (seq !== requestSeq) return;
			errorMessage = error instanceof ApiError ? error.message : 'Gagal memuat detail media.';
		} finally {
			if (seq === requestSeq) loading = false;
		}
	}

	function recordVisit(mediaId: number): void {
		const userId = auth.user?.id;
		if (!auth.token || !userId) return;
		void api.recordVisit(userId, mediaId).catch(() => {});
	}

	function retryLoad(): void {
		const id = page.params.id;
		if (id) void loadMedia(id);
	}

	const metadataEntries = $derived.by(() => {
		if (!media) return [];
		const fields = METADATA_FIELDS[media.type] ?? [];
		return Object.entries(media.metadata ?? {})
			.filter(([, value]) => typeof value === 'string' || typeof value === 'number')
			.map(([key, value]) => {
				const field = fields.find((item) => item.key === key);
				const label = field?.label ?? key;
				const display =
					field?.options?.find((option) => option.value === String(value))?.label ?? String(value);
				return { label, value: display };
			});
	});
</script>

<svelte:head>
	<title>{media ? `${media.title} | FlipPlay` : 'Detail Media | FlipPlay'}</title>
</svelte:head>

<section class="page-shell">
	<a href="/" class="link-accent text-sm">← Kembali ke Beranda</a>

	{#if loading}
		<div class="mt-8 flex flex-col items-center justify-center gap-3 py-20 text-muted" role="status">
			<Spinner />
			<p class="text-sm">Memuat detail media...</p>
		</div>
	{:else if errorMessage}
		<div class="alert alert-error mt-6 flex flex-wrap items-center justify-between gap-3" role="alert">
			<span>{errorMessage}</span>
			<button type="button" class="btn-secondary btn-sm" onclick={retryLoad} disabled={loading}>
				Muat ulang
			</button>
		</div>
		<a href="/" class="btn-secondary mt-4">Kembali ke Beranda</a>
	{:else if media}
		<article class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
			<div class="panel overflow-hidden">
				{#if media.cover_url}
					<img
						src={media.cover_url}
						alt={`Cover ${media.title}`}
						class="aspect-[16/10] w-full object-cover"
						width="800"
						height="500"
					/>
				{:else}
					<div class="media-cover">
						<div class="media-cover-empty">{media.type_label}</div>
					</div>
				{/if}
			</div>

			<div class="panel p-5 sm:p-8">
				<div class="flex flex-wrap items-center gap-2">
					<span class="tag">{media.type_label}</span>
					<span class="tag tag-solid">{media.access_label}</span>
				</div>
				<h1 class="mt-3 text-3xl font-bold text-paper sm:text-4xl">{media.title}</h1>
				<p class="mt-2 text-sm text-muted">{media.year} · {media.genre}</p>
				<p class="mt-4 text-sm leading-relaxed text-slate-300">{media.synopsis}</p>
				{#if media.creator}
					<p class="mt-4 text-xs text-muted">
						oleh <span class="text-paper">{media.creator.name}</span>
					</p>
				{/if}
				{#if metadataEntries.length > 0}
					<dl class="mt-6 grid gap-4 border-t border-white/10 pt-5 sm:grid-cols-2">
						{#each metadataEntries as entry (entry.label)}
							<div>
								<dt class="text-xs text-muted">{entry.label}</dt>
								<dd class="mt-1 text-sm text-paper">{entry.value}</dd>
							</div>
						{/each}
					</dl>
				{/if}
			</div>
		</article>
	{/if}
</section>
