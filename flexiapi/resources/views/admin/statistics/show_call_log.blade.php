@extends('layouts.main')

@section('content')
    <header>
        <h1><i class="ph ph-chart-donut"></i> {{ __('Statistics') }}</h1>
    </header>

    @include('admin.statistics.parts.tabs')

    <div>
        <form class="inline" method="POST" action="{{ route('admin.statistics.edit_call_log') }}" accept-charset="UTF-8">
            @csrf
            @method('post')

            <div>
                <input type="date" name="from" value="{{ $request->input('from') }}" onchange="this.form.submit()">
                <label for="from">{{ __('From') }}</label>
            </div>
            <div>
                <input type="date" name="to" value="{{ $request->input('to') }}" onchange="this.form.submit()">
                <label for="to">{{ __('To') }}</label>
            </div>

            <div class="large on_desktop"></div>

            @include('admin.account.parts.forms.select_domain')

            <div class="select">
                <select name="contacts_list" onchange="this.form.submit()">
                    <option value="">
                        {{ __('Select a contacts list') }}
                    </option>
                    @foreach ($contacts_lists as $key => $name)
                        <option value="{{ $key }}"
                            @if (request()->input('contacts_list', '') == $key) selected="selected" @endif>
                            {{ $name }}
                        </option>
                    @endforeach
                </select>
                <label for="contacts_list">{{ __('Contacts Lists') }}</label>
            </div>

            <div class="on_desktop"></div>

            <div class="oppose">
                <a class="btn secondary" href="{{ route('admin.statistics.show_call_log') }}">{{ __('Reset') }}</a>
            </div>
        </form>
    </div>

    @include('parts.call_log.table', ['calls' => $calls, 'admin_view' => $admin_view])
@endsection
