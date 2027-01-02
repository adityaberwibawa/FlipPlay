<script lang="ts">
	import { goto } from '$app/navigation';
	import { page } from '$app/state';
	import { tick } from 'svelte';
	import { api, ApiError } from '#lib/api';
	import { setSession } from '#lib/auth.svelte';
	import Spinner from '#lib/components/Spinner.svelte';

	let email = $state('');
	let password = $state('');
	let loading = $state(false);
	let generalError = $state('');
	let fieldErrors = $state<Record<string, string[]>>({});

	const reasonMessages: Record<string, string> = {
		login_required: 'Silakan login terlebih dahulu untuk mengakses Creator Studio.',
		creator_only: 'Creator Studio hanya dapat diakses oleh pengguna dengan role creator.',
		history_required: 'Silakan login terlebih dahulu untuk melihat riwayat kunjungan.',
		session_expired: 'Sesi Anda telah berakhir. Silakan login kembali.'
	};

	const notice = $derived.by(() => {
		const params = page.url.searchParams;
		if (params.get('registered') === '1') {
			return {
				kind: 'success' as const,
				message: 'Registrasi berhasil! Silakan login dengan akun baru Anda.'
			};
		}
		if (params.get('loggedOut') === '1') {
			return { kind: 'success' as const, message: 'Anda telah logout dari akun ini.' };
		}
		const reason = params.get('reason');
		if (reason && reasonMessages[reason]) {
			return { kind: 'error' as const, message: reasonMessages[reason] };
		}
		return null;
	});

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
			const result = await api.login(email.trim(), password);
			setSession(result.access_token, result.user);
			const redirectTo = page.url.searchParams.get('redirect');
			const safeRedirect =
				redirectTo && redirectTo.startsWith('/') && !redirectTo.startsWith('//') ? redirectTo : null;
			if (safeRedirect) {
				if (safeRedirect.startsWith('/studio') && result.user.role !== 'creator') {
					await goto('/');
					return;
				}
				await goto(safeRedirect);
				return;
			}
			await goto('/');
		} catch (error) {
			if (error instanceof ApiError) {
				if (error.status === 422 && error.errors) {
					fieldErrors = error.errors;
					await tick();
					document.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus();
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
	<title>Masuk | FlipPlay</title>
</svelte:head>

<section class="page-shell flex min-h-[calc(100vh-8.5rem)] items-center justify-center py-12">
	<div class="w-full max-w-md">
		<div class="text-center">
			<p class="type-label text-primary">Masuk</p>
			<h1 class="type-h1 mt-2 text-paper">Masuk ke <span class="chrome-text">FlipPlay</span></h1>
			<p class="mt-3 text-sm text-muted-foreground">
				Lanjutkan menjelajah katalog atau kelola konten di Creator Studio.
			</p>
		</div>

		<div class="panel mt-6 p-6 sm:p-8">
			{#if notice}
				<div
					class={notice.kind === 'success' ? 'alert alert-success' : 'alert alert-error'}
					role="alert"
				>
					{notice.message}
				</div>
			{/if}

			{#if generalError}
				<div class="alert alert-error mt-4" role="alert">{generalError}</div>
			{/if}

			<form class="mt-5 space-y-5" onsubmit={handleSubmit} novalidate>
				<div>
					<label class="label" for="login-email">Email</label>
					<input
						id="login-email"
						class="input"
						type="email"
						autocomplete="email"
						placeholder="nama@flipmail.id"
						bind:value={email}
						disabled={loading}
						aria-invalid={errorFor('email') ? 'true' : undefined}
						aria-describedby={errorFor('email') ? 'login-email-error' : undefined}
					/>
					{#if errorFor('email')}
						<p id="login-email-error" class="field-error">{errorFor('email')}</p>
					{/if}
				</div>

				<div>
					<label class="label" for="login-password">Password</label>
					<input
						id="login-password"
						class="input"
						type="password"
						autocomplete="current-password"
						placeholder="Masukkan password"
						bind:value={password}
						disabled={loading}
						aria-invalid={errorFor('password') ? 'true' : undefined}
						aria-describedby={errorFor('password') ? 'login-password-error' : undefined}
					/>
					{#if errorFor('password')}
						<p id="login-password-error" class="field-error">{errorFor('password')}</p>
					{/if}
				</div>

				<button type="submit" class="btn-primary w-full" disabled={loading}>
					{#if loading}<Spinner />{/if}
					{loading ? 'Masuk...' : 'Masuk'}
				</button>
			</form>

			<p class="mt-6 text-center text-sm text-muted-foreground">
				Belum punya akun?
				<a href="/register" class="link-accent">Daftar sekarang</a>
			</p>
		</div>

		<div class="ticket-sheet mt-4 space-y-2 text-xs text-muted-foreground">
			<p class="type-label text-paper">Akun demo</p>
			<p class="type-mono">
				Pengguna: <span class="text-paper">adit@flipmail.id / password</span>
			</p>
			<p class="type-mono">
				Creator: <span class="text-paper">bowo@flipmail.id / password</span>
			</p>
		</div>
	</div>
</section>
