<?php

namespace App\Http\Requests;

use App\Models\Media;
use Illuminate\Foundation\Http\FormRequest;

class UploadMediaCoverRequest extends FormRequest
{
    /**
     * Hanya creator pemilik konten yang boleh mengunggah cover.
     */
    public function authorize(): bool
    {
        $media = $this->route('media');

        return $media instanceof Media
            && ($this->user()?->can('manage', $media) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'cover' => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:2048',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cover.required' => 'File cover wajib diunggah.',
            'cover.file' => 'Cover harus berupa file.',
            'cover.image' => 'Cover harus berupa gambar.',
            'cover.mimes' => 'Format cover harus jpg, jpeg, png, atau webp.',
            'cover.mimetypes' => 'Tipe MIME cover tidak didukung. Gunakan gambar JPG, PNG, atau WEBP.',
            'cover.max' => 'Ukuran cover maksimal 2 MB (2048 KB).',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'cover' => 'Cover',
        ];
    }
}
