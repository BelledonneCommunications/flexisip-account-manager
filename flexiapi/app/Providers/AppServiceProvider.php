<?php

namespace App\Providers;

use App\Space;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
use SocialiteProviders\Manager\SocialiteWasCalled;
use SocialiteProviders\OpenIDConnect\Provider;

class AppServiceProvider extends ServiceProvider
{
    public function register()
    {
        //
    }

    public function boot()
    {
        Validator::extend('iso_date', 'validateIsoDate');
        Event::listen(function (SocialiteWasCalled $event) {
            $event->extendSocialite('openidconnect', Provider::class);
        });

        // Protect all the {space} parameters in the routes if the user is admin and its not his own Space
        Route::bind('space', function (string $domain) {
            if (request()->user()?->admin && !request()->user()?->superAdmin
            && $domain != request()->user()?->space->domain) {
                abort(404);
            }

            return Space::where('domain', $domain)->firstOrFail();
        });
    }
}
