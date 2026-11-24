<?php

namespace App\Console\Commands\Spaces;

use App\Space;
use Illuminate\Console\Command;

class OidcRefreshKeys extends Command
{
    protected $signature = 'spaces:oidc-refresh-keys';
    protected $description = 'Refresh the Spaces OIDC configurations keys';

    public function handle()
    {
        $oidcSpaces = Space::has('oidcAuthenticationConfiguration')->get();

        foreach ($oidcSpaces as $oidcSpace) {
            $keys = $oidcSpace->oidcAuthenticationConfiguration->fetchKeys();

            $oidcSpace->oidcAuthenticationConfiguration->keys()->delete();

            foreach ($keys as $key) {
                $key->oidc_id = $oidcSpace->oidcAuthenticationConfiguration->id;
                $key->save();
            }

            $this->info($keys->count() > 0
                ? $oidcSpace->domain . ' ' . $keys->count() . ' certificates refreshed'
                : $oidcSpace->domain . ' no certificates found');
        }
    }
}
