<script lang="ts">
	import { goto } from '$app/navigation';
	import { page } from '$app/state';
	import { Clapperboard, Plus } from '@lucide/svelte';
	import { api, ApiError } from '#lib/api';
	import { auth } from '#lib/auth.svelte';
	import { addToast } from '#lib/toast.svelte';
	import type { Media, PaginationMeta } from '#lib/types';
	import ConfirmDialog from '#lib/components/ConfirmDialog.svelte';
	import Pagination from '#lib/components/Pagination.svelte';
	import Spinner from '#lib/components/Spinner.svelte';

	let media = $state<Media[]>([]);
	let meta = $state<PaginationMeta | null>(null);
	let loading = $state(true);
	let errorMessage = $state('');
	let deleteTarget = $state<Media | null>(null);
	let deleting = $state(false);
	let requestSeq = 0;

	$effect(() => {
		const searchString = page.url.search;
		void loadList(searchString);
	});

	async function loadList(searchString: string): Promise<void> {
		const seq = ++requestSeq;
		const params = new URLSearchParams(searchString);
		const pageNumber = Math.max(1, Number(params.get('page') ?? '1') || 1);
		const creatorId = auth.user?.id;
		if (!creatorId) {
			loading = false;
			errorMessage = 'Sesi creator tidak ditemukan. Silakan login kembali.';
			return;
		}
		loading = true;
		errorMessage = '';
		try {
			const result = await api.listMedia({
				creator_id: creatorId,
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
			errorMessage =
				error instanceof ApiError ? error.message : 'Gagal memuat konten Creator Studio.';
		} finally {
			if (seq === requestSeq) loading = false;
		}
	}

	function goPage(pageNumber: number): Promise<void> {
		const qs = pageNumber > 1 ? `?page=${pageNumber}` : '';
		return goto(`/studio${qs}`, { reset: false });
	}

	function askDelete(item: Media): void {
		deleteTarget = item;
	}

	function retryLoad(): void {
		void loadList(page.url.search);
	}

	async function confirmDelete(): Promise<void> {
		if (!deleteTarget || deleting) return;
		deleting = true;
		const target = deleteTarget;
		const params = new URLSearchParams(page.url.search);
		const currentPage = Math.max(1, Number(params.get('page') ?? '1') || 1);
		try {
			await api.deleteMedia(target.id);
			addToast(`Media "${target.title}" berhasil dihapus.`, 'success');
			deleteTarget = null;
			if (media.length <= 1 && currentPage > 1) {
				await goto(currentPage - 1 > 1 ? `/studio?page=${currentPage - 1}` : '/studio');
			} else {
				await loadList(page.url.search);
			}
		} catch (error) {
			deleteTarget = null;
			addToast(
				error instanceof ApiError ? error.message : 'Gagal menghapus media.',
				'error'
			);
		} finally {
			deleting = false;
		}
	}
</script>

<svelte:head>
	<title>Creator Studio | FlipPlay</title>
</svelte:head>

<section class="page-shell">
	<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
		<div>
			<p class="type-label text-primary">Creator Studio</p>
			<h1 class="type-h1 mt-2 text-paper">Kelola Konten Anda</h1>
			<p class="mt-3 max-w-2xl text-sm text-muted-foreground">
				Tambah, ubah, hapus, dan unggah cover untuk media milik
				<span class="font-semibold text-paper">{auth.user?.name}</span>.
			</p>
		</div>
		<a href="/studio/new" class="btn-primary shrink-0">
			<Plus size={18} strokeWidth={2} aria-hidden="true" />
			Tambah Konten
		</a>
	</div>

	{#if errorMessage}
		<div class="alert alert-error mt-8 flex flex-wrap items-center justify-between gap-3" role="alert">
			<span>{errorMessage}</span>
			<button type="button" class="btn-secondary btn-sm" onclick={retryLoad} disabled={loading}>
				Muat ulang
			</button>
		</div>
	{:else if loading}
		<div class="loading-state" role="status">
			<Spinner />
			<p class="type-mono">Memuat konten Creator Studio...</p>
		</div>
	{:else if media.length === 0}
		<div class="panel empty-state mt-8">
			<span class="icon-circle">
				<Clapperboard size={20} strokeWidth={2} aria-hidden="true" />
			</span>
			<h2 class="type-h2 text-paper">Belum ada konten</h2>
			<p class="max-w-md text-sm text-muted-foreground">
				Mulai dengan menambahkan konten pertama Anda ke katalog FlipPlay.
			</p>
			<a href="/studio/new" class="btn-primary mt-2">Tambah Konten Pertama</a>
		</div>
	{:else}
		<div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
			{#each media as item (item.id)}
				<article class="media-card">
					<div class="media-cover">
						{#if item.cover_url}
							<img
								src={item.cover_url}
								alt={`Cover ${item.title}`}
								width="800"
								height="500"
								loading="lazy"
								decoding="async"
							/>
						{:else}
							<div class="media-cover-empty text-sm">Belum ada cover</div>
						{/if}
						<div class="absolute left-3 top-3 flex flex-wrap gap-2">
							<span class="tag">{item.type_label}</span>
							<span class={item.is_premium ? 'tag tag-premium' : 'tag tag-solid'}>
								{item.access_label}
							</span>
						</div>
					</div>
					<div class="flex flex-1 flex-col gap-2 p-6">
						<div class="flex items-start justify-between gap-3">
							<h2 class="media-title">{item.title}</h2>
							<span class="media-meta shrink-0">{item.year}</span>
						</div>
						<p class="type-label text-muted-foreground">{item.genre}</p>
						<div class="mt-auto flex items-center gap-2 pt-3">
							<a href={`/studio/${item.id}/edit`} class="btn-secondary btn-sm flex-1">Ubah</a>
							<button
								type="button"
								class="btn-danger btn-sm flex-1"
								onclick={() => askDelete(item)}
								disabled={deleting}
							>
								Hapus
							</button>
						</div>
					</div>
				</article>
			{/each}
		</div>
		<Pagination {meta} {loading} onPage={goPage} />
	{/if}
</section>

<ConfirmDialog
	open={deleteTarget !== null}
	title="Hapus media?"
	message={deleteTarget
		? `Media "${deleteTarget.title}" akan dihapus permanen dari katalog FlipPlay.`
		: ''}
	confirmLabel="Hapus Media"
	busy={deleting}
	onConfirm={confirmDelete}
	onCancel={() => (deleteTarget = null)}
/>
