@extends('layouts.auth')

@section('content')
<div class="microlender-container auth-login-page">

    {{-- 1. HEADER: Logo Top-Left --}}
    <div class="microlender-header">
        <div class="microlender-logo-container">
            <a href="{{ url('/') }}">
                <img src="{{ get_logo() }}" alt="Microlender logo" class="cladfy-logo">
            </a>
        </div>
    </div>

    <div class="microlender-main-content">

        @include('auth.partials.brand-panel')

        {{-- 3. RIGHT PANEL: Tenant Selection --}}
        <div class="auth-right microlender-right">
            <div class="microlender-form-wrapper">

                {{-- Title --}}
                <div class="">
                    <p class="microlender-form-title">{{ _lang('WELCOME BACK') }}</p>
                    <h2 class="microlender-form-subtitle">{{ _lang("Select Your Lender's Account") }}</h2>
                    <p class="">{{ _lang('Choose the account you want to log in to') }}</p>
                </div>
                
                
                
                <br>

                {{-- Alerts --}}
                @if(Session::has('error'))
                    <div class="alert alert-danger text-center">
                        <strong>{{ session('error') }}</strong>
                    </div>
                @endif

                @if(Session::has('success'))
                    <div class="alert alert-success text-center">
                        <strong>{{ session('success') }}</strong>
                    </div>
                @endif

                {{-- Tenant List --}}
                <ul class="list-group tenant-list mb-4">
                    @foreach($users as $user)
                        <li class="list-group-item p-0 border-0 mb-3">
                            <a class="tenant-link d-flex justify-content-between align-items-center py-3 px-3 rounded-3 shadow-sm"
                               href="{{ route('tenant.login', ['tenant' => $user->tenant->slug, 'email' => $user->email]) }}">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-building text-primary me-2"></i>
                                    <span class="tenant-name fw-medium">{{ $user->tenant->name }}</span>
                                </div>
                                <i class="fas fa-chevron-right text-muted"></i>
                            </a>
                        </li>
                    @endforeach
                </ul>

                {{-- Back to Login Link --}}
                <div class="text-center">
                    <a href="{{ route('login') }}" class="text-decoration-none small text-muted">
                        <i class="fas fa-arrow-left me-1"></i> {{ _lang('Back to Login') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
