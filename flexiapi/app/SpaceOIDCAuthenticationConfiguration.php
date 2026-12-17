<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use CoderCat\JWKToPEM\JWKConverter;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SpaceOIDCAuthenticationConfiguration extends Model
{
    use HasFactory;

    public ?string $refreshKeysErrors = null;

    protected $table = 'space_oidc_authentication_configurations';
    protected $hidden = ['space_id', 'client_id', 'client_secret', 'id', 'created_at', 'updated_at'];
    protected $fillable = ['authorization_server', 'audience', 'sip_id_claim', 'client_id', 'client_secret'];
    protected $appends = ['realm'];

    public function space()
    {
        return $this->belongsTo(Space::class);
    }

    public function keys()
    {
        return $this->hasMany(SpaceOIDCAuthenticationConfigurationKey::class, 'oidc_id', 'id');
    }

    public function getRealmAttribute(): string
    {
        // To prevent a recursive loop when eager loading
        return Space::select('domain')->where('id', $this->space_id)->first()->domain;
    }

    public function fetchKeys(): Collection
    {
        $resolvedKeys = collect();

        if ($this->authorization_server) {
            try {
                $response = Http::get($this->authorization_server . '/.well-known/openid-configuration');

                if (!$response->ok() || !$response->json('jwks_uri')) {
                    return $resolvedKeys;
                }

                $response = Http::get($response->json('jwks_uri'));
                $jwkConverter = new JWKConverter;

                if (!$response->ok() && !$response->json('keys')) {
                    return $resolvedKeys;
                }

                $signingKeys = collect($response->json('keys'))->where('use', 'sig');

                foreach ($signingKeys as $jwk) {
                    $key = new SpaceOIDCAuthenticationConfigurationKey;
                    $key->kid = (string) $jwk['kid'];
                    $key->public_key = $jwkConverter->toPEM($jwk);

                    $resolvedKeys->push($key);
                }

                if ($signingKeys->isNotEmpty()) {
                    $this->attributes['updated_at'] = now();
                }
            } catch (\Throwable $th) {
                $this->refreshKeysErrors = $th->getMessage();
                // Something bad happened during the query
            }
        }

        return $resolvedKeys;
    }
}
