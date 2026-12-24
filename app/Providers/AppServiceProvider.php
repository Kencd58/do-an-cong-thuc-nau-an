<?php

namespace App\Providers;

use Cloudinary\Api\Upload\UploadApi;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(UploadApi::class, function () {
            $url = config('services.cloudinary.url');
            if (! is_string($url) || ! preg_match('~^cloudinary://[^:\s]+:[^@\s]+@[\w-]+$~D', $url)) {
                throw new \RuntimeException('CLOUDINARY_URL is missing or invalid.');
            }

            return new UploadApi($url);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
