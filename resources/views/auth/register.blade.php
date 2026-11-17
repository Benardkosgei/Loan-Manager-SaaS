@extends('layouts.auth')

@section('content')
<div class="microlender-container">

    {{-- The header now holds the Cladfy logo and the Sign In link --}}
<div class="microlender-header">
    <div class="microlender-logo-container">
        {{-- Cladfy Logo links to home page --}}
        <a href="{{ url('/') }}">
            <img src="{{ get_logo() }}" alt="Cladfy Logo" class="cladfy-logo">
        </a>
    </div>
</div>


    <div class="microlender-main-content">
        {{-- Left side with light background and marketing content --}}
        <div class="auth-left microlender-left">
            <div class="microlender-left-content">
                
                <h3 class="microlender-title">{{ _lang('Get started with Microlender') }}</h3>
                <p class="microlender-subtitle">{{ _lang('Lend with confidence with a fast, high-quality, cloud based software.') }}</p>
                
                {{-- Testimonial Box --}}
                <div class="microlender-testimonial-box">
                    <p class="microlender-quote">
                        {{ _lang('"When we compared vendors, only Microlender by Cladfy had the modules, 3rd party integrations, and customer support that truly satisfied our demanding requirements."') }}
                    </p>
                    <div class="microlender-quote-footer">
                        <div class="microlender-stars">
                            @for ($i = 0; $i < 5; $i++)
                                <span>&#9733;</span>
                            @endfor
                        </div>
                        <p class="microlender-source-text">
                            {{ _lang('— Nelly Anne, CEO, NM Credit') }}
                        </p>
                        <img src="{{ get_logo() }}" alt="cladfy logo" class="cladfy-gray-logo">
                    </div>
                </div>

                {{-- Single Dot --}}
                <div class="microlender-dots">
                    <span class="active"></span>
                </div>
            </div>
        </div>

        {{-- Right side with form --}}
        <div class="auth-right microlender-right">
            <div class="microlender-form-wrapper">
                
                <h2 class="microlender-form-title">{{ _lang("Create an account as a lender") }}</h2>

                {{-- Error + Success --}}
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

                {{-- Signup Form - ALL ORIGINAL FIELDS KEPT --}}
                <form method="POST" class="form-signup" autocomplete="off" action="{{ route('register') }}">
                    @csrf

                    {{-- 1. Name --}}
                    <div class="form-group row">
                        <div class="col-lg-12">
                            <label for="name">{{ _lang('Company Name') }}</label>
                            <input id="name" type="text" placeholder="{{ _lang('Company Name') }}" class="form-control{{ $errors->has('name') ? ' is-invalid' : '' }}" name="name" value="{{ old('name') }}" required autofocus>
                            @if ($errors->has('name'))
                                <span class="invalid-feedback"><strong>{{ $errors->first('name') }}</strong></span>
                            @endif
                        </div>
                    </div>

                    {{-- 2. Workspace --}}
<div class="form-group row">				
    <div class="col-lg-12">
        <label>{{ _lang('Workspace URL (Company Identifier)') }}</label>
        <div class="form-control py-0 pr-0 d-flex align-items-center parent-box">
            <span class="text-nowrap px-2 microlender-url-prefix">{{ parse_url(url(''), PHP_URL_HOST).'/' }}</span>
            <input type="text" placeholder="{{ _lang('Choose Company name') }}" class="form-control microlender-workspace-input {{ $errors->has('workspace') ? ' is-invalid' : '' }}" name="workspace" value="{{ old('workspace', request()->workspace) }}" required>
            <div id="icon-box" class="mr-2"></div>
        </div>
        
        {{-- ADDED SHORT HINT HERE --}}
        <small class="form-text text-muted mt-1">
            <i class="fas fa-lightbulb text-warning"></i> {{ _lang('Shortform of Company name, like Micro1234.') }}
        </small>
        
        @if ($errors->has('workspace'))
            <span class="invalid-feedback"><strong>{{ $errors->first('workspace') }}</strong></span>
        @endif
        <small class="text-danger error-msg"></small>
    </div>
