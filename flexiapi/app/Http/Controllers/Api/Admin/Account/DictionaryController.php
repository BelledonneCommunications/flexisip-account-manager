<?php

/*
    Flexisip Account Manager is a set of tools to manage SIP accounts.
    Copyright (C) 2023 Belledonne Communications SARL, All rights reserved.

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

namespace App\Http\Controllers\Api\Admin\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DictionaryController extends Controller
{
    public function index(Request $request, int $accountId)
    {
        return $request->space->accounts()->findOrFail($accountId)->dictionary;
    }

    public function show(Request $request, int $accountId, string $key)
    {
        return $request->space->accounts()
            ->findOrFail($accountId)->dictionaryEntries()->where('key', $key)->first();
    }

    public function set(Request $request, int $accountId, string $key)
    {
        $request->validate([
            'value' => 'required'
        ]);

        $account = $request->space->accounts()->findOrFail($accountId);
        $result = $account->setDictionaryEntry($key, $request->input('value'));

        if (function_exists('accountServiceAccountEditedHook')) {
            $account->refresh();
            accountServiceAccountEditedHook($request, $account);
        }

        return $result;
    }

    public function destroy(Request $request, int $accountId, string $key)
    {
        return $request->space->accounts()
            ->findOrFail($accountId)->dictionaryEntries()->where('key', $key)->delete();
    }

    public function clear(Request $request, int $accountId)
    {
        return $request->space->accounts()
            ->findOrFail($accountId)->dictionaryEntries()->delete();
    }
}
