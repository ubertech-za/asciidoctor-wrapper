<?php

declare(strict_types=1);

namespace UbertechZa\AsciidoctorWrapper\Laravel;

use Illuminate\Support\ServiceProvider;
use UbertechZa\AsciidoctorWrapper\AsciidoctorWrapper;

/**
 * Laravel service provider for AsciidoctorWrapper package.
 */
class AsciidoctorWrapperServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../../config/asciidoctor.php',
            'asciidoctor'
        );

        $this->app->singleton('asciidoctor-wrapper', function () {
            return new AsciidoctorWrapper();
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../../config/asciidoctor.php' => config_path('asciidoctor.php'),
            ], 'asciidoctor-config');
        }
    }
}