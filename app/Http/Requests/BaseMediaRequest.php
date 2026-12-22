<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Pesan error & nama atribut yang dipakai bersama oleh Store/UpdateMediaRequest.
 */
abstract class BaseMediaRequest extends FormRequest
{
    /**
     * Role "creator" sudah dijaga middleware di route Creator Studio.
     * Request turunan menambah pengecekan kepemilikan bila perlu.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul',
            'type' => 'jenis media',
            'genre' => 'genre',
            'release_year' => 'tahun rilis',
            'episodes' => 'jumlah episode',
            'chapters' => 'jumlah chapter',
            'poster' => 'poster',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul media wajib diisi.',
            'title.unique' => 'Judul media sudah terdaftar di FlipPlay.',
            'type.required' => 'Jenis media wajib diisi (anime atau manga).',
            'type.in' => 'Jenis media harus berupa anime atau manga.',
            'type.prohibited' => 'Jenis media tidak dapat diubah setelah dibuat.',
            'genre.required' => 'Genre wajib diisi.',
            'release_year.required' => 'Tahun rilis wajib diisi.',
            'release_year.integer' => 'Tahun rilis harus berupa angka bulat.',
            'release_year.between' => 'Tahun rilis harus antara :min dan :max.',
            'episodes.required_if' => 'Jumlah episode wajib diisi untuk anime.',
            'episodes.prohibited_if' => 'Manga tidak memiliki jumlah episode (gunakan chapters).',
            'episodes.integer' => 'Jumlah episode harus berupa angka bulat.',
            'episodes.min' => 'Jumlah episode minimal :min.',
            'chapters.required_if' => 'Jumlah chapter wajib diisi untuk manga.',
            'chapters.prohibited_if' => 'Anime tidak memiliki jumlah chapter (gunakan episodes).',
            'chapters.integer' => 'Jumlah chapter harus berupa angka bulat.',
            'chapters.min' => 'Jumlah chapter minimal :min.',

            // File poster
            'poster.required' => 'File poster wajib diunggah (field form-data bernama "poster").',
            'poster.uploaded' => 'Unggahan gagal. Kemungkinan ukuran file melebihi batas server (upload_max_filesize di php.ini).',
            'poster.file' => 'Poster harus berupa file.',
            'poster.image' => 'Poster harus berupa gambar.',
            'poster.mimes' => 'Poster harus berformat JPG, JPEG, PNG, atau WEBP.',
            'poster.mimetypes' => 'Isi file poster bukan gambar JPG, PNG, atau WEBP yang valid.',
            'poster.max' => 'Ukuran poster maksimal 2 MB.',
            'poster.dimensions' => 'Dimensi poster maksimal 4000 x 4000 piksel.',
        ];
    }

    /**
     * Aturan file poster: tipe diperiksa dari ekstensi DAN isi file (MIME hasil deteksi),
     * ukuran dibatasi 2 MB, SVG sengaja tidak diizinkan (bisa memuat script).
     */
    protected function posterRules(bool $required = false): array
    {
        return [
            'bail', // berhenti di aturan pertama yang gagal -> satu pesan error yang jelas
            $required ? 'required' : 'nullable',
            'file',
            'image',
            'mimes:jpg,jpeg,png,webp',
            'mimetypes:image/jpeg,image/png,image/webp',
            'max:2048', // KB
            'dimensions:max_width=4000,max_height=4000',
        ];
    }

    protected function maxYear(): int
    {
        return (int) date('Y') + 2;
    }
}
