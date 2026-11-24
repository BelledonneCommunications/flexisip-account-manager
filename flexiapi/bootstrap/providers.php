<?php

use App\Providers\AppServiceProvider;
use App\Providers\HelperServiceProvider;
use Scyllaly\HCaptcha\HCaptchaServiceProvider;

return [
    HCaptchaServiceProvider::class,
    AppServiceProvider::class,
    HelperServiceProvider::class,
];
