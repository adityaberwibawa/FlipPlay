<script lang="ts">
	import { tick, untrack } from 'svelte';
	import { goto } from '$app/navigation';
	import { api, ApiError } from '#lib/api';
	import { MEDIA_TYPE_OPTIONS, METADATA_FIELDS } from '#lib/media';
	import { addToast } from '#lib/toast.svelte';
	import type { Media, MediaPayload, MediaType } from '#lib/types';
	import ConfirmDialog from './ConfirmDialog.svelte';
	import Spinner from './Spinner.svelte';

	let { media = null }: { media?: Media | null } = $props();

	const initial = untrack(() => media);
	const isEdit = initial !== null;

	function initialMeta(source: Media | null): Record<string, string> {
		const result: Record<string, string> = {};
		if (!source) return result;
		for (const [key, value] of Object.entries(source.metadata ?? {})) {
			if (typeof value === 'string' || typeof value === 'number') result[key] = String(value);
		}
		return result;
	}

	let title = $state(initial?.title ?? '');
	let type = $state<MediaType>(initial?.type ?? 'anime');
	let genre = $state(initial?.genre ?? '');
	let year = $state(initial?.year != null ? String(initial.year) : '');
	let synopsis = $state(initial?.synopsis ?? '');
	let isPremium = $state(initial?.is_premium ?? false);
	let meta = $state<Record<string, string>>(initialMeta(initial));

	let currentCoverUrl = $state<string | null>(initial?.cover_url ?? null);
	let coverFile = $state<File | null>(null);
	let previewUrl = $state<string | null>(null);
	let coverInput = $state<HTMLInputElement | null>(null);

	let fieldErrors = $state<Record<string, string[]>>({});
	let generalError = $state('');
	let coverError = $state('');
	let submitting = $state(false);
	let uploadingCover = $state(false);
	let deletingCover = $state(false);
	let confirmDeleteCover = $state(false);

	const submitDisabled = $derived(submitting || uploadingCover || deletingCover);
	const submitLabel = $derived(
		submitting
			? uploadingCover
				? 'Mengunggah cover...'
				: 'Menyimpan...'
			: isEdit
				? 'Simpan Perubahan'
				: 'Simpan Konten'
	);
	const selectedTypeLabel = $derived(
		MEDIA_TYPE_OPTIONS.find((option) => option.value === type)?.label ?? type
	);

	$effect(() => {
		const file = coverFile;
		if (!file) {
			previewUrl = null;
			return;
		}
		const url = URL.createObjectURL(file);
		previewUrl = url;
		return () => URL.revokeObjectURL(url);
	});

	function errorFor(key: string): string {
		return fieldErrors[key]?.[0] ?? '';
	}

	function setMetaValue(key: string, value: string): void {
		meta[key] = value;
	}

	function handleTypeChange(event: Event): void {
		const nextType = (event.currentTarget as HTMLSelectElement).value as MediaType;
		type = nextType;
		meta = nextType === initial?.type ? initialMeta(initial ?? null) : {};
		fieldErrors = {};
		generalError = '';
	}

	function handleCoverChange(event: Event): void {
		const input = event.currentTarget as HTMLInputElement;
		const file = input.files?.[0] ?? null;
		coverFile = file;
		coverError = '';
		if (!file) return;
		const allowed = ['image/jpeg', 'image/png', 'image/webp'];
		if (!allowed.includes(file.type)) {
			coverError = 'Format cover harus jpg, jpeg, png, atau webp.';
		} else if (file.size > 2048 * 1024) {
			coverError = 'Ukuran cover maksimal 2 MB (2048 KB).';
		}
	}

	function buildPayload(): MediaPayload {
		const metadata: Record<string, string | number> = {};
		for (const field of METADATA_FIELDS[type]) {
			const raw = (meta[field.key] ?? '').trim();
			if (!raw) continue;
			metadata[field.key] = field.kind === 'number' ? Number(raw) : raw;
		}
		const yearValue = year.trim();
		return {
			title: title.trim(),
			type,
			genre: genre.trim(),
			year: yearValue === '' ? undefined : Number(yearValue),
			synopsis: synopsis.trim(),
			is_premium: isPremium,
			metadata
		};
	}

	async function handleSubmit(event: SubmitEvent): Promise<void> {
		event.preventDefault();
		if (submitDisabled) return;
		generalError = '';
		fieldErrors = {};
		if (coverFile && coverError) return;

		submitting = true;
		try {
			const payload = buildPayload();
			if (!isEdit) {
				let saved = await api.createMedia(payload);
				if (coverFile) {
					uploadingCover = true;
					try {
						saved = await api.uploadCover(saved.id, coverFile);
						currentCoverUrl = saved.cover_url;
					} catch (error) {
						const detail =
							error instanceof ApiError ? error.message : 'Terjadi kesalahan saat mengunggah cover.';
						addToast(`Media berhasil dibuat, tetapi cover gagal diunggah: ${detail}`, 'error');
						await goto(`/studio/${saved.id}/edit`);
						return;
					} finally {
						uploadingCover = false;
					}
				}
				addToast('Media berhasil ditambahkan ke katalog FlipPlay.', 'success');
				await goto('/studio');
				return;
			}

			if (!initial) return;
			await api.updateMedia(initial.id, payload);
			addToast('Perubahan media berhasil disimpan.', 'success');
			await goto('/studio');
		} catch (error) {
			if (error instanceof ApiError) {
				if (error.status === 422) {
					fieldErrors = error.errors ?? {};
					await tick();
					document.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus();
					if (!error.errors || Object.keys(error.errors).length === 0) {
						generalError = error.message;
					}
				} else {
					generalError = error.message;
				}
			} else {
				generalError = 'Terjadi kesalahan tak terduga. Silakan coba lagi.';
			}
		} finally {
			submitting = false;
		}
	}

	async function handleUploadCover(): Promise<void> {
		if (!initial || !coverFile || uploadingCover || coverError) return;
		uploadingCover = true;
		coverError = '';
		try {
			const updated = await api.uploadCover(initial.id, coverFile);
			currentCoverUrl = updated.cover_url;
			coverFile = null;
			if (coverInput) coverInput.value = '';
			addToast('Cover media berhasil diunggah.', 'success');
		} catch (error) {
			if (error instanceof ApiError) {
				coverError = error.errors?.cover?.[0] ?? error.message;
			} else {
				coverError = 'Gagal mengunggah cover. Silakan coba lagi.';
			}
		} finally {
			uploadingCover = false;
		}
	}

	async function handleDeleteCover(): Promise<void> {
		if (!initial || deletingCover) return;
		deletingCover = true;
		try {
			const updated = await api.deleteCover(initial.id);
			currentCoverUrl = updated.cover_url;
			confirmDeleteCover = false;
			addToast('Cover media berhasil dihapus.', 'success');
		} catch (error) {
			confirmDeleteCover = false;
			addToast(error instanceof ApiError ? error.message : 'Gagal menghapus cover.', 'error');
		} finally {
			deletingCover = false;
		}
	}
