<script lang="ts">
	import './layout.css';
	import { onMount } from 'svelte';
	import type { LayoutProps } from './$types';
	import Navbar from '#lib/components/Navbar.svelte';
	import ToastContainer from '#lib/components/ToastContainer.svelte';
	import { validateSession } from '#lib/auth.svelte';

	let { children }: LayoutProps = $props();

	onMount(() => {
		void validateSession();
	});
</script>

<div class="flex min-h-screen flex-col">
	<Navbar />
	<main class="flex-1">
		{@render children()}
	</main>
	<footer class="site-footer">FlipPlay · Katalog Media · API Laravel + Frontend SvelteKit</footer>
</div>
<ToastContainer />