</div>
                    
                    {{-- 3. Email Address --}}
                    <div class="form-group row">
                        <div class="col-lg-12">
                            <label for="email">{{ _lang('E-Mail Address') }}</label>
                            <input id="email" type="email" placeholder="{{ _lang('E-Mail Address') }}" class="form-control{{ $errors->has('email') ? ' is-invalid' : '' }}" name="email" value="{{ old('email') }}" required>
                            @if ($errors->has('email'))
                                <span class="invalid-feedback"><strong>{{ $errors->first('email') }}</strong></span>
                            @endif
                        </div>
                    </div>

                    {{-- 4. Mobile (Country Code + Number) --}}
                    <div class="form-group row">
                        <div class="col-lg-4 mb-3 mb-lg-0">
                            <label for="country_code">{{ _lang('Country Code') }}</label>
                            <select class="form-control microlender-country-select {{ $errors->has('country_code') ? ' is-invalid' : '' }}" name="country_code" id="country_code" required>
                                <option value="" disabled selected>{{ _lang('Code') }}</option>
                                @foreach(get_country_codes() as $key => $value)
                                <option value="{{ $value['dial_code'] }}" {{ old('country_code') == $value['dial_code'] ? 'selected' : '' }}>
                                    {{ $value['country'].' (+'.$value['dial_code'].')' }}
                                </option>
                                @endforeach
                            </select>
                            @if ($errors->has('country_code'))
                                <span class="invalid-feedback"><strong>{{ $errors->first('country_code') }}</strong></span>
                            @endif
                        </div>

                        <div class="col-lg-8">
                            <label for="mobile">{{ _lang('Mobile Number') }}</label>
                            <input id="mobile" type="text" placeholder="{{ _lang('Mobile') }}" class="form-control{{ $errors->has('mobile') ? ' is-invalid' : '' }}" name="mobile" value="{{ old('mobile') }}" required>
                            @if ($errors->has('mobile'))
                                <span class="invalid-feedback"><strong>{{ $errors->first('mobile') }}</strong></span>
                            @endif
                        </div>
                    </div>

                    {{-- 5. Password + Confirm Password --}}
                    <div class="form-group row">
                        <div class="col-lg-6 mb-3 ">
                            <label for="password">{{ _lang('Password') }}</label>
                            <input id="password" type="password" placeholder="{{ _lang('Password') }}" class="form-control{{ $errors->has('password') ? ' is-invalid' : '' }}" name="password" required autocomplete="new-password">
                        </div>

                        <div class="col-lg-6">
                            <label for="password-confirm">{{ _lang('Confirm') }}</label>
                            <input id="password-confirm" type="password" class="form-control" placeholder="{{ _lang('Confirm Password') }}" name="password_confirmation" required autocomplete="new-password">
                        </div>

                        @if ($errors->has('password'))
                        <div class="col-12 mt-2">
                            <span class="text-danger"><span>{{ $errors->first('password') }}</span></span>
                        </div>
                        @endif
                    </div>
                    
                    {{-- Terms and Conditions Agreement --}}
                        <div class="form-group row">
                            <div class="col-lg-12">
                                <div class="form-check text-center">
                                    <input class="form-check-input" type="checkbox" id="terms" name="terms" required>
                                    <label class="form-check-label" for="terms">
                                        {{ _lang("I agree to easyget's") }}
                                        <a href="#" target="_blank" class="text-primary">{{ _lang('Terms') }}</a>,
                                        <a href="#" target="_blank" class="text-primary">{{ _lang('Privacy Policy') }}</a>,
                                        {{ _lang('and') }}
                                        <a href="#" target="_blank" class="text-primary">{{ _lang('Data Policy') }}</a>.
                                    </label>
                                </div>
                            </div>
                        </div>

                    
                    {{-- 6. Recaptcha Hidden Field (Required for JS/Functionality) --}}
                    <div class="form-group row">
                        <div class="col-lg-12">
                            <input type="hidden" class="{{ $errors->has('g-recaptcha-response') ? ' is-invalid' : '' }}" name="g-recaptcha-response" id="recaptcha">
                            @if($errors->has('g-recaptcha-response'))
                                <span class="invalid-feedback"><strong>{{ $errors->first('g-recaptcha-response') }}</strong></span>
                            @endif
                        </div>
                    </div>

                    {{-- 7. Package ID Hidden Field --}}
                    @if(request()->package_id)
                        <input type="hidden" name="package_id" value="{{ request()->package_id }}">
                    @endif
					
                    {{-- Submit Button --}}
                    <div class="form-group row mt-1 microlender-submit-row">
                        <div class="col-lg-12 text-center">
                            <button type="submit" class="btn btn-primary btn-login microlender-btn-continue">
                                {{ _lang('Create My Account') }}
                            </button>
                        </div>
                    </div>

                    {{-- Login Link --}}
                    <div class="form-group row mt-3 microlender-login-fallback">
                        <div class="col-lg-12 text-center">
                           <a href="{{ route('login') }}">{{ _lang('Log In to your account') }}</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Original Scripts and JS Section - MUST BE MAINTAINED --}}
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

@section('js-script')
<script>
(function ($) {
    "use strict";

    let timer = null;

    // Workspace slug check script is maintained exactly as provided
    $('input[name="workspace"]').on('keyup', function(){
        clearTimeout(timer);
        var workspace = $(this).val().trim();
        var $inputField = $(this);

        if (workspace.length > 0) {
            timer = setTimeout(function() {
                $.ajax({
                    url: "{{ route('check-slug') }}",
                    method: "GET",
                    data: { workspace: workspace },
                    success: function(response) {
                        // Original color logic maintained for functionality
                        if (response.exists) {
                            $inputField.parent().css("border", "1px solid #dc3545");
                            $inputField.parent().next('.success-msg').remove();
                            $("#icon-box").html(`<i class="fas fa-exclamation-circle text-danger"></i>`);
                            if (!$inputField.parent().next('.error-msg').length) {
                                $inputField.parent().after(`<small class="text-danger error-msg"><i class="fas fa-exclamation-circle mr-1"></i>${response.message}</small>`);
                            } else {
                                $inputField.parent().next('.error-msg').html(`<i class="fas fa-exclamation-circle mr-1"></i>${response.message}`);
                            }
                        } else {
                            $inputField.parent().css("border", "1px solid #000"); /* Aesthetic black border for success */
                            $("#icon-box").html(`<i class="fas fa-check-circle text-success"></i>`);
                            $inputField.parent().next('.error-msg').remove();
                        }
                    },
                    error: function (xhr) {
                        if (xhr.status === 422) {
                            var errors = xhr.responseJSON.errors;
                            var errorMessage = errors ? Object.values(errors).join('<br>') : 'Invalid input!';
                            $inputField.parent().css("border", "1px solid #dc3545");
                            $inputField.parent().next('.success-msg').remove();
                            $inputField.parent().next('.error-msg').remove();
                            $inputField.parent().after(`<small class="text-danger error-msg"><i class="fas fa-exclamation-circle mr-1"></i> ${errorMessage}</small>`);
                        }
                    }
                });
            }, 500);
        } else {
            $inputField.parent().css("border", "");
            $inputField.parent().next('.error-msg').remove();
        }
    });
})(jQuery);
</script>
@endsection