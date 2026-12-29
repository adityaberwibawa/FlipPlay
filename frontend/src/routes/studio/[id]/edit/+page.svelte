<script lang="ts">
	import { page } from '$app/state';
	import { api, ApiError } from '#lib/api';
	import { auth } from '#lib/auth.svelte';
	import type { Media } from '#lib/types';
	import MediaForm from '#lib/components/MediaForm.svelte';
	import Spinner from '#lib/components/Spinner.svelte';

	let media = $state<Media | null>(null);
	let loading = $state(true);
	let errorMessage = $state('');
	let forbidden = $state(false);
	let requestSeq = 0;

	$effect(() => {
		const id = page.params.id;
		if (id) void loadMedia(id);
	});

	async function loadMedia(id: string): Promise<void> {
		const seq = ++requestSeq;
		loading = true;
		errorMessage = '';
		forbidden = false;
		media = null;
		try {
			const result = await api.getMedia(id);
			if (seq !== requestSeq) return;
			if (!auth.user || result.creator_id !== auth.user.id) {
				forbidden = true;
				return;
			}
			media = result;
		} catch (error) {
			if (seq !== requestSeq) return;
			errorMessage = error instanceof ApiError ? error.message : 'Gagal memuat data media.';
		} finally {
			if (seq === requestSeq) loading = false;
		}
	}

	function retryLoad(): void {
		const id = page.params.id;
		if (id) void loadMedia(id);
	}
</script>

<svelte:head>
	<title>Ubah Konten | Creator Studio</title>
</svelte:head>

<section class="page-shell max-w-4xl">
	<a href="/studio" class="link-accent text-sm">← Kembali ke Creator Studio</a>
	<div class="mt-4">
		<h1 class="text-3xl font-bold text-paper">Ubah Konten</h1>
		<p class="mt-2 text-sm text-muted">
			Perbarui data media, ganti cover, atau hapus cover yang sudah ada.
		</p>
	</div>

	{#if loading}
		<div class="flex flex-col items-center justify-center gap-3 py-20 text-muted" role="status">
			<Spinner />
			<p class="text-sm">Memuat data media...</p>
		</div>
	{:else if forbidden}
		<div class="panel mt-6 flex flex-col items-center gap-3 px-6 py-12 text-center">
			<h2 class="text-lg font-bold text-paper">Akses ditolak</h2>
			<p class="max-w-md text-sm text-muted">
				Anda tidak berhak mengubah media ini karena media tersebut bukan milik Anda.
			</p>
			<a href="/studio" class="btn-secondary mt-2">Kembali ke Creator Studio</a>
		</div>
	{:else if errorMessage}
		<div class="alert alert-error mt-6 flex flex-wrap items-center justify-between gap-3" role="alert">
			<span>{errorMessage}</span>
			<button type="button" class="btn-secondary btn-sm" onclick={retryLoad} disabled={loading}>
				Muat ulang
			</button>
		</div>
		<a href="/studio" class="btn-secondary mt-4">Kembali ke Creator Studio</a>
	{:else if media}
		<div class="panel mt-6 p-5 sm:p-8">
			{#key media.id}
				<MediaForm {media} />
			{/key}
		</div>
	{/if}
</section>
