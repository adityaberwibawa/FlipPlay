<script lang="ts">
	import { goto } from '$app/navigation';
	import { page } from '$app/state';
	import { Pause, Play, Search, SearchX } from '@lucide/svelte';
	import { api, ApiError } from '#lib/api';
	import { MEDIA_TYPE_OPTIONS } from '#lib/media';
	import type { Media, PaginationMeta } from '#lib/types';
	import MediaCard from '#lib/components/MediaCard.svelte';
	import Pagination from '#lib/components/Pagination.svelte';
	import Spinner from '#lib/components/Spinner.svelte';

	let media = $state<Media[]>([]);
	let meta = $state<PaginationMeta | null>(null);
	let loading = $state(true);
	let errorMessage = $state('');

	let search = $state('');
	let typeFilter = $state('');
	let activeSearch = $state('');
	let marqueePaused = $state(false);
	let marqueeWidth = $state(0);
	const marqueeDuration = $derived(marqueeWidth > 0 ? marqueeWidth / 80 : 30);

	const marqueeItems = ['Anime', 'Drama', 'Manga', 'Light Novel', 'FlipPlay'];

	let requestSeq = 0;

	function optionLabel(value: string): string {
		return MEDIA_TYPE_OPTIONS.find((option) => option.value === value)?.label ?? value;
	}

	function buildUrl(options: { searchValue: string; typeValue: string; pageValue: number }): string {
		const params = new URLSearchParams();
		const keyword = options.searchValue.trim();
		if (keyword) params.set('search', keyword);
		if (options.typeValue) params.set('type', options.typeValue);
		if (options.pageValue > 1) params.set('page', String(options.pageValue));
		const qs = params.toString();
		return qs ? `/?${qs}` : '/';
	}

	$effect(() => {
		const searchString = page.url.search;
		void loadFromSearch(searchString);
	});

	async function loadFromSearch(searchString: string): Promise<void> {
		const seq = ++requestSeq;
		const params = new URLSearchParams(searchString);
		activeSearch = (params.get('search') ?? '').trim();
		search = activeSearch;
		typeFilter = params.get('type') ?? '';
		const pageNumber = Math.max(1, Number(params.get('page') ?? '1') || 1);

		loading = true;
		errorMessage = '';
		try {
			const result = await api.listMedia({
				search: activeSearch || undefined,
				type: typeFilter || undefined,
				include: 'creator',
				per_page: 12,
				page: pageNumber
			});
			if (seq !== requestSeq) return;
			media = result.data;
			meta = result.meta;
		} catch (error) {
			if (seq !== requestSeq) return;
			media = [];
			meta = null;
			errorMessage = error instanceof ApiError ? error.message : 'Gagal memuat konten FlipPlay.';
		} finally {
			if (seq === requestSeq) loading = false;
		}
	}

	async function handleSearchSubmit(event: SubmitEvent): Promise<void> {
		event.preventDefault();
		if (loading) return;
		await goto(buildUrl({ searchValue: search, typeValue: typeFilter, pageValue: 1 }), {
			reset: false
		});
	}

	async function handleTypeChange(event: Event): Promise<void> {
		if (loading) return;
		const value = (event.currentTarget as HTMLSelectElement).value;
		typeFilter = value;
		await goto(buildUrl({ searchValue: search, typeValue: value, pageValue: 1 }), {
			reset: false
		});
	}

	async function goPage(pageNumber: number): Promise<void> {
		await goto(
			buildUrl({ searchValue: activeSearch, typeValue: typeFilter, pageValue: pageNumber }),
			{ reset: false }
		);
	}

	async function resetFilters(): Promise<void> {
		await goto('/');
	}

	function retryLoad(): void {
		void loadFromSearch(page.url.search);
	}
</script>

<svelte:head>
	<title>Beranda | FlipPlay</title>
</svelte:head>

