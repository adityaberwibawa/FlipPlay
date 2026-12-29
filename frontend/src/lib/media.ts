import type { MediaType, MetadataFieldDef } from './types';

export const MEDIA_TYPE_OPTIONS: { value: MediaType; label: string }[] = [
	{ value: 'anime', label: 'Anime' },
	{ value: 'drama', label: 'Drama' },
	{ value: 'manga', label: 'Manga' },
	{ value: 'light_novel', label: 'Light Novel' }
];

const STATUS_OPTIONS = [
	{ value: 'ongoing', label: 'Ongoing' },
	{ value: 'completed', label: 'Completed' },
	{ value: 'hiatus', label: 'Hiatus' }
];

export const METADATA_FIELDS: Record<MediaType, MetadataFieldDef[]> = {
	anime: [
		{ key: 'episodes', label: 'Jumlah Episode', kind: 'number', placeholder: 'mis. 24' },
		{ key: 'duration', label: 'Durasi per Episode (menit)', kind: 'number', placeholder: 'mis. 24' },
		{ key: 'studio', label: 'Studio', kind: 'text', placeholder: 'mis. Studio Kanawa' }
	],
	drama: [
		{ key: 'episodes', label: 'Jumlah Episode', kind: 'number', placeholder: 'mis. 16' },
		{ key: 'country', label: 'Negara', kind: 'text', placeholder: 'mis. Korea Selatan' },
		{ key: 'air_schedule', label: 'Jadwal Tayang', kind: 'text', placeholder: 'mis. Jumat, 20.00 WIB' }
	],
	manga: [
		{ key: 'chapters', label: 'Jumlah Chapter', kind: 'number', placeholder: 'mis. 128' },
		{ key: 'mangaka', label: 'Mangaka', kind: 'text', placeholder: 'mis. Raka Pradana' },
		{ key: 'status', label: 'Status', kind: 'select', options: STATUS_OPTIONS }
	],
	light_novel: [
		{ key: 'volumes', label: 'Jumlah Volume', kind: 'number', placeholder: 'mis. 6' },
		{ key: 'author', label: 'Penulis', kind: 'text', placeholder: 'mis. Nadia Ayu' },
		{ key: 'status', label: 'Status', kind: 'select', options: STATUS_OPTIONS }
	]
};
