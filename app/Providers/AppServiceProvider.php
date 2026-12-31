<?php

namespace App\Providers;

use App\Contracts\FormasiProviderInterface;
use App\Contracts\GoogleOAuthServiceInterface;
use App\Services\Auth\GoogleOAuthService;
use App\Services\Formasi\LocalFormasiProvider;
use App\Services\Formasi\SscasnFormasiProvider;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FormasiProviderInterface::class, function ($app): FormasiProviderInterface {
            $mode = (string) config('jebolin.formasi_provider', 'hybrid');

            return in_array($mode, ['sscasn', 'hybrid'], true)
                ? $app->make(SscasnFormasiProvider::class)
                : $app->make(LocalFormasiProvider::class);
        });

        $this->app->bind(GoogleOAuthServiceInterface::class, GoogleOAuthService::class);
    }

    public function boot(): void
    {
        //
    }
}
