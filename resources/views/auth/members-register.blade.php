@extends('layouts.auth')

@section('content')
<div class="microlender-container">

    {{-- 1. HEADER: Logo Top-Left, Login link Top-Right --}}
    <div class="microlender-header">
        <div class="microlender-logo-container">
            {{-- Cladfy Logo on the top left --}}
            <a href="{{ url('/') }}">
            <img src="{{ get_logo() }}" alt="Cladfy Logo" class="cladfy-logo">
        </a>
        </div>
    </div>

    <div class="microlender-main-content">
        {{-- 2. LEFT PANEL: Microlender Branding (Light Gray Background) --}}
        <div class="auth-left microlender-left">
            <div class="microlender-left-content">
                
                {{-- Updated Title/Subtitle using the established microlender classes --}}
                <h1 class="microlender-title">{{ _lang('Become a Member') }}</h1>

                {{-- Testimonial Area (Reusing the testimonial styling from the initial design) --}}
                <div class="microlender-testimonial-box">
                   
                    <p class="microlender-quote">
                        {{ _lang('"Sign up today to instantly Apply for loans, access your Financial Statements, and easily Track all your Loan Payments in one secure place."') }}
                      </p>
                      
                     <div class="microlender-stars">
                        <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                    </div>
                    
                     <br>
                       <p>
                        {{' '.$businessName}}

                    </p>
                    
                    
                    {{-- Optional: Add Coinbase logo here if available via an asset helper --}}
                </div>
            </div>
        </div>

        {{-- 3. RIGHT PANEL: Registration Form (White Background) --}}
        {{-- The 'overflow-y: auto' CSS rule on this div enables scrolling for the long form --}}
        <div class="auth-right microlender-right">
            <div class="microlender-form-wrapper">
                
                {{-- Form Titles --}}
                <div class="text-center microlender-form-header">
                <h2 class="microlender-form-title">
                    {{ _lang('Create a') }} 
                    <span class="text-primary fw-bold">{{ $businessName }}</span> 
                    {{ _lang('member account') }}
                </h2>


                    <p class="microlender-form-subtitle">{{ _lang('Fill out the details below to get started.') }}</p>
                </div>
                
                {{-- Error + Success Messages --}}
                @if(Session::has('error'))
                    <div class="alert alert-danger">
                        <span>{{ session('error') }}</span>
                    </div>
                @endif
                @if(Session::has('success'))
                    <div class="alert alert-success text-center mb-4">
                        <span>{{ session('success') }}</span>
                    </div>
                @endif	
                
                {{-- Registration Form --}}
                <form method="POST" class="form-signup" autocomplete="off" action="{{ $postUrl }}">
                    @csrf

                    {{-- First Name / Last Name --}}
                    <div class="form-group row">
                        <div class="col-lg-6 mb-3 mb-lg-0">
                            <label for="first_name">{{ _lang('First Name') }}</label>
                            <input id="first_name" type="text" placeholder="{{ _lang('First Name') }}" class="form-control{{ $errors->has('first_name') ? ' is-invalid' : '' }}" name="first_name" value="{{ old('first_name') }}" required autofocus>
                            @if ($errors->has('first_name'))
                                <span class="invalid-feedback"><strong>{{ $errors->first('first_name') }}</strong></span>
                            @endif
                        </div>
                        <div class="col-lg-6">
                            <label for="last_name">{{ _lang('Last Name') }}</label>
                            <input id="last_name" type="text" placeholder="{{ _lang('Last Name') }}" class="form-control{{ $errors->has('last_name') ? ' is-invalid' : '' }}" name="last_name" value="{{ old('last_name') }}" required>
                            @if ($errors->has('last_name'))
                                <span class="invalid-feedback"><strong>{{ $errors->first('last_name') }}</strong></span>
                            @endif
                        </div>
                    </div>

                    {{-- Business Name / Email Address --}}
                    <div class="form-group row">
                        <div class="col-lg-6 mb-3 mb-lg-0">
                            <label for="business_name">{{ _lang('Business Name') }}</label>
                            <input id="business_name" type="text" placeholder="{{ _lang('Business Name') }}" class="form-control{{ $errors->has('business_name') ? ' is-invalid' : '' }}" name="business_name" value="{{ old('business_name') }}">
                            @if ($errors->has('business_name'))
                                <span class="invalid-feedback"><strong>{{ $errors->first('business_name') }}</strong></span>
                            @endif
                        </div>
                        <div class="col-lg-6">
                            <label for="email">{{ _lang('E-Mail Address') }}</label>
                            <input id="email" type="email" placeholder="{{ _lang('E-Mail Address') }}" class="form-control{{ $errors->has('email') ? ' is-invalid' : '' }}" name="email" value="{{ old('email') }}" required>
                            @if ($errors->has('email'))
                                <span class="invalid-feedback"><strong>{{ $errors->first('email') }}</strong></span>
                            @endif
                        </div>
                    </div>

                    {{-- Branch Selection --}}
                    <div class="form-group row">
                        <div class="col-lg-12">
                            <label for="branch_id">{{ _lang('Branch') }}</label>
                            <select class="form-control{{ $errors->has('branch_id') ? ' is-invalid' : '' }}" name="branch_id">
                                <option value="">{{ get_tenant_option('default_branch_name', 'Main Branch', app('tenant')->id) }}</option>
                                @foreach(\App\Models\Branch::where('tenant_id', app('tenant')->id)->get() as $branch)
                                    <option value="{{ $branch->id }}" {{ old('branch_id') == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                                @endforeach
                            </select>
                            @if ($errors->has('branch_id'))
                                <span class="invalid-feedback"><strong>{{ $errors->first('branch_id') }}</strong></span>
                            @endif
                        </div>
                    </div>

                    {{-- Country Code / Mobile --}}
                    <div class="form-group row">
                        <div class="col-lg-6 mb-3 mb-lg-0">
                            <label for="country_code">{{ _lang('Country Code') }}</label>
                            {{-- Note: 'select2' class implies an external JS library is used for styling/search functionality --}}
                            <select class="form-control{{ $errors->has('country_code') ? ' is-invalid' : '' }} select2" name="country_code" required>
                                <option value="">{{ _lang('Code') }}</option>
                                @foreach(get_country_codes() as $key => $value)
                                <option value="{{ $value['dial_code'] }}" {{ old('country_code') == $value['dial_code'] ? 'selected' : '' }}>{{ $value['country'].' (+'.$value['dial_code'].')' }}</option>
                                @endforeach
                            </select>
                            @if ($errors->has('country_code'))
                                <span class="invalid-feedback"><strong>{{ $errors->first('country_code') }}</strong></span>
                            @endif
                        </div>
                        <div class="col-lg-6">
                            <label for="mobile">{{ _lang('Mobile') }}</label>
                            <input id="mobile" type="text" placeholder="{{ _lang('Mobile') }}" class="form-control{{ $errors->has('mobile') ? ' is-invalid' : '' }}" name="mobile" value="{{ old('mobile') }}" required autocomplete="username">
                            @if ($errors->has('mobile'))
                                <span class="invalid-feedback"><strong>{{ $errors->first('mobile') }}</strong></span>
                            @endif
                        </div>
                    </div>

                  

                    {{-- Gender / City --}}
                    <div class="form-group row">
                        <div class="col-lg-6 mb-3 mb-lg-0">
                            <label for="gender">{{ _lang('Gender') }}</label>
                            <select id="gender" type="text" placeholder="{{ _lang('Gender') }}" class="form-control{{ $errors->has('gender') ? ' is-invalid' : '' }}" name="gender" required>
                                <option value="">{{ _lang('Select Gender') }}</option>
                                <option value="male" {{ old('gender') == 'male' ? 'selected' : '' }}>{{ _lang('Male') }}</option>
                                <option value="female" {{ old('gender') == 'female' ? 'selected' : '' }}>{{ _lang('Female') }}</option>
                            </select>
                            @if ($errors->has('gender'))
                                <span class="invalid-feedback"><strong>{{ $errors->first('gender') }}</strong></span>
                            @endif
                        </div>
                        <div class="col-lg-6">
                            <label for="city">{{ _lang('City') }}</label>
                            <input id="city" type="text" placeholder="{{ _lang('City') }}" class="form-control{{ $errors->has('city') ? ' is-invalid' : '' }}" name="city" value="{{ old('city') }}" required>
                            @if ($errors->has('city'))
                                <span class="invalid-feedback"><strong>{{ $errors->first('city') }}</strong></span>
                            @endif
                        </div>
                    </div>

                    {{-- State / Zip --}}
                    <div class="form-group row">
                        <div class="col-lg-6 mb-3 mb-lg-0">
                            <label for="state">{{ _lang('State') }}</label>
                            <input id="state" type="text" placeholder="{{ _lang('State') }}" class="form-control{{ $errors->has('state') ? ' is-invalid' : '' }}" name="state" value="{{ old('state') }}" required>
                            @if ($errors->has('state'))
                                <span class="invalid-feedback"><strong>{{ $errors->first('state') }}</strong></span>
                            @endif
                        </div>
                        <div class="col-lg-6">
                            <label for="zip">{{ _lang('Zip') }}</label>
                            <input id="zip" type="text" placeholder="{{ _lang('Zip') }}" class="form-control{{ $errors->has('zip') ? ' is-invalid' : '' }}" name="zip" value="{{ old('zip') }}" required>
                            @if ($errors->has('zip'))
                                <span class="invalid-feedback"><strong>{{ $errors->first('zip') }}</strong></span>
                            @endif
                        </div>
                    </div>

                    {{-- Address --}}
                    <div class="form-group row">
                        <div class="col-lg-12">
                            <label for="address">{{ _lang('Address') }}</label>
                            <textarea id="address" type="text" placeholder="{{ _lang('Address') }}" class="form-control{{ $errors->has('address') ? ' is-invalid' : '' }}" name="address" required>{{ old('address') }}</textarea>
                            @if ($errors->has('address'))
                                <span class="invalid-feedback"><strong>{{ $errors->first('address') }}</strong></span>
                            @endif
                        </div>
                    </div>

                    {{-- Credit Source --}}
                    <div class="form-group row">
                        <div class="col-lg-12">
                            <label for="credit_source">{{ _lang('Income source') }}</label>
                            <input id="credit_source" type="text" placeholder="{{ _lang('Income source') }}" class="form-control{{ $errors->has('credit_source') ? ' is-invalid' : '' }}" name="credit_source" value="{{ old('credit_source') }}" required>
                            @if ($errors->has('credit_source'))
                                <span class="invalid-feedback"><strong>{{ $errors->first('credit_source') }}</strong></span>
                            @endif
                        </div>
                    </div>
                    
                      {{-- Password / Confirm Password --}}
                    <div class="form-group row">
                        <div class="col-lg-6 mb-3 mb-lg-0">
                            <label for="password">{{ _lang('Password') }}</label>
                            <input id="password" type="password" placeholder="{{ _lang('Password') }}" class="form-control{{ $errors->has('password') ? ' is-invalid' : '' }}" name="password" required autocomplete="new-password">
                            @if ($errors->has('password'))
                                <span class="invalid-feedback"><strong>{{ $errors->first('password') }}</strong></span>
                            @endif
                        </div>
                        <div class="col-lg-6">
                            <label for="password-confirm">{{ _lang('Confirm Password') }}</label>
                            <input id="password-confirm" type="password" class="form-control" placeholder="{{ _lang('Confirm Password') }}" name="password_confirmation" required autocomplete="new-password">
                        </div>
                    </div>

                    {{-- Recaptcha hidden field --}}
                    <div class="form-group row">
                        <div class="col-lg-12">
                            <input type="hidden" class="{{ $errors->has('g-recaptcha-response') ? ' is-invalid' : '' }}" name="g-recaptcha-response" id="recaptcha">
                            @if ($errors->has('g-recaptcha-response'))
                                <span class="invalid-feedback"><strong>{{ $errors->first('g-recaptcha-response') }}</strong></span>
                            @endif
                        </div>
                    </div>
                    
                    {{-- Terms and Conditions Agreement --}}
                        <div class="form-group row">
                            <div class="col-lg-12">
                                <div class="form-check text-center">
                                    <input class="form-check-input" type="checkbox" id="terms" name="terms" required>
                                    <label class="form-check-label" for="terms">
                                        {{ _lang("I agree to Cladfy's") }}
                                        <a href="https://www.cladfy.com/terms" target="_blank" class="text-primary">{{ _lang('Terms') }}</a>,
                                        <a href="https://www.cladfy.com/privacy_policy" target="_blank" class="text-primary">{{ _lang('Privacy Policy') }}</a>,
                                        {{ _lang('and') }}
                                        <a href="https://www.cladfy.com/data_policy" target="_blank" class="text-primary">{{ _lang('Data Policy') }}</a>.
                                    </label>
                                </div>
                            </div>
                        </div>
                    
                    {{-- Submit Button --}}
                    <div class="form-group row mt-4 microlender-submit-row">
                        <div class="col-lg-12 text-center">
                            <button type="submit" class="btn btn-primary btn-block microlender-btn-continue">
                                {{ _lang('Create My Account') }}
                            </button>
                        </div>
                    </div>
                    
                    {{-- Login Link --}}
                    <div class="form-group row mt-3 microlender-form-links">
                        <div class="col-lg-12 text-center">
                            {{ _lang('Already Have An Account?') }} 
                            <a href="{{ route('login') }}" class="btn-link">{{ _lang('Log In Here') }}</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Google Recaptcha Script --}}
@if(get_option('enable_recaptcha', 0) == 1)
<script src="https://www.google.com/recaptcha/api.js?render={{ get_option('recaptcha_site_key') }}"></script>
<script>
    grecaptcha.ready(function() {
        grecaptcha.execute('{{ get_option('recaptcha_site_key') }}', {action: 'register'}).then(function(token) {
        if (token) {
            document.getElementById('recaptcha').value = token;
        }
        });
    });
</script>
@endif
@endsection