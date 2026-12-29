import { defineEnvVars } from '@sveltejs/kit/env';

export const variables = defineEnvVars({
	PUBLIC_API_BASE_URL: {
		public: true,
		static: true,
		schema: (value) => {
			const url = value?.trim();
			return url ? url.replace(/\/+$/, '') : 'http://127.0.0.1:8000/api';
		},
		description: 'Base URL API FlipPlay (contoh: http://127.0.0.1:8000/api).'
	}
});
