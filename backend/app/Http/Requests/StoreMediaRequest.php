<?php

namespace App\Http\Requests;

use App\Models\Media;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255', Rule::unique('media', 'title')],
            'type' => ['required', 'string', Rule::in(Media::TYPES)],
            'genre' => ['required', 'string', 'max:255'],
            'year' => ['required', 'integer', 'between:1900,2100'],
            'synopsis' => ['required', 'string', 'min:10', 'max:2000'],
            'is_premium' => ['sometimes', 'boolean'],
            'metadata' => ['sometimes', 'nullable', 'array'],

            // Metadata khusus anime.
            'metadata.episodes' => ['required_if:type,anime,drama', 'integer', 'min:1', 'max:5000'],
            'metadata.duration' => ['required_if:type,anime', 'integer', 'min:1', 'max:600'],
            'metadata.studio' => ['required_if:type,anime', 'string', 'max:255'],

            // Metadata khusus drama.
            'metadata.country' => ['required_if:type,drama', 'string', 'max:255'],
            'metadata.air_schedule' => ['required_if:type,drama', 'string', 'max:255'],

            // Metadata khusus manga.
            'metadata.chapters' => ['required_if:type,manga', 'integer', 'min:1', 'max:10000'],
            'metadata.mangaka' => ['required_if:type,manga', 'string', 'max:255'],

            // Metadata khusus light novel.
            'metadata.volumes' => ['required_if:type,light_novel', 'integer', 'min:1', 'max:1000'],
            'metadata.author' => ['required_if:type,light_novel', 'string', 'max:255'],

            // Status terbit untuk manga dan light novel.
            'metadata.status' => [
                'required_if:type,manga,light_novel',
                'string',
                Rule::in(['ongoing', 'completed', 'hiatus']),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul media wajib diisi.',
            'title.unique' => 'Judul media tersebut sudah terdaftar di katalog FlipPlay.',
            'type.required' => 'Jenis media wajib dipilih.',
            'type.in' => 'Jenis media harus salah satu dari: anime, drama, manga, light_novel.',
            'year.between' => 'Tahun rilis harus berada di antara 1900 dan 2100.',
            'synopsis.min' => 'Sinopsis minimal berisi 10 karakter.',
            'metadata.required_if' => 'Metadata untuk jenis media yang dipilih belum lengkap.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'Judul',
            'type' => 'Jenis media',
            'genre' => 'Genre',
            'year' => 'Tahun rilis',
            'synopsis' => 'Sinopsis',
            'is_premium' => 'Status premium',
            'metadata' => 'Metadata',
            'metadata.episodes' => 'Jumlah episode',
            'metadata.duration' => 'Durasi',
            'metadata.studio' => 'Studio',
            'metadata.country' => 'Negara asal',
            'metadata.air_schedule' => 'Jadwal tayang',
            'metadata.chapters' => 'Jumlah chapter',
            'metadata.mangaka' => 'Mangaka',
            'metadata.volumes' => 'Jumlah volume',
            'metadata.author' => 'Penulis',
            'metadata.status' => 'Status terbit',
        ];
    }
}
