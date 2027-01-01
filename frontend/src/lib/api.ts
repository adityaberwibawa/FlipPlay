import { PUBLIC_API_BASE_URL } from '$app/env/public';
import { clearStoredSession, getStoredToken } from './storage';
import type { AuthPayload, Media, MediaPayload, Paginated, User } from './types';

export const API_BASE_URL = PUBLIC_API_BASE_URL.replace(/\/+$/, '');

export class ApiError extends Error {
	status: number;
	errors: Record<string, string[]> | null;

	constructor(status: number, message: string, errors: Record<string, string[]> | null = null) {
		super(message);
		this.name = 'ApiError';
		this.status = status;
		this.errors = errors;
	}
}

interface RequestOptions {
	method?: string;
	body?: unknown;
	formData?: FormData;
	auth?: boolean;
	skipAuthRedirect?: boolean;
}

async function request<T>(path: string, options: RequestOptions = {}): Promise<T> {
	const headers: Record<string, string> = { Accept: 'application/json' };
	if (options.auth) {
		const token = getStoredToken();
		if (token) headers.Authorization = `Bearer ${token}`;
	}

	const init: RequestInit = { method: options.method ?? 'GET', headers };
	if (options.formData) {
		init.body = options.formData;
	} else if (options.body !== undefined) {
		headers['Content-Type'] = 'application/json';
		init.body = JSON.stringify(options.body);
	}

	let response: Response;
	try {
		response = await fetch(`${API_BASE_URL}${path}`, init);
	} catch {
		throw new ApiError(0, 'Tidak dapat terhubung ke server API FlipPlay. Pastikan backend berjalan.');
	}

	const text = await response.text();
	let payload: unknown = null;
	if (text) {
		try {
			payload = JSON.parse(text);
		} catch {
			payload = null;
		}
	}

	if (!response.ok) {
		const data = (payload ?? {}) as { message?: unknown; errors?: unknown };
		let message =
			typeof data.message === 'string' ? data.message : `Permintaan gagal (HTTP ${response.status}).`;
		if (response.status === 403 && message === 'This action is unauthorized.') {
			message = 'Akses ditolak. Anda tidak memiliki izin untuk melakukan aksi ini.';
		}
		const errors =
			data.errors && typeof data.errors === 'object'
				? (data.errors as Record<string, string[]>)
				: null;

		if (response.status === 401 && options.auth && !options.skipAuthRedirect) {
			clearStoredSession();
			window.location.assign('/login?reason=session_expired');
		}

		throw new ApiError(response.status, message, errors);
	}

	return payload as T;
}

export interface ListMediaParams {
	search?: string;
	type?: string;
	creator_id?: number;
	include?: string;
	per_page?: number;
	page?: number;
}

export const api = {
	async listMedia(params: ListMediaParams = {}): Promise<Paginated<Media>> {
		const query = new URLSearchParams();
		if (params.search) query.set('search', params.search);
		if (params.type) query.set('type', params.type);
		if (params.creator_id !== undefined) query.set('creator_id', String(params.creator_id));
		if (params.include) query.set('include', params.include);
		if (params.per_page !== undefined) query.set('per_page', String(params.per_page));
		if (params.page !== undefined) query.set('page', String(params.page));
		const qs = query.toString();
		return request<Paginated<Media>>(`/media${qs ? `?${qs}` : ''}`);
	},

	async getMedia(id: number | string): Promise<Media> {
		const response = await request<{ data: Media }>(`/media/${id}`);
		return response.data;
	},

	async createMedia(payload: MediaPayload): Promise<Media> {
		const response = await request<{ data: Media }>('/media', {
			method: 'POST',
			body: payload,
			auth: true
		});
		return response.data;
	},

	async updateMedia(id: number | string, payload: MediaPayload): Promise<Media> {
		const response = await request<{ data: Media }>(`/media/${id}`, {
			method: 'PUT',
			body: payload,
			auth: true
		});
		return response.data;
	},

	async deleteMedia(id: number | string): Promise<void> {
		await request<{ message: string }>(`/media/${id}`, { method: 'DELETE', auth: true });
	},

	async uploadCover(id: number | string, file: File): Promise<Media> {
		const formData = new FormData();
		formData.append('cover', file);
		const response = await request<{ data: Media }>(`/media/${id}/cover`, {
			method: 'POST',
			formData,
			auth: true
		});
		return response.data;
	},

	async deleteCover(id: number | string): Promise<Media> {
		const response = await request<{ data: Media }>(`/media/${id}/cover`, {
			method: 'DELETE',
			auth: true
		});
		return response.data;
	},

	login(email: string, password: string): Promise<AuthPayload> {
		return request<AuthPayload>('/auth/login', {
			method: 'POST',
			body: { email, password },
			skipAuthRedirect: true
		});
	},

	register(name: string, email: string, password: string): Promise<AuthPayload> {
		return request<AuthPayload>('/auth/register', {
			method: 'POST',
			body: { name, email, password },
			skipAuthRedirect: true
		});
	},

	async recordVisit(userId: number | string, mediaId: number): Promise<void> {
		await request<{ message: string }>(`/users/${userId}/history`, {
			method: 'POST',
			body: { media_id: mediaId },
			auth: true
		});
	},

	async listHistory(
		userId: number | string,
		params: { per_page?: number; page?: number } = {}
	): Promise<Paginated<Media>> {
		const query = new URLSearchParams();
		if (params.per_page !== undefined) query.set('per_page', String(params.per_page));
		if (params.page !== undefined) query.set('page', String(params.page));
		const qs = query.toString();
		return request<Paginated<Media>>(`/users/${userId}/history${qs ? `?${qs}` : ''}`, {
			auth: true
		});
	},

	async deleteHistoryEntry(userId: number | string, mediaId: number | string): Promise<void> {
		await request<{ message: string }>(`/users/${userId}/history/${mediaId}`, {
			method: 'DELETE',
			auth: true
		});
	},

	async clearHistory(userId: number | string): Promise<void> {
		await request<{ message: string }>(`/users/${userId}/history`, {
			method: 'DELETE',
			auth: true
		});
	},

	async me(): Promise<User> {
		const response = await request<{ data: User }>('/auth/me', { auth: true });
		return response.data;
	},

	async logout(): Promise<void> {
		await request<{ message: string }>('/auth/logout', {
			method: 'POST',
			auth: true,
			skipAuthRedirect: true
		});
	}
};
