export type Role = 'user' | 'creator';

export type MediaType = 'anime' | 'drama' | 'manga' | 'light_novel';

export type MetadataStatus = 'ongoing' | 'completed' | 'hiatus';

export interface User {
	id: number;
	name: string;
	email: string;
	plan: 'gratis' | 'plus';
	plan_label: string;
	role: Role;
	role_label: string;
	media_count?: number;
	created_at: string;
}

export interface MediaMetadata {
	episodes?: number;
	duration?: number;
	studio?: string;
	country?: string;
	air_schedule?: string;
	chapters?: number;
	mangaka?: string;
	volumes?: number;
	author?: string;
	status?: MetadataStatus;
	[key: string]: unknown;
}

export interface MediaCreator {
	id: number;
	name: string;
	role: Role;
	role_label: string;
}

export interface Media {
	id: number;
	title: string;
	type: MediaType;
	type_label: string;
	genre: string;
	year: number;
	synopsis: string;
	is_premium: boolean;
	access_label: string;
	metadata: MediaMetadata;
	cover_url: string | null;
	creator_id: number | null;
	creator?: MediaCreator | null;
	users_count?: number;
	added_at?: string;
	visited_at?: string;
	created_at: string;
	updated_at: string;
}

export interface PaginationMeta {
	current_page: number;
	from: number | null;
	last_page: number;
	per_page: number;
	to: number | null;
	total: number;
}

export interface Paginated<T> {
	data: T[];
	links?: {
		first: string | null;
		last: string | null;
		prev: string | null;
		next: string | null;
	};
	meta: PaginationMeta;
}

export interface AuthPayload {
	message: string;
	access_token: string;
	token_type: string;
	expires_in: number;
	expires_at?: string;
	user: User;
}

export interface MediaPayload {
	title: string;
	type: MediaType;
	genre: string;
	year?: number;
	synopsis: string;
	is_premium: boolean;
	metadata: Record<string, string | number>;
}

export interface MetadataFieldDef {
	key: string;
	label: string;
	kind: 'number' | 'text' | 'select';
	placeholder?: string;
	options?: { value: string; label: string }[];
}
