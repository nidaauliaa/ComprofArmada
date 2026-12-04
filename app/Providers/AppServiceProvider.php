<?php

namespace App\Providers;

use App\Models\AboutPage;
use App\Models\Banner;
use App\Models\Category;
use App\Models\ModelGallery;
use App\Models\News;
use App\Models\Plant;
use App\Models\ProductModel;
use App\Models\SalesContact;
use App\Models\Setting;
use App\Models\SocialPost;
use App\Services\ContentApi;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Hosting gratis / di belakang proxy: pastikan URL aset memakai https bila APP_URL diawali https://
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Kata sandi baru (ganti sandi / reset): minimal 10 karakter, huruf besar+kecil, angka, dan simbol
        Password::defaults(fn () => Password::min(10)->mixedCase()->numbers()->symbols());

        // API Management: cache JSON dibersihkan otomatis setiap konten diubah/dihapus di admin
        foreach ([Banner::class, News::class, Category::class, ProductModel::class, ModelGallery::class, Plant::class, SocialPost::class, SalesContact::class, Setting::class, AboutPage::class] as $model) {
            $model::saved(fn () => ContentApi::flush());
            $model::deleted(fn () => ContentApi::flush());
        }

        // Pengaturan Situs (logo, alamat, telepon, sosmed, SEO) tersedia sebagai $site di halaman publik
        View::composer(['welcome', 'search', 'contact', 'product-category', 'product-detail', 'news.*', 'partials.*'], function ($view) {
            $view->with('site', Setting::allCached());
        });
    }
}
