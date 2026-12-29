<script lang="ts">
	import { goto } from '$app/navigation';
	import { api, ApiError } from '#lib/api';
	import Spinner from '#lib/components/Spinner.svelte';

	let name = $state('');
	let email = $state('');
	let password = $state('');
	let loading = $state(false);
	let generalError = $state('');
	let fieldErrors = $state<Record<string, string[]>>({});

	function errorFor(key: string): string {
		return fieldErrors[key]?.[0] ?? '';
	}

	async function handleSubmit(event: SubmitEvent): Promise<void> {
		event.preventDefault();
		if (loading) return;
		loading = true;
		generalError = '';
		fieldErrors = {};
		try {
			await api.register(name.trim(), email.trim(), password);
			await goto('/login?registered=1');
		} catch (error) {
			if (error instanceof ApiError) {
				if (error.status === 422 && error.errors) {
					fieldErrors = error.errors;
				} else {
					generalError = error.message;
				}
			} else {
				generalError = 'Terjadi kesalahan tak terduga. Silakan coba lagi.';
			}
		} finally {
			loading = false;
		}
	}
</script>

<svelte:head>
	<title>Daftar | FlipPlay</title>
</svelte:head>

<section class="page-shell flex min-h-[calc(100vh-9rem)] items-center justify-center">
	<div class="w-full max-w-md">
		<div class="text-center">
			<h1 class="text-3xl font-bold text-paper">Buat Akun Baru</h1>
			<p class="mt-2 text-sm text-muted">Akun baru terdaftar sebagai pengguna (role user).</p>
		</div>

		<div class="panel mt-6 p-6 sm:p-8">
			{#if generalError}
				<div class="alert alert-error" role="alert">{generalError}</div>
			{/if}

			<form class="mt-5 space-y-5" onsubmit={handleSubmit} novalidate>
				<div>
					<label class="label" for="register-name">Nama</label>
					<input
						id="register-name"
						class="input"
						type="text"
						autocomplete="name"
						placeholder="Nama lengkap"
						bind:value={name}
						disabled={loading}
					/>
					{#if errorFor('name')}
						<p class="field-error">{errorFor('name')}</p>
					{/if}
				</div>

				<div>
					<label class="label" for="register-email">Email</label>
					<input
						id="register-email"
						class="input"
						type="email"
						autocomplete="email"
						placeholder="nama@flipmail.id"
						bind:value={email}
						disabled={loading}
					/>
					{#if errorFor('email')}
						<p class="field-error">{errorFor('email')}</p>
					{/if}
				</div>

				<div>
					<label class="label" for="register-password">Password</label>
					<input
						id="register-password"
						class="input"
						type="password"
						autocomplete="new-password"
						placeholder="Minimal 8 karakter"
						bind:value={password}
						disabled={loading}
					/>
					{#if errorFor('password')}
						<p class="field-error">{errorFor('password')}</p>
					{/if}
				</div>

				<button type="submit" class="btn-primary w-full" disabled={loading}>
					{#if loading}<Spinner />{/if}
					{loading ? 'Mendaftar...' : 'Daftar'}
				</button>
			</form>

			<p class="mt-6 text-center text-sm text-muted">
				Sudah punya akun?
				<a href="/login" class="link-accent">Masuk di sini</a>
			</p>
		</div>
	</div>
</section>
