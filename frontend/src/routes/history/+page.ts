import { redirect } from '@sveltejs/kit';
import { auth } from '#lib/auth.svelte';
import type { PageLoad } from './$types';

export const load: PageLoad = ({ url }) => {
	if (!auth.token) {
		const target = encodeURIComponent(url.pathname + url.search);
		redirect(307, `/login?reason=history_required&redirect=${target}`);
	}
	return {};
};
