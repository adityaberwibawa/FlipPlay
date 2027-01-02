<script lang="ts">
	import { page } from '$app/state';
	import { ArrowLeft, ShieldAlert } from '@lucide/svelte';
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
	<a href="/studio" class="link-accent inline-flex items-center gap-3 text-sm">
		<span class="icon-circle">
			<ArrowLeft size={20} strokeWidth={2} aria-hidden="true" />
		</span>
		Kembali ke Creator Studio
	</a>
	<div class="mt-6">
		<p class="type-label text-primary">Creator Studio</p>
		<h1 class="type-h1 mt-2 text-paper">Ubah Konten</h1>
		<p class="mt-3 text-sm text-muted-foreground">
			Perbarui data media, ganti cover, atau hapus cover yang sudah ada.
		</p>
	</div>

	{#if loading}
		<div class="loading-state" role="status">
			<Spinner />
			<p class="type-mono">Memuat data media...</p>
		</div>
	{:else if forbidden}
		<div class="panel empty-state mt-8">
			<span class="icon-circle">
				<ShieldAlert size={20} strokeWidth={2} aria-hidden="true" />
			</span>
			<h2 class="type-h2 text-paper">Akses ditolak</h2>
			<p class="max-w-md text-sm text-muted-foreground">
				Anda tidak berhak mengubah media ini karena media tersebut bukan milik Anda.
			</p>
			<a href="/studio" class="btn-secondary mt-2">Kembali ke Creator Studio</a>
		</div>
	{:else if errorMessage}
		<div class="alert alert-error mt-8 flex flex-wrap items-center justify-between gap-3" role="alert">
			<span>{errorMessage}</span>
			<button type="button" class="btn-secondary btn-sm" onclick={retryLoad} disabled={loading}>
				Muat ulang
			</button>
		</div>
		<a href="/studio" class="btn-secondary mt-4">Kembali ke Creator Studio</a>
	{:else if media}
		<div class="panel mt-8 p-6 sm:p-8">
			{#key media.id}
				<MediaForm {media} />
			{/key}
		</div>
	{/if}
</section>
