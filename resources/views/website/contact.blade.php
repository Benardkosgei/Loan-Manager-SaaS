@extends('website.layouts')

@section('content')
    <!-- Header
    <header class="bg-header">
        <div class="container px-5">
            <div class="row justify-content-center">
                <div class="col-lg-8 col-xxl-6">
                    <div class="text-center my-5">
                        <h3 class="wow animate__zoomIn">{{ $page_title }}</h3>
                        <ul class="list-inline breadcrumbs text-capitalize">
                            <li class="list-inline-item"><a href="{{ url('/') }}">{{ _lang('Home') }}</a></li>
                            <li class="list-inline-item">/ &nbsp; <a href="{{ url('/contact') }}">{{ _lang('Contact') }}</a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </header> -->

    <!--Contact Us Section-->
    <section class="contact-us">
        <div class="container px-4">
            <div class="contact-head">
                <div class="row">
                    <div class="col-lg-8 mb-lg-0 mb-5 col-12">
                        @if (Session::has('success'))
                            <div class="alert alert-success">
                                <strong>{{ session('success') }}</strong>
                            </div>
                        @endif

                        @if (Session::has('error'))
                            <div class="alert alert-danger">
                                <strong>{{ session('error') }}</strong>
                            </div>
                        @endif

                        <div class="form-main">
                            <div class="title">
                                <h2 class="text-dark fw-bold mb-3">
                                    {{ isset($pageData->contact_form_heading) ? $pageData->contact_form_heading : '' }}</h2>
                                <p>{{ isset($pageData->contact_form_sub_heading) ? $pageData->contact_form_sub_heading : '' }}
                                </p>
                            </div>
                            
                            <div class="lg:flex justify-center items-center">
            <!-- Loader -->
            <div id="calendly-loader" class="flex justify-center items-center h-[900px]">
                <div class="p-10">
                    <p class="inline-flex flex-wrap gap-1 bg-gray-100 text-sm rounded-lg py-2 px-5">
                        <span
                            class="animate-spin inline-block h-4 w-4 border-2 border-black border-b-transparent group-hover:border-white group-hover:border-b-transparent rounded-full align-[-.125em] me-2"></span>
                        Calendar is Loading
                    </p>


                </div>
            </div>

            <!-- Calendly Widget -->
            <div id="calendly-container" class="calendly-inline-widget mx-auto w-full max-w-3xl hidden"
                data-url="https://calendly.com/eunice-cladfy/30min?hide_gdpr_banner=1"
                style="min-width:320px;height:900px;">
            </div>

            <script type="text/javascript">
                document.addEventListener("DOMContentLoaded", function () {
                    let calendlyContainer = document.getElementById("calendly-container");
                    let loader = document.getElementById("calendly-loader");

                    // Check when the Calendly widget has loaded
                    let checkCalendlyLoaded = setInterval(function () {
                        let calendlyIframe = document.querySelector(".calendly-inline-widget iframe");
                        if (calendlyIframe) {
                            calendlyIframe.onload = function () {
                                loader.style.display = "none"; // Hide loader
                                calendlyContainer.classList.remove("hidden"); // Show Calendly widget
                            };
                            clearInterval(checkCalendlyLoaded);
                        }
                    }, 500);
                });
            </script>

            <!-- Calendly Script -->
            <script type="text/javascript" src="https://assets.calendly.com/assets/external/widget.js" async></script>

        </div>
                            
                        </div>
                    </div>

                    <div class="col-lg-4 col-12">
                        <div class="single-head">
                            @if (isset($pageData->contact_info_heading))
                                @foreach ($pageData->contact_info_heading as $contact_info_heading)
                                    <div class="single-info">
                                        <h4 class="title text-dark fw-bold">{{ $contact_info_heading }}</h4>
                                        <div class="content">
                                            {!! isset($pageData->contact_info_content[$loop->index])
                                                ? xss_clean($pageData->contact_info_content[$loop->index])
                                                : '' !!}
                                        </div>
                                    </div>
                                @endforeach
                            @endif

                            <div class="single-info">
                                <h4 class="title text-dark fw-bold">{{ _lang('Social Links') }}</h4>
                                <div class="content">
                                    <ul class="list-unstyled d-flex">
                                        <li class="me-2 wow animate__zoomIn" data-wow-delay=".2s"><a
                                                href="{{ isset($pageData->facebook_link) ? $pageData->facebook_link : '' }}"
                                                class="text-decoration-none"><i class="bi bi-facebook ri-2x"></i></a></li>
                                        <li class="me-2 wow animate__zoomIn" data-wow-delay=".4s"><a
                                                href="{{ isset($pageData->linkedin_link) ? $pageData->linkedin_link : '' }}"
                                                class="text-decoration-none"><i class="bi bi-linkedin ri-2x"></i></a></li>
                                        <li class="me-2 wow animate__zoomIn" data-wow-delay=".6s"><a
                                                href="{{ isset($pageData->twitter_link) ? $pageData->twitter_link : '' }}"
                                                class="text-decoration-none"><i class="bi bi-twitter ri-2x"></i></a></li>
                                        <li class="me-2 wow animate__zoomIn" data-wow-delay=".8s"><a
                                                href="{{ isset($pageData->youtube_link) ? $pageData->youtube_link : '' }}"
                                                class="text-decoration-none"><i class="bi bi-youtube ri-2x"></i></a></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    @if (get_option('enable_recaptcha', 0) == 1)
        <script src="https://www.google.com/recaptcha/api.js?render={{ get_option('recaptcha_site_key') }}"></script>
        <script>
            grecaptcha.ready(function() {
                grecaptcha.execute('{{ get_option('recaptcha_site_key') }}', {
                    action: 'contact'
                }).then(function(token) {
                    if (token) {
                        document.getElementById('recaptcha').value = token;
                    }
                });
            });
        </script>
    @endif
@endsection
