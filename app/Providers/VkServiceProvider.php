<?php

namespace App\Providers;

use App\Http\Controllers\VkCallbackController;
use App\Http\Middleware\VerifyVkSecret;
use App\Vk\VkApiClient;
use Illuminate\Support\ServiceProvider;

class VkServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton(VkApiClient::class, function () {
            $token = config('services.vk.token');
            $version = config('services.vk.version');

            return new VkApiClient($token, $version);
        });

        $this->app->bind(VkCallbackController::class, function () {
            $confirmation = config('services.vk.confirmation');

            return new VkCallbackController($confirmation);
        });

        $this->app->bind(VerifyVkSecret::class, function () {
            $secret = config('services.vk.secret');

            return new VerifyVkSecret($secret);
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
