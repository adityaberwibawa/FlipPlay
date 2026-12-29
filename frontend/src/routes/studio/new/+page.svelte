<script lang="ts">
	import MediaForm from '#lib/components/MediaForm.svelte';
</script>

<svelte:head>
	<title>Tambah Konten | Creator Studio</title>
</svelte:head>

<section class="page-shell max-w-4xl">
	<a href="/studio" class="link-accent text-sm">← Kembali ke Creator Studio</a>
	<div class="mt-4">
		<h1 class="text-3xl font-bold text-paper">Tambah Konten Baru</h1>
		<p class="mt-2 text-sm text-muted">
			Lengkapi data media. Field metadata menyesuaikan tipe yang Anda pilih.
		</p>
	</div>

	<div class="panel mt-6 p-5 sm:p-8">
		<MediaForm />
	</div>
</section>
