@extends('layouts.main')

@section('breadcrumb')
    @include('admin.parts.breadcrumb.spaces.integration')
    <li class="breadcrumb-item">
        <a href="{{ route('admin.spaces.oidc.show', $space->domain) }}">{{ __('OpenID Connect configuration') }}</a>
    </li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Delete')}}</li>
@endsection

@section('content')

    <header>
        <h1><i class="ph ph-trash"></i> {{ __('Delete') }}</h1>
        <a href="{{ route('admin.spaces.oidc.show', $space->domain) }}" class="btn secondary oppose">{{ __('Cancel') }}</a>
        <input form="delete" class="btn" type="submit" value="{{ __('Delete') }}">
    </header>

    <form id="delete" method="POST" action="{{ route('admin.spaces.oidc.destroy', $space->domain) }}" accept-charset="UTF-8">
        @csrf
        @method('delete')

        <div class="card danger large">
            <ul>
                <li>
                    <span class="icon">
                        <i class="ph ph-warning"></i>
                    </span>
                    <div class="content">
                        <p>{{__('Irreversible Action')}}</p>
                        <p>{{ __('You are about to delete your OIDC configuration. Proceeding with this action will result in the following issues:') }} {{ __('All users currently logged into applications via OIDC will be disconnected.') }}</p>
                    </div>
                </li>
            </ul>
        </div>
    </form>

@endsection