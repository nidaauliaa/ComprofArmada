<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    /** Kolom teks biasa: key => aturan validasi */
    private const PLAIN = [
        'site_name' => 'nullable|string|max:120',
        'address' => 'nullable|string|max:500',
        'phone' => 'nullable|string|max:120',
        'email_marketing' => 'nullable|email|max:150',
        'working_hours' => 'nullable|string|max:150',
        'youtube_video_id' => ['nullable', 'string', 'max:500'],
        'ig_posts' => 'nullable|string|max:20',
        'ig_followers' => 'nullable|string|max:20',
        'ig_following' => 'nullable|string|max:20',
        'social_instagram' => 'nullable|url|max:300',
        'social_facebook' => 'nullable|url|max:300',
        'social_youtube' => 'nullable|url|max:300',
        'social_tiktok' => 'nullable|url|max:300',
        'social_linkedin' => 'nullable|url|max:300',
        'meta_keywords' => 'nullable|string|max:300',
    ];

    public function index()
    {
        $values = Setting::allCached();
        $meta = json_decode($values['meta_description'] ?? '', true);

        return view('admin.settings.index', [
            'v' => $values,
            'metaDescription' => is_array($meta) ? $meta : ['id' => (string) ($values['meta_description'] ?? ''), 'en' => '', 'zh' => ''],
        ]);
    }

    private function extractYoutubeId(?string $url): ?string
    {
        if (blank($url)) {
            return null;
        }

        $host = strtolower(parse_url($url, PHP_URL_HOST) ?? '');
        $path = trim(parse_url($url, PHP_URL_PATH) ?? '/', '/');

        if (!in_array($host, [
            'youtu.be',
            'www.youtu.be',
            'youtube.com',
            'www.youtube.com',
            'm.youtube.com',
            'music.youtube.com',
        ], true)) {
            return null;
        }

        if (in_array($host, ['youtu.be', 'www.youtu.be'], true)) {
            $id = explode('/', $path)[0] ?? '';
        } else {
            parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $query);

            if (str_starts_with($path, 'watch')) {
                $id = $query['v'] ?? '';
            } elseif (preg_match('#^(embed|shorts|live)/([A-Za-z0-9_-]{11})$#', $path, $matches)) {
                $id = $matches[2];
            } else {
                $id = '';
            }
        }

        return preg_match('/^[A-Za-z0-9_-]{11}$/', $id) ? $id : null;
    }

    public function update(Request $request)
    {
        $rules = self::PLAIN + [
            'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp,svg|max:2048',
            'profile_video' => 'nullable|file|mimetypes:video/mp4,video/webm,video/quicktime|max:307200',
            'meta_description' => 'nullable|array',
            'meta_description.*' => 'nullable|string|max:300',
        ];
        foreach ([
            'social_instagram' => ['instagram.com', 'instagr.am'],
            'social_facebook'  => ['facebook.com', 'fb.com'],
            'social_youtube'   => ['youtube.com', 'youtu.be'],
            'social_tiktok'    => ['tiktok.com'],
            'social_linkedin'  => ['linkedin.com'],
        ] as $field => $hosts) {
            $rules[$field] = $this->socialRule($hosts);
        }

        $request->validate($rules, [
            'profile_video.mimetypes' => 'Format video harus MP4, WebM, atau MOV.',
            'profile_video.max'       => 'Ukuran video maksimal 300 MB.',
            'profile_video.uploaded'  => 'Video gagal diunggah. Kemungkinan melebihi batas upload PHP (upload_max_filesize / post_max_size).',
        ], [
            'social_instagram' => 'Link Instagram',
            'social_facebook'  => 'Link Facebook',
            'social_youtube'   => 'Link YouTube',
            'social_tiktok'    => 'Link TikTok',
            'social_linkedin'  => 'Link LinkedIn',
        ]);

        $youtubeUrl = trim((string) $request->input('youtube_video_id'));

        if ($youtubeUrl !== '') {
            $youtubeId = $this->extractYoutubeId($youtubeUrl);

            if (!$youtubeId) {
                return back()
                    ->withErrors([
                        'youtube_video_id' => 'Link YouTube tidak valid. Periksa kembali link video.',
                    ])
                    ->withInput();
            }

            $request->merge([
                'youtube_video_id' => $youtubeId,
            ]);
        }

        foreach (array_keys(self::PLAIN) as $key) {
            Setting::put($key, trim((string) $request->input($key, '')));
        }

        $meta = [];
        foreach (array_keys(config('site.locales')) as $code) {
            $meta[$code] = trim((string) data_get($request->input('meta_description', []), $code, ''));
        }
        Setting::put('meta_description', json_encode($meta, JSON_UNESCAPED_UNICODE));

        if ($request->hasFile('logo')) {
            $old = Setting::get('logo');
            if ($old) {
                Storage::disk('public')->delete($old);
            }
            Setting::put('logo', $request->file('logo')->store('branding', 'public'));
        } elseif ($request->boolean('remove_logo')) {
            $old = Setting::get('logo');
            if ($old) {
                Storage::disk('public')->delete($old);
            }
            Setting::put('logo', null);
        }
        if ($request->hasFile('profile_video')) {
            $old = Setting::get('profile_video');
            if ($old) {
                Storage::disk('public')->delete($old);
            }
            Setting::put('profile_video', $request->file('profile_video')->store('branding/video', 'public'));
        } elseif ($request->boolean('remove_profile_video')) {
            $old = Setting::get('profile_video');
            if ($old) {
                Storage::disk('public')->delete($old);
            }
            Setting::put('profile_video', null);
        }
        return back()->with('success', 'Pengaturan tersimpan.');
    }

    /** Aturan link sosial media: wajib http(s) dan domainnya harus milik platform yang dimaksud. */
    private function socialRule(array $hosts): array
    {
        return [
            'nullable',
            'url:http,https',
            'max:300',
            function (string $attribute, mixed $value, \Closure $fail) use ($hosts) {
                $host = strtolower((string) parse_url((string) $value, PHP_URL_HOST));
                $host = (string) preg_replace('/^(www|m|web|mobile)\./', '', $host);
                foreach ($hosts as $h) {
                    if ($host === $h || str_ends_with($host, '.'.$h)) {
                        return;
                    }
                }
                $fail(':attribute harus berupa alamat dari '.implode(' atau ', $hosts).' (contoh: https://'.$hosts[0].'/...).');
            },
        ];
    }
}
