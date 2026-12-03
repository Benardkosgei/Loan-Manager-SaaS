@extends('website.layouts')

@section('content')
<section class="system-section" id="features">
    <div class="container">
        <div class="system-section-heading">
            <span class="system-eyebrow">THE PLATFORM</span>
            <h2>Everything you need to manage lending, in one place.</h2>
            <p>Bring your day-to-day lending work together with clear records and tools your team can use.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-lg-4">
                <article class="system-feature-card">
                    <span class="system-feature-icon"><i class="bi bi-person-lines-fill"></i></span>
                    <h3>Borrower records</h3>
                    <p>Keep borrower profiles, documents, and account details organized and easy to find.</p>
                </article>
            </div>
            <div class="col-md-6 col-lg-4">
                <article class="system-feature-card">
                    <span class="system-feature-icon"><i class="bi bi-journal-check"></i></span>
                    <h3>Loans and repayments</h3>
                    <p>Manage loan products, disbursements, repayment schedules, and payment activity.</p>
                </article>
            </div>
            <div class="col-md-6 col-lg-4">
                <article class="system-feature-card">
                    <span class="system-feature-icon"><i class="bi bi-graph-up-arrow"></i></span>
                    <h3>Useful reporting</h3>
                    <p>Review portfolio activity and financial reports to make informed operating decisions.</p>
                </article>
            </div>
        </div>
    </div>
</section>

<section class="system-workflow-section" id="how-it-works">
    <div class="container">
        <div class="system-section-heading">
            <span class="system-eyebrow">A CLEARER WORKFLOW</span>
            <h2>From the first application to the final repayment.</h2>
            <p>Keep each step connected so your team can spend less time chasing information.</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="system-step">
                    <span>01</span>
                    <h3>Set up your lending</h3>
                    <p>Configure loan products, terms, and the structure that fits your organization.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="system-step">
                    <span>02</span>
                    <h3>Manage each account</h3>
                    <p>Keep borrower details, loan activity, and repayment schedules together.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="system-step">
                    <span>03</span>
                    <h3>Review performance</h3>
                    <p>Use your reports and portfolio views to understand progress and plan ahead.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="system-cta-section">
    <div class="container">
        <div class="system-cta">
            <div>
                <span class="system-eyebrow">READY WHEN YOU ARE</span>
                <h2>Make your lending work easier to manage.</h2>
                <p>Set up your workspace and bring your lending operations into one system.</p>
            </div>
            <div class="system-cta-actions">
                <a class="btn system-button-light" href="{{ url('/register') }}">Create your account <i class="bi bi-arrow-right"></i></a>
                <a class="system-cta-login" href="{{ url('/login') }}">Already have an account? Sign in</a>
            </div>
        </div>
    </div>
</section>
@endsection
