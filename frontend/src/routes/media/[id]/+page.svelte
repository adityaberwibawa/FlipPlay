<script lang="ts">
	import { page } from '$app/state';
	import { ArrowLeft } from '@lucide/svelte';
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
	<a href="/" class="link-accent inline-flex items-center gap-3 text-sm">
		<span class="icon-circle">
			<ArrowLeft size={20} strokeWidth={2} aria-hidden="true" />
		</span>
		Kembali ke Beranda
	</a>

	{#if loading}
		<div class="loading-state" role="status">
			<Spinner />
			<p class="type-mono">Memuat detail media...</p>
		</div>
	{:else if errorMessage}
		<div class="alert alert-error mt-8 flex flex-wrap items-center justify-between gap-3" role="alert">
			<span>{errorMessage}</span>
			<button type="button" class="btn-secondary btn-sm" onclick={retryLoad} disabled={loading}>
				Muat ulang
			</button>
		</div>
		<a href="/" class="btn-secondary mt-4">Kembali ke Beranda</a>
	{:else if media}
		<article class="mt-8 grid gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] lg:items-start">
			<div class="panel overflow-hidden">
				<div class="media-cover">
					{#if media.cover_url}
						<img
							src={media.cover_url}
							alt={`Cover ${media.title}`}
							width="800"
							height="500"
							decoding="async"
						/>
					{:else}
						<div class="media-cover-empty">{media.type_label}</div>
					{/if}
				</div>
			</div>

			<div class="panel p-6 sm:p-8">
				<div class="flex flex-wrap items-center gap-2">
					<span class="tag">{media.type_label}</span>
					<span class={media.is_premium ? 'tag tag-premium' : 'tag tag-solid'}>
						{media.access_label}
					</span>
				</div>
				<h1 class="type-h1 mt-4">{media.title}</h1>
				<p class="ticket-row mt-3">
					<span><strong>{media.year}</strong></span>
					<span>{media.genre}</span>
				</p>
				<p class="prose mt-5 leading-relaxed text-foreground">{media.synopsis}</p>
				{#if media.creator}
					<p class="type-mono mt-5 text-muted-foreground">
						oleh <span class="text-paper">{media.creator.name}</span>
					</p>
				{/if}
				{#if metadataEntries.length > 0}
					<dl class="mt-8 grid gap-x-6 gap-y-4 border-t-2 border-border pt-6 sm:grid-cols-2">
						{#each metadataEntries as entry (entry.label)}
							<div>
								<dt class="type-label text-muted-foreground">{entry.label}</dt>
								<dd class="type-mono mt-1 text-paper">{entry.value}</dd>
							</div>
						{/each}
					</dl>
				{/if}
			</div>
		</article>
	{/if}
</section>