<div class="marquee">
	<div
		class="marquee-track {marqueePaused ? 'paused' : ''}"
		style="animation-duration: {marqueeDuration}s"
		bind:clientWidth={marqueeWidth}
		aria-hidden="true"
	>
		{#each [0, 1] as copy (copy)}
			{#each marqueeItems as item, index (index)}
				<span class="flex items-center gap-8">
					<span>{item}</span>
					<span class="marquee-star">✦</span>
				</span>
			{/each}
		{/each}
	</div>
	<button
		type="button"
		class="marquee-toggle"
		onclick={() => (marqueePaused = !marqueePaused)}
		aria-pressed={marqueePaused}
		aria-label={marqueePaused ? 'Jalankan teks berjalan' : 'Jeda teks berjalan'}
	>
		<span class="marquee-toggle-inner">
			{#if marqueePaused}
				<Play size={16} strokeWidth={2} aria-hidden="true" />
			{:else}
				<Pause size={16} strokeWidth={2} aria-hidden="true" />
			{/if}
		</span>
	</button>
</div>

<section class="hero-band">
	<div class="page-shell pb-14 md:pb-16">
		<p class="type-label text-primary">Katalog media publik</p>
		<h1 class="hero-title mt-4">
			Cari <span class="hero-highlight">karya seru</span>
		</h1>
		<p class="hero-lead mt-6">
			Jelajahi katalog publik FlipPlay, dari anime hingga light novel. Creator mengelola konten
			mereka sendiri lewat Creator Studio.
		</p>

		<form
			class="mt-10 grid gap-4 sm:grid-cols-[minmax(0,1fr)_11rem_auto] sm:items-end"
			onsubmit={handleSearchSubmit}
		>
			<div>
				<label class="label" for="search">Cari konten</label>
				<div class="relative">
					<span class="icon-circle pointer-events-none absolute left-1.5 top-1/2 -translate-y-1/2">
						<Search size={20} strokeWidth={2} aria-hidden="true" />
					</span>
					<input
						id="search"
						type="search"
						class="input pl-14"
						placeholder="Cari judul anime, drama, manga, light novel..."
						bind:value={search}
						disabled={loading}
					/>
				</div>
			</div>

			<div>
				<label class="label" for="type-filter">Tipe</label>
				<select
					id="type-filter"
					class="input"
					value={typeFilter}
					onchange={handleTypeChange}
					disabled={loading}
				>
					<option value="">Semua Tipe</option>
					{#each MEDIA_TYPE_OPTIONS as option (option.value)}
						<option value={option.value}>{option.label}</option>
					{/each}
				</select>
			</div>

			<button type="submit" class="btn-primary" disabled={loading}>
				{#if loading}<Spinner />{/if}
				Cari
			</button>
		</form>
	</div>
</section>

<section class="page-shell pt-10 md:pt-12">
	{#if errorMessage}
		<div class="alert alert-error flex flex-wrap items-center justify-between gap-3" role="alert">
			<span>{errorMessage}</span>
			<button type="button" class="btn-secondary btn-sm" onclick={retryLoad} disabled={loading}>
				Muat ulang
			</button>
		</div>
	{:else if loading}
		<div class="loading-state" role="status">
			<Spinner />
			<p class="type-mono">Memuat konten FlipPlay...</p>
		</div>
	{:else if media.length === 0}
		<div class="panel empty-state">
			<span class="icon-circle">
				<SearchX size={20} strokeWidth={2} aria-hidden="true" />
			</span>
			<h2 class="type-h2 text-paper">Konten tidak ditemukan</h2>
			<p class="max-w-md text-sm text-muted-foreground">
				Coba kata kunci lain atau ubah filter tipe.
			</p>
			{#if activeSearch || typeFilter}
				<button type="button" class="btn-secondary mt-2" onclick={resetFilters}>
					Reset pencarian
				</button>
			{/if}
		</div>
	{:else}
		<div class="mb-6 flex flex-wrap items-center justify-between gap-2">
			<p class="type-mono text-muted-foreground">
				{meta?.total ?? media.length} konten ditemukan{activeSearch
					? ` untuk "${activeSearch}"`
					: ''}{typeFilter ? ` · tipe ${optionLabel(typeFilter)}` : ''}
			</p>
		</div>
		<div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
			{#each media as item (item.id)}
				<MediaCard media={item} />
			{/each}
		</div>
		<Pagination {meta} {loading} onPage={goPage} />
	{/if}
</section>
