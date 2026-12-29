<script lang="ts">
	import { goto } from '$app/navigation';
	import { page } from '$app/state';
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

<section class="hero-band">
	<div class="page-shell">
		<h1 class="max-w-3xl text-3xl font-bold text-paper sm:text-5xl">
			Temukan cerita favoritmu, dari
			<span class="text-accent">anime hingga light novel.</span>
		</h1>
		<p class="mt-4 max-w-2xl text-sm leading-relaxed text-muted sm:text-base">
			Jelajahi katalog publik FlipPlay. Creator mengelola konten mereka sendiri lewat Creator Studio.
		</p>

		<form
			class="mt-8 grid gap-4 sm:grid-cols-[minmax(0,1fr)_11rem_auto] sm:items-end"
			onsubmit={handleSearchSubmit}
		>
			<div>
				<label class="label" for="search">Cari konten</label>
				<div class="relative">
					<svg
						class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted"
						viewBox="0 0 24 24"
						fill="none"
						stroke="currentColor"
						stroke-width="2"
						aria-hidden="true"
					>
						<circle cx="11" cy="11" r="7" />
						<path d="m20 20-3.5-3.5" />
					</svg>
					<input
						id="search"
						type="search"
						class="input pl-10"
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

<section class="page-shell">
	{#if errorMessage}
		<div class="alert alert-error flex flex-wrap items-center justify-between gap-3" role="alert">
			<span>{errorMessage}</span>
			<button type="button" class="btn-secondary btn-sm" onclick={retryLoad} disabled={loading}>
				Muat ulang
			</button>
		</div>
	{:else if loading}
		<div class="flex flex-col items-center justify-center gap-3 py-20 text-muted" role="status">
			<Spinner />
			<p class="text-sm">Memuat konten FlipPlay...</p>
		</div>
	{:else if media.length === 0}
		<div class="panel flex flex-col items-center gap-3 px-6 py-16 text-center">
			<h2 class="text-lg font-bold text-paper">Konten tidak ditemukan</h2>
			<p class="max-w-md text-sm text-muted">Coba kata kunci lain atau ubah filter tipe.</p>
			{#if activeSearch || typeFilter}
				<button type="button" class="btn-secondary mt-2" onclick={resetFilters}>
					Reset pencarian
				</button>
			{/if}
		</div>
	{:else}
		<div class="mb-5 flex flex-wrap items-center justify-between gap-2">
			<p class="text-sm text-muted">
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
