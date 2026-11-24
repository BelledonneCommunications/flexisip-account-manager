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

namespace App\Http\Controllers\Api\Admin;

use App\Account;
use App\Http\Controllers\Controller;
use App\StatisticsCall;
use App\StatisticsCallDevice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Enum;
use App\Enums\InviteTerminatedState;

class StatisticsCallController extends Controller
{
    public function index(Request $request, ?int $accountId)
    {
        $account = Account::findOrFail($accountId);

        $toQuery = StatisticsCall::query()
            ->where('to_domain', $account->domain)
            ->where('to_username', $account->username);
        $calls = StatisticsCall::where('from_domain', $account->domain)
            ->where('from_username', $account->username);

        return $calls->with('devices')
            ->union($toQuery)
            ->orderBy('initiated_at', 'desc')
            ->paginate(30);
    }

    public function store(Request $request)
    {
        $request->validate([
            'id' => 'required|string|max:64',
            'from' => 'required|string|max:256',
            'to' => 'required|string|max:256',
            'initiated_at' => 'required|iso_date',
            'ended_at' => 'iso_date|nullable',
            //'conference_id' => 'string|nullable',
        ]);

        $statisticsCall = new StatisticsCall;
        $statisticsCall->id = $request->input('id');
        list($statisticsCall->from_username, $statisticsCall->from_domain) = explode('@', $request->input('from'));
        list($statisticsCall->to_username, $statisticsCall->to_domain) = explode('@', $request->input('to'));
        $statisticsCall->initiated_at = $request->input('initiated_at');
        $statisticsCall->ended_at = $request->input('ended_at');
        //$statisticsCall->conference_id = $request->input('conference_id');

        try {
            return $statisticsCall->saveOrFail();
        } catch (\Exception $e) {
            Log::channel('database_errors')->error($e->getMessage());
            abort(400, 'Database error');
        }
    }

    public function storeDevice(Request $request, string $callId, string $deviceId)
    {
        $request->validate([
            'rang_at' => 'iso_date',
            'invite_terminated.at' => 'required_with:invite_terminated.state,iso_date',
            'invite_terminated.state' => ['required_with:invite_terminated.at', new Enum(InviteTerminatedState::class)],
        ]);

        $data = [
            'invite_terminated_at' => $request->input('invite_terminated.at'),
            'invite_terminated_state' => $request->input('invite_terminated.state')
        ];

        if ($request->input('rang_at') != null) {
            $data['rang_at'] = $request->input('rang_at');
        }

        try {
            return StatisticsCallDevice::updateOrCreate(
                ['call_id' => $callId, 'device_id' => $deviceId],
                $data
            );
        } catch (\Exception $e) {
            Log::channel('database_errors')->error($e->getMessage());
            abort(400, 'Database error');
        }
    }

    public function update(Request $request, string $callId)
    {
        $request->validate([
            'ended_at' => 'required|iso_date',
        ]);

        $statisticsCall = StatisticsCall::where('id', $callId)->firstOrFail();
        $statisticsCall->ended_at = $request->input('ended_at');
        $statisticsCall->save();

        return $statisticsCall;
    }
}
