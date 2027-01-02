<script lang="ts">
	import { ArrowLeft } from '@lucide/svelte';
	import MediaForm from '#lib/components/MediaForm.svelte';
</script>

<svelte:head>
	<title>Tambah Konten | Creator Studio</title>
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
		<h1 class="type-h1 mt-2 text-paper">Tambah Konten Baru</h1>
		<p class="mt-3 text-sm text-muted-foreground">
			Lengkapi data media. Field metadata menyesuaikan tipe yang Anda pilih.
		</p>
	</div>

	<div class="panel mt-8 p-6 sm:p-8">
		<MediaForm />
	</div>
</section>
