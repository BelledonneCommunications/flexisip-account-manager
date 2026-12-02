<?php

/*
    Flexisip Account Manager is a set of tools to manage SIP accounts.
    Copyright (C) 2020 Belledonne Communications SARL, All rights reserved.

    This program is free software: you can redistribute it and/or modify
    it under the terms of the GNU Affero General Public License as
    published by the Free Software Foundation, either version 3 of the
    License, or (at your option) any later version.

    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
    GNU Affero General Public License for more details.

    You should have received a copy of the GNU Affero General Public License
    along with this program.  If not, see <http://www.gnu.org/licenses/>.
*/

namespace Tests\Feature;

use App\Password;
use Tests\TestCase;

class ApiAuthenticationTest extends TestCase
{
    protected $route = '/api/accounts/me';
    protected $method = 'GET';

    public function testMandatoryFrom()
    {
        Password::factory()->create();
        $response = $this->json($this->method, $this->route);
        $response->assertStatus(401);
    }

    public function testWrongFrom()
    {
        Password::factory()->create();
        $response = $this->withHeaders([
            'From' => 'sip:missing@username',
        ])->json($this->method, $this->route);

        $response->assertNotFound();
    }

    public function testAuthenticate()
    {
        $password = Password::factory()->create();
        $response = $this->withHeaders([
            'From' => 'sip:' . $password->account->identifier,
        ])->json($this->method, $this->route);
        $response->assertStatus(401);
    }

    public function testAuthenticateWithKey()
    {
        $password = Password::factory()->create();
        $password->account->generateUserApiKey();

        $response = $this->withHeaders([
            'From' => 'sip:' . $password->account->identifier,
            'x-api-key' => $password->account->apiKey->key,
        ])->json($this->method, $this->route);
        $response->assertOk();
    }

    public function testMultiHash()
    {
        // Two password and we link the second to the first related account
        $passwordMD5 = Password::factory()->create();
        $passwordSHA256 = Password::factory()->sha256()->make();
        $passwordSHA256->account_id = $passwordMD5->account_id;
        $passwordSHA256->save();

        $response = $this->withHeaders([
            'From' => 'sip:' . $passwordMD5->account->identifier,
        ])->json($this->method, $this->route);

        $response->assertStatus(401);

        $this->assertStringContainsString('algorithm=MD5', $response->headers->all()['www-authenticate'][0]);
        $this->assertStringContainsString('algorithm=SHA-256', $response->headers->all()['www-authenticate'][1]);
    }

    public function testReplayNonce()
    {
        $password = Password::factory()->create();
        $response0 = $this->generateFirstResponse($password);
        $response1 = $this->generateSecondResponse($password, $response0)
            ->json($this->method, $this->route);

        $response1->assertOk();

        // We increment the nc
        $response2 = $this->withHeaders([
            'From' => 'sip:' . $password->account->identifier,
            'Authorization' => $this->generateDigest($password, $response1, 'md5', '00000002'),
        ])->json($this->method, $this->route);

        $response2->assertOk();

        // We don't increment it
        $response3 = $this->withHeaders([
            'From' => 'sip:' . $password->account->identifier,
            'Authorization' => $this->generateDigest($password, $response2, 'md5', '00000002'),
        ])->json($this->method, $this->route);

        $response3->assertSee('Nonce replayed');
        $response3->assertStatus(401);
    }

    public function testClearedNonce()
    {
        $password = Password::factory()->create();
        $response1 = $this->generateFirstResponse($password);
        $response2 = $this->withHeaders([
            'From' => 'sip:' . $password->account->identifier,
            'Authorization' => $this->generateDigest($password, $response1, 'md5', '00000001'),
        ])->json($this->method, $this->route);

        $response2->assertOk();

        // We remove the account related opaque
        $password->account->opaques()->first()->delete();

        $response3 = $this->withHeaders([
            'From' => 'sip:' . $password->account->identifier,
            'Authorization' => $this->generateDigest($password, $response2, 'md5', '00000002'),
        ])->json($this->method, $this->route);

        $response3->assertSee('Invalid opaque');
        $response3->assertStatus(401);
        $this->assertStringContainsString('algorithm=MD5', $response3->headers->all()['www-authenticate'][0]);
    }

