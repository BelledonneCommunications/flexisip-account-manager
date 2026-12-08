<?php

/*
    Flexisip Account Manager is a set of tools to manage SIP accounts.
    Copyright (C) 2026 Belledonne Communications SARL, All rights reserved.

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

use App\Account;
use App\CallForwarding;
use Tests\TestCase;

class AccountCallForwardingTest extends TestCase
{
    public function testUpdateFlashesSuccess()
    {
        $account = Account::factory()->create();
        $target = Account::factory()->create();

        $this->actingAs($account)
            ->put(route('account.call_forwardings.update'), [
                'status' => 'always',
                'always' => [
                    'forward_to' => 'sip_uri',
                    'sip_uri' => $target->identifier,
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success', __('Call forwarding saved.'))
            ->assertSessionMissing('error');

        // The confirmation is rendered on the reloaded Telephony page.
        $this->actingAs($account)
            ->get(route('account.telephony'))
            ->assertOk()
            ->assertSee(__('Call forwarding saved.'))
            ->assertDontSee(__('Call forwarding not saved.'));

        $this->assertDatabaseHas('call_forwardings', [
            'account_id' => $account->id,
            'type' => 'always',
            'enabled' => true,
            'sip_account_id' => $target->id,
        ]);
    }

    public function testUpdateWithInvalidSipUriFlashesError()
    {
        $account = Account::factory()->create();
        $target = Account::factory()->create();

        // A pre-existing rule that must remain untouched by the failed update.
        $forwarding = CallForwarding::create([
            'account_id' => $account->id,
            'type' => 'always',
            'enabled' => true,
            'sip_account_id' => $target->id,
        ]);

        $this->actingAs($account)
            ->put(route('account.call_forwardings.update'), [
                'status' => 'always',
                'always' => [
                    'forward_to' => 'sip_uri',
                    'sip_uri' => 'not a valid sip uri',
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('always.sip_uri')
            ->assertSessionHas('error', __('Call forwarding not saved.'))
            ->assertSessionMissing('success');

        // The global not-saved message and the field-level error are both
        // rendered on the reloaded Telephony page.
        $this->actingAs($account)
            ->get(route('account.telephony'))
            ->assertOk()
            ->assertSee(__('Call forwarding not saved.'))
            ->assertSee(__('This field must be a valid SIP URI.'))
            ->assertDontSee(__('Call forwarding saved.'));

        $this->assertDatabaseHas('call_forwardings', [
            'id' => $forwarding->id,
            'account_id' => $account->id,
            'type' => 'always',
            'enabled' => true,
        ]);
    }

    public function testUpdateDisabledFlashesSuccess()
    {
        $account = Account::factory()->create();

        $this->actingAs($account)
            ->put(route('account.call_forwardings.update'), [
                'status' => 'disabled',
                'always' => [
                    'forward_to' => 'sip_uri',
                    'sip_uri' => null,
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success', __('Call forwarding saved.'))
            ->assertSessionMissing('error');

        $this->assertDatabaseMissing('call_forwardings', [
            'account_id' => $account->id,
            'enabled' => true,
        ]);
    }
}