</script>

<form class="space-y-6" onsubmit={handleSubmit} novalidate>
	{#if generalError}
		<div class="alert alert-error" role="alert">{generalError}</div>
	{/if}

	<div class="grid gap-5 sm:grid-cols-2">
		<div class="sm:col-span-2">
			<label class="label" for="media-title">Judul</label>
			<input
				id="media-title"
				class="input"
				type="text"
				bind:value={title}
				placeholder="mis. Neo Ronin"
				maxlength="255"
				disabled={submitting}
				aria-invalid={errorFor('title') ? 'true' : undefined}
				aria-describedby={errorFor('title') ? 'media-title-error' : undefined}
			/>
			{#if errorFor('title')}
				<p id="media-title-error" class="field-error">{errorFor('title')}</p>
			{/if}
		</div>

		<div>
			<label class="label" for="media-type">Tipe</label>
			<select
				id="media-type"
				class="input"
				value={type}
				onchange={handleTypeChange}
				disabled={submitting}
				aria-invalid={errorFor('type') ? 'true' : undefined}
				aria-describedby={errorFor('type') ? 'media-type-error' : undefined}
			>
				{#each MEDIA_TYPE_OPTIONS as option (option.value)}
					<option value={option.value}>{option.label}</option>
				{/each}
			</select>
			{#if errorFor('type')}
				<p id="media-type-error" class="field-error">{errorFor('type')}</p>
			{/if}
		</div>

		<div>
			<label class="label" for="media-genre">Genre</label>
			<input
				id="media-genre"
				class="input"
				type="text"
				bind:value={genre}
				placeholder="mis. Action, Sci-Fi"
				maxlength="255"
				disabled={submitting}
				aria-invalid={errorFor('genre') ? 'true' : undefined}
				aria-describedby={errorFor('genre') ? 'media-genre-error' : undefined}
			/>
			{#if errorFor('genre')}
				<p id="media-genre-error" class="field-error">{errorFor('genre')}</p>
			{/if}
		</div>

		<div>
			<label class="label" for="media-year">Tahun Rilis</label>
			<input
				id="media-year"
				class="input"
				type="number"
				value={year}
				oninput={(event) => (year = event.currentTarget.value)}
				placeholder="mis. 2026"
				disabled={submitting}
				aria-invalid={errorFor('year') ? 'true' : undefined}
				aria-describedby={errorFor('year') ? 'media-year-error' : undefined}
			/>
			{#if errorFor('year')}
				<p id="media-year-error" class="field-error">{errorFor('year')}</p>
			{/if}
		</div>

		<div class="flex items-end">
			<label
				class="subpanel flex w-full cursor-pointer items-start gap-3 p-4"
				for="media-premium"
			>
				<input
					id="media-premium"
					type="checkbox"
					bind:checked={isPremium}
					disabled={submitting}
					class="checkbox mt-0.5 h-4 w-4"
				/>
				<span>
					<span class="block text-sm font-medium text-paper">Media premium</span>
					<span class="mt-0.5 block text-xs text-muted-foreground">
						Hanya dapat masuk koleksi pengguna paket Plus.
					</span>
				</span>
			</label>
		</div>

		<div class="sm:col-span-2">
			<label class="label" for="media-synopsis">Sinopsis</label>
			<textarea
				id="media-synopsis"
				class="input min-h-28"
				bind:value={synopsis}
				rows="4"
				placeholder="Ringkasan cerita minimal 10 karakter..."
				disabled={submitting}
				aria-invalid={errorFor('synopsis') ? 'true' : undefined}
				aria-describedby={errorFor('synopsis') ? 'media-synopsis-error' : undefined}
			></textarea>
			{#if errorFor('synopsis')}
				<p id="media-synopsis-error" class="field-error">{errorFor('synopsis')}</p>
			{/if}
		</div>
	</div>

	<fieldset class="subpanel p-4 sm:p-5">
		<legend class="type-label px-2 text-paper">Metadata {selectedTypeLabel}</legend>
		<div class="mt-2 grid gap-5 sm:grid-cols-2">
			{#each METADATA_FIELDS[type] as field (field.key)}
				<div>
					<label class="label" for={`meta-${field.key}`}>{field.label}</label>
					{#if field.kind === 'select'}
						<select
							id={`meta-${field.key}`}
							class="input"
							value={meta[field.key] ?? ''}
							onchange={(event) => setMetaValue(field.key, event.currentTarget.value)}
							disabled={submitting}
							aria-invalid={errorFor(`metadata.${field.key}`) ? 'true' : undefined}
							aria-describedby={errorFor(`metadata.${field.key}`)
								? `meta-${field.key}-error`
								: undefined}
						>
							<option value="">Pilih status</option>
							{#each field.options ?? [] as option (option.value)}
								<option value={option.value}>{option.label}</option>
							{/each}
						</select>
					{:else}
						<input
							id={`meta-${field.key}`}
							class="input"
							type={field.kind === 'number' ? 'number' : 'text'}
							value={meta[field.key] ?? ''}
							placeholder={field.placeholder ?? ''}
							oninput={(event) => setMetaValue(field.key, event.currentTarget.value)}
							disabled={submitting}
							aria-invalid={errorFor(`metadata.${field.key}`) ? 'true' : undefined}
							aria-describedby={errorFor(`metadata.${field.key}`)
								? `meta-${field.key}-error`
								: undefined}
						/>
					{/if}
					{#if errorFor(`metadata.${field.key}`)}
						<p id={`meta-${field.key}-error`} class="field-error">
							{errorFor(`metadata.${field.key}`)}
						</p>
					{/if}
				</div>
			{/each}
		</div>
		{#if errorFor('metadata')}
			<p class="field-error">{errorFor('metadata')}</p>
		{/if}
	</fieldset>

	<div class="subpanel p-4 sm:p-5">
		<p class="text-sm font-semibold text-paper">Cover</p>
		<p class="mt-1 text-xs text-muted-foreground">Format JPG, PNG, atau WEBP · maksimal 2 MB.</p>

		<div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-start">
			<div
				class="media-cover w-full overflow-hidden rounded-ui-md border-2 border-foreground sm:max-w-xs"
			>
				{#if previewUrl || currentCoverUrl}
					<img
						src={previewUrl ?? currentCoverUrl ?? ''}
						alt="Pratinjau cover"
						width="800"
						height="500"
						decoding="async"
					/>
				{:else}
					<div class="media-cover-empty text-xs">Belum ada cover</div>
				{/if}
			</div>

			<div class="flex-1 space-y-3">
				<label class="label" for="media-cover">Pilih file cover</label>
				<input
					id="media-cover"
					bind:this={coverInput}
					class="input-file"
					type="file"
					accept="image/jpeg,image/png,image/webp"
					onchange={handleCoverChange}
					disabled={submitting || uploadingCover}
				/>

				{#if previewUrl}
					<p class="text-xs text-muted-foreground">Pratinjau file baru (belum diunggah).</p>
				{/if}
				{#if currentCoverUrl}
					<p class="break-all text-xs text-muted-foreground">
						URL cover dari API:
						<a class="link-accent" href={currentCoverUrl} target="_blank" rel="noreferrer">
							{currentCoverUrl}
						</a>
					</p>
				{/if}
				{#if coverError}
					<p class="field-error">{coverError}</p>
				{/if}

				{#if isEdit && initial}
					<div class="flex flex-wrap gap-2">
						<button
							type="button"
							class="btn-secondary btn-sm"
							onclick={handleUploadCover}
							disabled={!coverFile || !!coverError || submitting || uploadingCover || deletingCover}
						>
							{#if uploadingCover}<Spinner />{/if}
							{uploadingCover ? 'Mengunggah...' : 'Unggah Cover'}
						</button>
						{#if currentCoverUrl}
							<button
								type="button"
								class="btn-secondary btn-sm"
								onclick={() => (confirmDeleteCover = true)}
								disabled={submitting || uploadingCover || deletingCover}
							>
								Hapus Cover
							</button>
						{/if}
					</div>
				{:else}
					<p class="text-xs text-muted-foreground">
						Cover akan diunggah lewat FormData setelah media berhasil dibuat.
					</p>
				{/if}
			</div>
		</div>
	</div>

	<div class="flex flex-wrap items-center gap-3 pt-2">
		<button type="submit" class="btn-primary" disabled={submitDisabled}>
			{#if submitting}<Spinner />{/if}
			{submitLabel}
		</button>
		<a href="/studio" class="btn-secondary">Batal</a>
	</div>
</form>

<ConfirmDialog
	open={confirmDeleteCover}
	title="Hapus cover media?"
	message="Cover akan dihapus permanen dari media ini."
	confirmLabel="Hapus Cover"
	busy={deletingCover}
	onConfirm={handleDeleteCover}
	onCancel={() => (confirmDeleteCover = false)}
/>