    public function testAuthenticationMD5()
    {
        $password = Password::factory()->create();

        $response = $this->generateFirstResponse($password);
        $response = $this->generateSecondResponse($password, $response)
            ->json($this->method, $this->route);

        $this->assertStringContainsString('algorithm=MD5', $response->headers->all()['www-authenticate'][0]);

        $response->assertOk();
    }

    public function testReplayAnotherIP()
    {
        $password = Password::factory()->create();

        $response = $this->generateFirstResponse($password);
        $response = $this->generateSecondResponse($password, $response)
            ->withServerVariables(['REMOTE_ADDR' => '0.0.0.0'])
            ->json($this->method, $this->route);

        $response->assertSee('Invalid opaque');
        $response->assertStatus(401);
    }

    public function testAuthenticationSHA265()
    {
        $password = Password::factory()->sha256()->create();
        $response = $this->generateFirstResponse($password);
        $response = $this->withHeaders([
            'From' => 'sip:' . $password->account->identifier,
            'Authorization' => $this->generateDigest($password, $response, 'sha256'),
        ])->json($this->method, $this->route);

        $this->assertStringContainsString('algorithm=SHA-256', $response->headers->all()['www-authenticate'][0]);

        $response->assertOk();
    }

    public function testAuthenticationWrongAlgorithm()
    {
        $password = Password::factory()->sha256()->create();
        $response = $this->generateFirstResponse($password);
        $response = $this->withHeaders([
            'From' => 'sip:' . $password->account->identifier,
            'Authorization' => $this->generateDigest($password, $response, 'md5'),
        ])->json($this->method, $this->route);

        $response->assertStatus(401);
    }

    public function testAuthenticationBadPassword()
    {
        $password = Password::factory()->create();
        $response = $this->generateFirstResponse($password);
        ;
        $password->password = 'wrong';

        $response = $this->generateSecondResponse($password, $response)
            ->json($this->method, $this->route);

        $response->assertStatus(401);
    }

    public function testAuthenticationWrongUri()
    {
        $password = Password::factory()->create();
        $response = $this->generateFirstResponse($password);

        $response = $this->withHeaders([
            'From' => 'sip:' . $password->account->identifier,
            'Authorization' => $this->generateDigest($password, $response, uri: '/api/accounts/me/devices'),
        ])->json($this->method, $this->route);

        $response->assertJsonValidationErrors('uri');
    }

    public function testAuthenticationUnderPrefix()
    {
        $url = $this->serveUnderPrefix('/flexiapi');

        $password = Password::factory()->create();
        $response = $this->generateFirstResponse($password, route: $url);
        $response->assertStatus(401);

        $response = $this->withHeaders([
            'From' => 'sip:' . $password->account->identifier,
            'Authorization' => $this->generateDigest($password, $response, uri: '/flexiapi' . $this->route),
        ])->json($this->method, $url);

        $response->assertOk();
    }

    public function testAuthenticationUnderPrefixWrongUri()
    {
        $url = $this->serveUnderPrefix('/flexiapi');

        $password = Password::factory()->create();
        $response = $this->generateFirstResponse($password, route: $url);

        $response = $this->withHeaders([
            'From' => 'sip:' . $password->account->identifier,
            'Authorization' => $this->generateDigest($password, $response, uri: '/flexiapi/api/accounts/me/devices'),
        ])->json($this->method, $url);

        $response->assertJsonValidationErrors('uri');
    }

    /**
     * Simulate FlexiAPI served under a path prefix (e.g. an Apache Alias /flexiapi)
     * and return the absolute URL of $this->route under that prefix. The URL is
     * built once, up front: after a first prefixed request the URL generator
     * root would include the prefix and relative routes would get it twice.
     */
    private function serveUnderPrefix(string $prefix): string
    {
        $this->withServerVariables([
            'SCRIPT_NAME' => $prefix . '/index.php',
            'SCRIPT_FILENAME' => base_path('public/index.php'),
        ]);

        return url($prefix . $this->route);
    }

    public function testAuthenticationWithQueryString()
    {
        $password = Password::factory()->create();
        $route = $this->route . '?foo=bar';
        $response = $this->generateFirstResponse($password, route: $route);

        $response = $this->withHeaders([
            'From' => 'sip:' . $password->account->identifier,
            'Authorization' => $this->generateDigest($password, $response, uri: $route),
        ])->json($this->method, $route);

        $response->assertOk();
    }
}
