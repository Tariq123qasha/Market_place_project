<?php

namespace App\Providers;

use App\Services\Maps\MapsManager;
use Illuminate\Support\ServiceProvider;

class MapsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../../config/maps.php',
            'maps',
        );

        $this->app->singleton(MapsManager::class, function ($app) {
            return new MapsManager(
                config: $app['config']->get('maps', []),
            );
        });

        // Alias سريع للاستخدام في الكود
        $this->app->alias(MapsManager::class, 'maps');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../../config/maps.php' => config_path('maps.php'),
            ], 'maps-config');
        }
    }
}