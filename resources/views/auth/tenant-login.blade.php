@extends('layouts.auth')

@section('content')
<div class="microlender-container auth-login-page">

    {{-- 1. HEADER: Logo Top-Left, Sign Up link Top-Right --}}
    <div class="microlender-header">
        <div class="microlender-logo-container">
            <a href="{{ url('/') }}">
                <img src="{{ get_logo() }}" alt="Microlender logo" class="cladfy-logo">
            </a>
        </div>
    </div>

    <div class="microlender-main-content">
        @include('auth.partials.brand-panel')

        {{-- 3. RIGHT PANEL: Login Form (White Background) --}}
        <div class="auth-right microlender-right">
            <div class="microlender-form-wrapper">
                
                {{-- Hide original logo placeholder which would normally be here --}}
                <div class="text-center mb-4">
                    <img class="logo" src="{{ get_logo() }}" alt="Logo">
                </div>
                
                {{-- Form Titles (Styled to be left-aligned and bold) --}}
                <div class="text-center microlender-form-header">
                    {{-- Using the correct class names --}}
                    <h2 class="microlender-form-title">{{ _lang('Log In to your account') }}</h2>
                    <p class="microlender-form-subtitle">{{ _lang('Enter your email to continue.') }}</p>
                </div>

                {{-- Error + Success Messages --}}
                @if(Session::has('error'))
                    <div class="alert alert-danger">
                        <span>{{ session('error') }}</span>
                    </div>
                @endif
                @if(Session::has('success'))
                    <div class="alert alert-success mb-4">
                        <span>{{ session('success') }}</span>
                    </div>
                @endif	
                @if(Session::has('registration_success'))
                    <div class="alert alert-success mb-4">
                        <span>{{ session('registration_success') }}</span>
                    </div>
                @endif

                {{-- Login Form --}}
                <form method="POST" class="form-signin" action="{{ url('/login') }}">
                    @csrf

                    {{-- Email --}}
                    <div class="form-group row">
                        <div class="col-lg-12">
                            <label for="email">{{ _lang('E-Mail Address') }}</label>
                            <input id="email" type="email" placeholder="{{ _lang('E-Mail Address') }}" class="form-control{{ $errors->has('email') ? ' is-invalid' : '' }}" name="email" value="{{ old('email') }}" required autofocus>
                            @if ($errors->has('email'))
                                <span class="invalid-feedback"><strong>{{ $errors->first('email') }}</strong></span>
                            @endif
                        </div>
                    </div>

                    {{-- NOTE: Password field is intentionally omitted to match the 'Next' button flow --}}
                    
                    {{-- Submit Button --}}
                    <div class="form-group row mt-4 microlender-submit-row">
                        <div class="col-lg-12 text-center">
                            <button type="submit" class="btn btn-primary btn-block microlender-btn-continue">
                                {{ _lang('Next') }}
                            </button>
                        </div>
                    </div>

                    {{-- Create Account Link --}}
                    <div class="form-group row mt-3 microlender-form-links">
                        <div class="col-lg-12 text-center">
                            @if(get_option('member_signup') == 1)
                                {{-- The 'btn-link' class from the CSS provides the proper styling --}}
                                <a href="{{ route('register') }}" class="btn-link">{{ _lang('Create a New Account') }}</a>
                            @endif
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection

@section('js-script')
{{-- Include this section if there are any specific JS scripts needed for this page --}}
@endsection