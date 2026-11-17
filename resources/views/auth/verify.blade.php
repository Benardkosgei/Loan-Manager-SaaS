@extends('layouts.auth')

@section('content')
<div class="microlender-container">

    {{-- 1. HEADER: Logo Top-Left (Using the header structure from the style context) --}}
    <div class="microlender-header">
        <div class="microlender-logo-container">
            {{-- Logo on the top left --}}
            <a href="{{ url('/') }}">
                <img src="{{ get_logo() }}" alt="Cladfy Logo" class="cladfy-logo">
            </a>
        </div>
        
    </div>

    <div class="microlender-main-content">
        
        {{-- 2. LEFT PANEL: Microlender Branding (Retaining the visual aesthetic) --}}
        <div class="auth-left microlender-left">
            <div class="microlender-left-content">
                {{-- Content from original style, repurposed for a verification/info page --}}
                <h1 class="microlender-title">{{ _lang('Secure Account Setup') }}</h1>
                <p class="microlender-subtitle">{{ _lang('Verify your email to gain access to your Microlender account.') }}</p>
            </div>
        </div>

        {{-- 3. RIGHT PANEL: Verification Content (Form) --}}
        <div class="auth-right microlender-right microlender-verification">
            <div class="microlender-form-wrapper">
                
                {{-- Content from your original card-body, restyled --}}
                <div class="text-center microlender-form-header">
                    <i class="far fa-envelope-open fa-3x mb-3 text-primary"></i> 
                    <h2 class="microlender-form-title">{{ _lang('Verify Your Email Address') }}</h2>
                </div>

                <div class="microlender-card-body pt-4">

                    @if (session('resent'))
                        <div class="alert alert-success text-center" role="alert">
                            {{ _lang('A fresh verification link has been sent to your email address.') }}
                        </div>
                    @endif

                    <p class="text-center">{{ _lang('Before proceeding, please check your email inbox for a verification link.') }}</p>
                    
                    {{-- Standard Laravel verification resend form --}}
                    <form class="d-block mt-4 pt-3 text-center" method="POST" action="{{ route('verification.resend') }}">
                        @csrf
                        <p class="mb-3">{{ _lang('If you did not receive the email:') }}</p>
                        <button type="submit" class="btn btn-primary microlender-btn-continue">{{ _lang('Click here to request another') }}</button>
                    </form>
                    
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

{{-- Note: You may need to add some new CSS (e.g., `.microlender-verification`) 
to ensure the verification content is properly centered and spaced within the right panel. --}}