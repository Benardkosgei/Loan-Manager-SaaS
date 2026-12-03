<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
        <meta name="description" content="" />
        <meta name="author" content="" />
        <title>{{ !isset($page_title) ? get_option('site_title', config('app.name')) : $page_title }}</title>
        <!-- Favicon-->
        <link rel="icon" type="image/png" href="{{ get_favicon() }}" />

        <!-- Bootstrap icons-->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.4/font/bootstrap-icons.css" rel="stylesheet">

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;700;800&display=swap" rel="stylesheet">

        <!-- Core theme CSS (includes Bootstrap)-->
        <link href="{{ asset('public/website/css/animate.css') }}" rel="stylesheet">
        <link href="{{ asset('public/website/vendors/slick/slick.css') }}" rel="stylesheet" />
        <link href="{{ asset('public/website/vendors/slick/slick-theme.css') }}" rel="stylesheet" />
        <link href="{{ asset('public/backend/plugins/jquery-toast-plugin/jquery.toast.min.css') }}" rel="stylesheet" />
        <link href="{{ asset('public/website/css/styles.css') . '?v=' . filemtime(public_path('website/css/styles.css')) }}" rel="stylesheet" />
        @if(request()->is('/'))
        <link href="{{ asset('public/website/css/landing.css') }}" rel="stylesheet" />
        @endif
        @php $header_footer_settings = json_decode(get_trans_option('header_footer_page')); @endphp
        @php $header_footer_media = json_decode(get_trans_option('header_footer_page_media')); @endphp

        @include('website.custom-css')
    </head>
    <body class="d-flex flex-column h-100 {{ request()->is('/') ? 'system-landing' : '' }}">
        <!--Preloader-->
        <div id="preloader">
            <div class="loader"></div>
        </div>

        <main class="flex-shrink-0">
            <header class="header-area position-relative">
                <!-- Navigation-->
                <nav class="navbar navbar-expand-lg fkr-navbar" id="main_navbar">
                    <div class="container">
                        <a class="navbar-brand" href="{{ url('/') }}"><img src="{{ get_logo() }}" alt="logo"/></a>
                        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
                            <span class="navbar-toggler-icon"></span>
                        </button>

                        <div class="collapse navbar-collapse" id="navbarSupportedContent">
                            <ul class="navbar-nav ms-auto d-flex">
                                <li class="nav-item"><a class="nav-link {{ url()->current() == url('/') ? 'active' : '' }}" href="{{ url('/') }}">{{ _lang('Home') }}</a></li>
                                @if(request()->is('/'))
                                <li class="nav-item"><a class="nav-link" href="#features">Platform</a></li>
                                <li class="nav-item"><a class="nav-link" href="#how-it-works">How it works</a></li>
                                @endif
                                <!-- <li class="nav-item"><a class="nav-link {{ url()->current() == url('/about') ? 'active' : '' }}" href="{{ url('/about') }}">{{ _lang('About') }}</a></li> -->
                                <!-- <li class="nav-item"><a class="nav-link {{ url()->current() == url('/features') ? 'active' : '' }}" href="{{ url('/features') }}">{{ _lang('Features') }}</a></li> -->
                                <!-- <li class="nav-item"><a class="nav-link {{ url()->current() == url('/pricing') ? 'active' : '' }}" href="{{ url('/pricing') }}">{{ _lang('Pricing') }}</a></li>  -->
                                <!-- <li class="nav-item"><a class="nav-link {{ url()->current() == url('/faq') ? 'active' : '' }}" href="{{ url('/faq') }}">{{ _lang('FAQ') }}</a></li> -->

                               @php $otherPages = \App\Models\Page::active()->get(); @endphp
                                 <!--  <li class="nav-item"> -->
                                    <!--   <a class="nav-link has-submenu" href="#">{{ _lang('Pages') }}</a> -->
                                    <!--  <ul class="submenu">  -->
                                        <!--   <li class="nav-item"><a class="nav-link {{ url()->current() == url('/blogs') ? 'active' : '' }}" href="{{ url('/blogs') }}">{{ _lang('Blogs') }}</a></li> -->
                                        <!--  <li class="nav-item"><a class="nav-link {{ url()->current() == url('/faq') ? 'active' : '' }}" href="{{ url('/faq') }}">{{ _lang('FAQ') }}</a></li> -->
                                        @foreach($otherPages as $d_page)
                                       <!--   <li class="nav-item"><a class="nav-link" href="{{ url('/'.$d_page->slug) }}">{{ $d_page->translation->title }}</a></li>-->
                                        @endforeach
                                   <!--   </ul> -->
                               <!--   </li>  -->
                                
                                  <!-- <li class="nav-item"><a class="nav-link {{ url()->current() == url('/contact') ? 'active' : '' }}" href="{{ url('/contact') }}">{{ _lang('Contact') }}</a></li>  -->

                                @if(count(get_language_list()) > 1)
                                <li class="nav-item">
                                    <a class="nav-link has-submenu text-nowrap" href="#"><i class="bi bi-translate me-2 d-none d-lg-inline"></i> {{ explode('---', get_language())[0] }}</a>
                                    <ul class="submenu">
                                        @foreach(get_language_list() as $language)
                                        <li class="nav-item">
                                            <a class="nav-link d-flex align-items-center" href="{{ route('switch_language') }}?language={{ $language }}">
                                                <img class="avatar avatar-xss avatar-circle me-2" src="{{ asset('public/backend/plugins/flag-icon-css/flags/1x1/'.explode('---', $language)[1].'.svg') }}"> 
                                                <span>{{ explode('---', $language)[0] }}</span>
                                            </a>
                                        </li> 
                                        @endforeach
                                    </ul>
                                </li> 
                                @endif
                            </ul>

                            <ul class="navbar-nav ms-auto d-flex">
                                @auth
                                    <li class="nav-item"><a class="nav-link me-2 btn-register py-2 text-nowrap" href="{{ route('login') }}"><i class="bi bi-speedometer2 me-2 d-none d-lg-inline"></i>{{ _lang('Dashboard') }}</a></li>
                                    <li class="nav-item"><a class="nav-link btn-login py-2 text-nowrap" href="{{ url('/logout') }}"><i class="bi bi-box-arrow-left me-2 d-none d-lg-inline"></i>{{ _lang('Logout') }}</a></li>
                                @endauth

                                @guest
                                    <li class="nav-item"><a class="nav-link me-2 btn-login py-2 text-nowrap" href="{{ route('login') }}"><i class="bi bi-box-arrow-in-right me-2 d-none d-lg-inline"></i>{{ _lang('Sign In') }}</a></li>
                                    <li class="nav-item"><a class="nav-link btn-register py-2 text-nowrap" href="{{ route('register') }}"><i class="bi bi-person-plus me-2 d-none d-lg-inline"></i>{{ _lang('Sign Up') }}</a></li>                        
                                @endguest
                            </ul>
                        </div>
                    </div>
                </nav>

                @if(request()->is('/'))
                <!-- Header-->
                <section class="hero-area system-hero">
                    <div class="container px-4">
                        <div class="row align-items-center gy-5">
                            <div class="col-lg-6">
                                <div class="system-hero-copy">
                                    <span class="system-eyebrow"><i class="bi bi-stars"></i> Loan management, made clear</span>
                                    <h1>Run your lending operation from <span>one clear workspace.</span></h1>
                                    <p>Manage borrowers, loans, repayments, and portfolio performance with a platform built to make everyday lending easier.</p>
                                    <div class="system-hero-actions">
                                        <a class="btn system-button-primary" href="{{ url('/register') }}">Create your account <i class="bi bi-arrow-right"></i></a>
                                        <a class="btn system-button-secondary" href="#features">Explore the platform</a>
                                    </div>
                                    <div class="system-hero-note"><i class="bi bi-check-circle-fill"></i> A practical workspace for modern lending teams</div>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="system-preview" aria-label="Illustrative loan portfolio dashboard">
                                    <div class="system-preview-top">
                                        <div>
                                            <span class="system-preview-kicker">PORTFOLIO OVERVIEW</span>
                                            <h2>Your lending at a glance</h2>
                                        </div>
                                        <span class="system-preview-icon"><i class="bi bi-bar-chart-line"></i></span>
                                    </div>
                                    <div class="system-preview-stats">
                                        <div class="system-preview-stat">
                                            <span>Loans</span>
                                            <strong>Stay organized</strong>
                                            <small><i class="bi bi-arrow-up-right"></i> Track every stage</small>
                                        </div>
                                        <div class="system-preview-stat">
                                            <span>Repayments</span>
                                            <strong>Know what is due</strong>
                                            <small><i class="bi bi-calendar-check"></i> Follow schedules</small>
                                        </div>
                                    </div>
                                    <div class="system-preview-chart">
                                        <div class="system-preview-chart-heading">
                                            <strong>Portfolio activity</strong>
                                            <span>Illustrative preview</span>
                                        </div>
                                        <div class="system-chart-bars" aria-hidden="true">
                                            <span style="height: 35%"></span>
                                            <span style="height: 52%"></span>
                                            <span style="height: 43%"></span>
                                            <span style="height: 68%"></span>
                                            <span style="height: 58%"></span>
                                            <span style="height: 83%"></span>
                                            <span style="height: 72%"></span>
                                            <span style="height: 96%"></span>
                                        </div>
                                        <div class="system-chart-labels"><span>Plan</span><span>Disburse</span><span>Collect</span><span>Review</span></div>
                                    </div>
                                    <div class="system-preview-footer"><i class="bi bi-shield-check"></i> Clear records. Confident decisions.</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
                @endif
            </header>

            @yield('content')

            @php $gdpr_cookie_consent = json_decode(get_trans_option('gdpr_cookie_consent_page')) @endphp
            
            @if(isset($gdpr_cookie_consent->cookie_consent_status) && $gdpr_cookie_consent->cookie_consent_status == 1)
            @include('cookie-consent::index')
            @endif
        </main>
        
        <!-- Footer-->
        <footer class="footer">
            @if(request()->is('/'))
            <div class="system-footer">
                <div class="container">
                    <a class="system-footer-brand" href="{{ url('/') }}">{{ get_option('site_title', 'Loan Manager') }}</a>
                    <span>© {{ date('Y') }} {{ get_option('site_title', 'Loan Manager') }}. All rights reserved.</span>
                    <div class="system-footer-links">
                        <a href="{{ url('/privacy-policy') }}">Privacy</a>
                        <a href="{{ url('/terms-condition') }}">Terms</a>
                        <a href="{{ url('/contact') }}">Contact</a>
                    </div>
                </div>
            </div>
            @else
            <div class="copyright">
                <div class="container px-4">
                    <div class="inner">
                        <div class="row">
                            <div class="col-lg-6 col-12">
                                <div class="left">
                                    {!! isset($header_footer_settings->copyright_text) ? xss_clean($header_footer_settings->copyright_text) : '' !!}
                                </div>
                            </div>
                            <div class="col-lg-6 col-12">
                                <div class="right">
                                    <img src="{{ isset($header_footer_media->payment_gateway_image) ? asset('public/uploads/media/'.$header_footer_media->payment_gateway_image) : asset('public/website/assets/payment_gateways.png') }}" alt="#">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endif
        </footer>
        
        <script src="{{ asset('public/website/js/jquery-3.7.1.min.js') }}"></script>
        <script src="{{ asset('public/website/js/bootstrap.bundle.min.js') }}"></script>
        <script src="{{ asset('public/website/vendors/slick/slick.min.js') }}"></script>
        <script src="{{ asset('public/backend/plugins/jquery-toast-plugin/jquery.toast.min.js') }}"></script>
        <script src="{{ asset('public/website/js/wow.min.js') }}"></script>

        <!-- Core theme JS-->
        <script src="{{ asset('public/website/js/scripts.js') }}"></script>
        @include('website.custom-js')
    </body>
</html>
