<script lang="ts">
	import { goto } from '$app/navigation';
	import { page } from '$app/state';
	import { api } from '#lib/api';
	import { auth, clearSession } from '#lib/auth.svelte';

	let mobileOpen = $state(false);
	let loggingOut = $state(false);
	let toggleButton: HTMLButtonElement | undefined = $state();

	async function handleLogout() {
		if (loggingOut) return;
		loggingOut = true;
		try {
			await api.logout();
		} catch {
			// Token bisa saja sudah tidak valid; sesi lokal tetap dihapus.
		}
		clearSession();
		loggingOut = false;
		mobileOpen = false;
		await goto('/login?loggedOut=1');
	}

	function isActive(path: string, exact = true): boolean {
		return exact ? page.url.pathname === path : page.url.pathname.startsWith(path);
	}

	function linkClass(path: string, exact = true): string {
		return isActive(path, exact) ? 'nav-link active' : 'nav-link';
	}

	function handleWindowKeydown(event: KeyboardEvent) {
		if (event.key === 'Escape' && mobileOpen) {
			mobileOpen = false;
			toggleButton?.focus();
		}
	}
</script>

<svelte:window onkeydown={handleWindowKeydown} />

<header class="site-header">
	<div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
		<a href="/" class="brand-link" onclick={() => (mobileOpen = false)}>FlipPlay</a>

		<nav class="hidden items-center gap-1 md:flex" aria-label="Navigasi utama">
			<a href="/" class={linkClass('/')} aria-current={isActive('/') ? 'page' : undefined}>Beranda</a>
			{#if auth.token}
				<a
					href="/history"
					class={linkClass('/history')}
					aria-current={isActive('/history') ? 'page' : undefined}
				>
					Riwayat
				</a>
			{/if}
			{#if auth.token && auth.role === 'creator'}
				<a
					href="/studio"
					class={linkClass('/studio', false)}
					aria-current={isActive('/studio', false) ? 'page' : undefined}
				>
					Creator Studio
				</a>
			{/if}
		</nav>

		<div class="hidden items-center gap-3 md:flex">
			{#if auth.token && auth.user}
				<div class="text-right leading-tight">
					<p class="text-sm font-medium text-paper">{auth.user.name}</p>
					<p class="text-xs text-muted">{auth.user.role_label}</p>
				</div>
				<button
					type="button"
					class="btn-secondary btn-sm"
					onclick={handleLogout}
					disabled={loggingOut}
				>
					{loggingOut ? 'Keluar...' : 'Keluar'}
				</button>
			{:else}
				<a href="/login" class="btn-secondary btn-sm">Masuk</a>
				<a href="/register" class="btn-primary btn-sm">Daftar</a>
			{/if}
		</div>

		<button
			bind:this={toggleButton}
			type="button"
			class="icon-button md:hidden"
			onclick={() => (mobileOpen = !mobileOpen)}
			aria-label={mobileOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi'}
			aria-expanded={mobileOpen}
		>
			{#if mobileOpen}
				<svg
					viewBox="0 0 24 24"
					class="h-5 w-5"
					fill="none"
					stroke="currentColor"
					stroke-width="2"
					aria-hidden="true"
				>
					<path d="M6 6l12 12M18 6L6 18" />
				</svg>
			{:else}
				<svg
					viewBox="0 0 24 24"
					class="h-5 w-5"
					fill="none"
					stroke="currentColor"
					stroke-width="2"
					aria-hidden="true"
				>
					<path d="M4 7h16M4 12h16M4 17h16" />
				</svg>
			{/if}
		</button>
	</div>

	{#if mobileOpen}
		<div class="border-t border-white/10 px-4 pb-4 pt-3 md:hidden">
			<div class="flex flex-col gap-1">
				<a
					href="/"
					class="{linkClass('/')} w-full"
					aria-current={isActive('/') ? 'page' : undefined}
					onclick={() => (mobileOpen = false)}
				>
					Beranda
				</a>
				{#if auth.token}
					<a
						href="/history"
						class="{linkClass('/history')} w-full"
						aria-current={isActive('/history') ? 'page' : undefined}
						onclick={() => (mobileOpen = false)}
					>
						Riwayat
					</a>
				{/if}
				{#if auth.token && auth.role === 'creator'}
					<a
						href="/studio"
						class="{linkClass('/studio', false)} w-full"
						aria-current={isActive('/studio', false) ? 'page' : undefined}
						onclick={() => (mobileOpen = false)}
					>
						Creator Studio
					</a>
				{/if}
			</div>
			<div class="mt-3 border-t border-white/10 pt-3">
				{#if auth.token && auth.user}
					<p class="px-1 text-sm font-medium text-paper">{auth.user.name}</p>
					<p class="px-1 text-xs text-muted">{auth.user.role_label}</p>
					<button
						type="button"
						class="btn-secondary mt-3 w-full"
						onclick={handleLogout}
						disabled={loggingOut}
					>
						{loggingOut ? 'Keluar...' : 'Keluar'}
					</button>
				{:else}
					<div class="grid grid-cols-2 gap-2">
						<a href="/login" class="btn-secondary w-full" onclick={() => (mobileOpen = false)}>
							Masuk
						</a>
						<a href="/register" class="btn-primary w-full" onclick={() => (mobileOpen = false)}>
							Daftar
						</a>
					</div>
				{/if}
			</div>
		</div>
	{/if}
</header>
