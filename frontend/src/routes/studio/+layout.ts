import { redirect } from '@sveltejs/kit';
import { auth } from '#lib/auth.svelte';
import type { LayoutLoad } from './$types';

export const load: LayoutLoad = ({ url }) => {
	if (!auth.token) {
		const target = encodeURIComponent(url.pathname + url.search);
		redirect(307, `/login?reason=login_required&redirect=${target}`);
	}
	if (auth.role !== 'creator') {
		redirect(307, '/login?reason=creator_only');
	}
	return {};
};
