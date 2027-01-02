<script lang="ts">
	import { goto } from '$app/navigation';
	import { page } from '$app/state';
	import { History as HistoryIcon } from '@lucide/svelte';
	import { api, ApiError } from '#lib/api';
	import { auth } from '#lib/auth.svelte';
	import { addToast } from '#lib/toast.svelte';
	import type { Media, PaginationMeta } from '#lib/types';
	import ConfirmDialog from '#lib/components/ConfirmDialog.svelte';
	import Pagination from '#lib/components/Pagination.svelte';
	import Spinner from '#lib/components/Spinner.svelte';

	let history = $state<Media[]>([]);
	let meta = $state<PaginationMeta | null>(null);
	let loading = $state(true);
	let errorMessage = $state('');
	let deletingId = $state<number | null>(null);
	let clearDialogOpen = $state(false);
	let clearing = $state(false);
	let requestSeq = 0;

	const dateFormatter = new Intl.DateTimeFormat('id-ID', {
		dateStyle: 'medium',
		timeStyle: 'short'
	});

	$effect(() => {
		const searchString = page.url.search;
		void loadHistory(searchString);
	});

	async function loadHistory(searchString: string): Promise<void> {
		const seq = ++requestSeq;
		const userId = auth.user?.id;
		if (!userId) {
			loading = false;
			errorMessage = 'Sesi pengguna tidak ditemukan. Silakan login kembali.';
			return;
		}
		const params = new URLSearchParams(searchString);
		const pageNumber = Math.max(1, Number(params.get('page') ?? '1') || 1);
		loading = true;
		errorMessage = '';
		try {
			const result = await api.listHistory(userId, { per_page: 12, page: pageNumber });
			if (seq !== requestSeq) return;
			history = result.data;
			meta = result.meta;
		} catch (error) {
			if (seq !== requestSeq) return;
			history = [];
			meta = null;
			errorMessage =
				error instanceof ApiError ? error.message : 'Gagal memuat riwayat kunjungan.';
		} finally {
			if (seq === requestSeq) loading = false;
		}
	}

	function formatVisitedAt(value?: string): string {
		if (!value) return 'waktu tidak tersedia';
		const date = new Date(value);
		return Number.isNaN(date.getTime()) ? 'waktu tidak tersedia' : dateFormatter.format(date);
	}

	function goPage(pageNumber: number): Promise<void> {
		const qs = pageNumber > 1 ? `?page=${pageNumber}` : '';
		return goto(`/history${qs}`, { reset: false });
	}

	function retryLoad(): void {
		void loadHistory(page.url.search);
	}

	async function deleteEntry(item: Media): Promise<void> {
		if (deletingId !== null) return;
		const userId = auth.user?.id;
		if (!userId) return;
		deletingId = item.id;
		const params = new URLSearchParams(page.url.search);
		const currentPage = Math.max(1, Number(params.get('page') ?? '1') || 1);
		try {
			await api.deleteHistoryEntry(userId, item.id);
			addToast(`Media "${item.title}" dihapus dari riwayat kunjungan.`, 'success');
			if (history.length <= 1 && currentPage > 1) {
				await goto(currentPage - 1 > 1 ? `/history?page=${currentPage - 1}` : '/history');
			} else {
				await loadHistory(page.url.search);
			}
		} catch (error) {
			addToast(
				error instanceof ApiError ? error.message : 'Gagal menghapus riwayat kunjungan.',
				'error'
			);
		} finally {
			deletingId = null;
		}
	}

	async function confirmClear(): Promise<void> {
		if (clearing) return;
		const userId = auth.user?.id;
		if (!userId) return;
		clearing = true;
		try {
			await api.clearHistory(userId);
			clearDialogOpen = false;
			addToast('Seluruh riwayat kunjungan berhasil dihapus.', 'success');
			if (page.url.search) {
				await goto('/history');
			} else {
				await loadHistory('');
			}
		} catch (error) {
			clearDialogOpen = false;
			addToast(
				error instanceof ApiError ? error.message : 'Gagal menghapus riwayat kunjungan.',
				'error'
			);
		} finally {
			clearing = false;
		}
	}
</script>

<svelte:head>
	<title>Riwayat Media | FlipPlay</title>
</svelte:head>

<section class="page-shell">
	<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
		<div>
			<p class="type-label text-primary">Aktivitas</p>
			<h1 class="type-h1 mt-2 text-paper">Riwayat Media</h1>
			<p class="mt-3 max-w-2xl text-sm text-muted-foreground">
				Daftar media yang pernah Anda buka, diurutkan dari kunjungan terbaru.
			</p>
		</div>
		{#if history.length > 0}
			<button
				type="button"
				class="btn-secondary shrink-0"
				onclick={() => (clearDialogOpen = true)}
				disabled={loading || clearing}
			>
				Hapus Semua Riwayat
			</button>
		{/if}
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
			<p class="type-mono">Memuat riwayat kunjungan...</p>
		</div>
	{:else if history.length === 0}
		<div class="panel empty-state mt-8">
			<span class="icon-circle">
				<HistoryIcon size={20} strokeWidth={2} aria-hidden="true" />
			</span>
			<h2 class="type-h2 text-paper">Belum ada riwayat kunjungan</h2>
			<p class="max-w-md text-sm text-muted-foreground">
				Buka halaman detail sebuah media dan media tersebut akan muncul di sini.
			</p>
			<a href="/" class="btn-primary mt-2">Jelajahi Katalog</a>
		</div>
	{:else}
		<p class="type-mono mt-8 text-muted-foreground">
			{meta?.total ?? history.length} media dalam riwayat kunjungan Anda.
		</p>
		<ul class="mt-4 flex flex-col gap-4">
			{#each history as item (item.id)}
				<li class="panel flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
					<a href={`/media/${item.id}`} class="flex min-w-0 flex-1 items-center gap-4">
						<span
							class="block h-16 w-28 shrink-0 overflow-hidden rounded-ui-sm border-2 border-foreground bg-muted"
						>
							{#if item.cover_url}
								<img
									src={item.cover_url}
									alt={`Cover ${item.title}`}
									class="h-full w-full object-cover"
									width="160"
									height="90"
									loading="lazy"
									decoding="async"
								/>
							{:else}
								<span
									class="flex h-full w-full items-center justify-center text-xs text-muted-foreground"
								>
									{item.type_label}
								</span>
							{/if}
						</span>
						<span class="min-w-0">
							<span class="media-title block truncate">{item.title}</span>
							<span class="type-mono block text-xs text-muted-foreground">
								{item.type_label} / {item.year} / {item.genre}
							</span>
							<span class="type-mono block text-xs text-muted-foreground">
								Terakhir dikunjungi {formatVisitedAt(item.visited_at)}
							</span>
						</span>
					</a>
					<button
						type="button"
						class="btn-secondary btn-sm shrink-0"
						onclick={() => deleteEntry(item)}
						disabled={deletingId === item.id}
					>
						{deletingId === item.id ? 'Menghapus...' : 'Hapus'}
					</button>
				</li>
			{/each}
		</ul>
		<Pagination {meta} {loading} onPage={goPage} />
	{/if}
</section>

<ConfirmDialog
	open={clearDialogOpen}
	title="Hapus semua riwayat?"
	message="Seluruh riwayat kunjungan Anda akan dihapus permanen."
	confirmLabel="Hapus Semua"
	busy={clearing}
	onConfirm={confirmClear}
	onCancel={() => (clearDialogOpen = false)}
/>
