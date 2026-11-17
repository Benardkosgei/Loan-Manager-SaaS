@extends('layouts.auth')

@section('content')
<div class="microlender-container">

    {{-- 1. HEADER: Logo Top-Left, Sign In/Log In links Top-Right --}}
    <div class="microlender-header">
        <div class="microlender-logo-container">
            {{-- Cladfy Logo on the top left --}}
            <a href="{{ url('/') }}">
            <img src="{{ get_logo() }}" alt="Cladfy Logo" class="cladfy-logo">
        </a>
        </div>
    </div>

    <div class="microlender-main-content">
        {{-- 2. LEFT PANEL: Microlender Branding --}}
        <div class="auth-left microlender-left">
            <div class="microlender-left-content">
                
                {{-- Content from original blade, restyled --}}
                <h1 class="microlender-title">{{ _lang('Microlender by Prime') }}</h1>
                <p class="microlender-subtitle">{{ _lang('Lend with confidence with a fast, high-quality, cloud based software.') }}</p>
                
                
            </div>
        </div>

        {{-- 3. RIGHT PANEL: Login Form --}}
        <div class="auth-right microlender-right">
            <div class="microlender-form-wrapper">
                
                {{-- Form Content --}}
                
                {{-- The logo in the form wrapper is REMOVED to prevent duplication --}}
                
                {{-- Title and Subtitle --}}
                <div class="text-center microlender-form-header">
                    <p class="microlender-form-title">{{ _lang('WELCOME BACK') }}</p>
                    @if(!$adminLogin)
                        <h2 class="microlender-form-subtitle">{{ _lang('Login to your account') }}</h2>
                    @else
                        <h2 class="microlender-form-subtitle">{{ _lang('Admin Login') }}</h2>
                    @endif
                </div>

                {{-- Error + Success Messages --}}
                @if(Session::has('error'))
                    <div class="alert alert-danger text-center">
                        <span>{{ session('error') }}</span>
                    </div>
                @endif
                @if(Session::has('success'))
                    <div class="alert alert-success text-center">
                        <span>{{ session('success') }}</span>
                    </div>
                @endif
                @if(Session::has('registration_success'))
                    <div class="alert alert-success text-center">
                        <span>{{ session('registration_success') }}</span>
                    </div>
                @endif

                {{-- Login Form --}}
                <form method="POST" class="form-signin" action="{{ $postUrl }}">
                    @csrf

                    {{-- Email --}}
                    <div class="form-group row">
                        <div class="col-md-12">
                            <label for="email">{{ _lang('Email') }}</label>
                            <input id="email" type="email" class="form-control{{ $errors->has('email') ? ' is-invalid' : '' }}" name="email" value="{{ old('email', request()->email) }}" placeholder="{{ _lang('Email') }}" required autofocus autocomplete="username">
                            @if ($errors->has('email'))
                                <span class="invalid-feedback">
                                    <strong>{{ $errors->first('email') }}</strong>
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Password --}}
                    <div class="form-group row">
                        <div class="col-md-12">	
                            <label for="password">{{ _lang('Password') }}</label>
                            <input id="password" type="password" class="form-control{{ $errors->has('password') ? ' is-invalid' : '' }}" name="password" placeholder="{{ _lang('Password') }}" required autocomplete="current-password">
                            @if ($errors->has('password'))
                                <span class="invalid-feedback">
                                    <strong>{{ $errors->first('password') }}</strong>
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Recaptcha hidden field --}}
                    <div class="form-group row">
                        <div class="col-md-12">
                            <input type="hidden" name="g-recaptcha-response" id="recaptcha">
                            @if ($errors->has('g-recaptcha-response'))
                                <span class="invalid-feedback">
                                    <strong>{{ $errors->first('g-recaptcha-response') }}</strong>
                                </span>
                            @endif
                        </div>
                    </div>
                        
                    {{-- Remember Me Checkbox (styled to look good with the aesthetic) --}}
                    <div class="text-center microlender-remember-me">
                        <div class="custom-control custom-checkbox mb-4">
                            <input type="checkbox" name="remember" class="custom-control-input" id="remember" {{ old('remember') ? 'checked' : '' }}>
                            <label class="custom-control-label" for="remember">{{ _lang('Remember Me') }}</label>
                        </div>
                    </div>

                    {{-- Login Button and Links --}}
                    <div class="form-group row mb-0 microlender-submit-row">
                        <div class="col-md-12">
                            <button type="submit" class="btn btn-primary btn-block mb-3 microlender-btn-continue">
                                {{ _lang('Login') }}
                            </button>

                            <div class="text-center microlender-form-links">
                                @if(!$adminLogin && get_tenant_option('members_sign_up', 0, app('tenant')->id) == 1)
                                    <a href="{{ route('tenant.members_signup') }}" class="btn-link d-block mb-2">{{ _lang('Member Sign Up') }}</a>
                                @else
                                    @if(get_option('member_signup') == 1)
                                        <a href="{{ route('register') }}" class="btn-link d-block mb-2">{{ _lang('Create an Account') }}</a>
                                    @endif	
                                @endif	

                                <a class="btn-link d-block" href="{{ request()->is('admin/*') ? route('admin.password.request') : route('tenant.password.request') }}">
                                    {{ _lang('Forgot Password?') }}
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Recaptcha Script --}}
@if(get_option('enable_recaptcha', 0) == 1)
<script src="https://www.google.com/recaptcha/api.js?render={{ get_option('recaptcha_site_key') }}"></script>
<script>
    grecaptcha.ready(function() {
        grecaptcha.execute('{{ get_option('recaptcha_site_key') }}', {action: 'login'}).then(function(token) {
        if (token) {
            document.getElementById('recaptcha').value = token;
        }
        });
    });
</script>
@endif
@endsection