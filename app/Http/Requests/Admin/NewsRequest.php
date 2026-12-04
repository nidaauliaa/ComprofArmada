<?php

namespace App\Http\Requests\Admin;

use App\Models\News;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NewsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // route sudah dilindungi middleware auth
    }

    public function rules(): array
    {
        return [
            'title'                    => ['required', 'array'],
            'title.id'                 => ['required', 'string', 'max:200'],
            'title.en'                 => ['nullable', 'string', 'max:200'],
            'title.zh'                 => ['nullable', 'string', 'max:200'],
            'category'                 => ['required', Rule::in(News::CATEGORIES)],
            'published_at'             => ['required', 'date'],
            'is_active'                => ['nullable', 'boolean'],
            // Thumbnail wajib saat membuat berita baru; saat mengubah boleh dikosongkan (memakai yang lama).
            // Batas 15 MB mengikuti fitur crop thumbnail dari tim (hasil crop yang diunggah hanya ratusan KB).
            'thumbnail'                => array_merge($this->route('news') ? ['nullable'] : ['required'], ['image', 'mimes:jpg,jpeg,png,webp', 'max:15360']),
            'remove_thumbnail'         => ['nullable', 'boolean'],

            'blocks'                   => ['nullable', 'array', 'max:60'],
            'blocks.*.type'            => ['required', Rule::in(['p', 'i'])],
            'blocks.*.text.*'          => ['nullable', 'string', 'max:20000'],
            'blocks.*.caption.*'       => ['nullable', 'string', 'max:255'],
            'blocks.*.existing_image'  => ['nullable', 'string', 'max:255'],
            'blocks.*.image'           => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title.id'       => 'Judul (ID)',
            'title.en'       => 'Judul (EN)',
            'title.zh'       => 'Judul (中文)',
            'category'       => 'Kategori',
            'published_at'   => 'Tanggal',
            'thumbnail'      => 'Thumbnail',
            'blocks.*.image' => 'Gambar artikel',
        ];
    }

    public function messages(): array
    {
        return [
            'required'   => ':attribute wajib diisi.',
            'thumbnail.required' => 'Thumbnail wajib diunggah untuk berita baru.',
            'image'      => ':attribute harus berupa gambar.',
            'mimes'      => ':attribute harus berformat JPG, PNG, atau WebP.',
            'uploaded'   => ':attribute gagal diunggah. Kemungkinan ukuran file terlalu besar, coba kecilkan fotonya.',
            'thumbnail.max'       => 'Thumbnail maksimal 15 MB.',
            'blocks.*.image.max'  => 'Gambar isi berita maksimal 8 MB.',
            'max.file'            => ':attribute terlalu besar.',
            'max.string' => ':attribute terlalu panjang.',
        ];
    }
}
