<?php

namespace App\Http\Requests;

use App\Models\Media;
use Illuminate\Validation\Rule;

class UpdateMediaRequest extends StoreMediaRequest
{
    /**
     * Creator hanya boleh memperbarui konten miliknya sendiri.
     */
    public function authorize(): bool
    {
        $media = $this->route('media');

        return $media instanceof Media
            && ($this->user()?->can('manage', $media) ?? false);
    }

    /**
     * Semua field bersifat opsional (PATCH), tetapi tetap divalidasi
     * dengan aturan yang sama saat dikirim. Judul harus unik kecuali
     * untuk media yang sedang diubah.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $media = $this->route('media');

        $rules = parent::rules();

        $rules['title'] = [
            'sometimes',
            'required',
            'string',
            'max:255',
            Rule::unique('media', 'title')->ignore($media instanceof Media ? $media->getKey() : $media),
        ];

        foreach (['type', 'genre', 'year', 'synopsis'] as $field) {
            $rules[$field] = array_values(array_diff($rules[$field], ['required']));
            array_unshift($rules[$field], 'sometimes');
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'title.required' => 'Judul media tidak boleh dikosongkan.',
        ]);
    }
}
