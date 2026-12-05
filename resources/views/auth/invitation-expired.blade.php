@extends('layouts.auth')

@section('title', 'Invitation Link Expired | MCTBS')

@section('content')
<div class="auth-wrapper">
    <div class="auth-left auth-left--register">
        <div class="auth-left-noise"></div>
        <div class="deco-ring deco-ring-1"></div>
        <div class="deco-ring deco-ring-2"></div>
        <div class="deco-ring deco-ring-3"></div>

        <div class="left-content">
            <div class="brand-logo">
                <img src="{{ asset('img/mctbs.png') }}" alt="MCTBS logo">
            </div>

            <h1 class="left-heading">Motal and Contero's<br>Transient Booking System</h1>
            <span class="heading-accent"></span>
            <p class="left-subheader">A modern booking system designed for Baguio transient house services.</p>
        </div>
    </div>

    <div class="auth-right auth-right--register">
        <div class="auth-card auth-card--register">
            <a class="auth-back-link" href="{{ route('home') }}">
                <i class="fa fa-arrow-left" aria-hidden="true"></i> Go back
            </a>

            <div class="card-eyebrow">
                <span class="card-eyebrow-dot"></span>
                Owner invitation
            </div>

            <h2 class="card-title">Invitation Link Expired</h2>
            <p class="card-subtitle">
                The invitation for {{ $expiredInvitation->email }} has expired. Request a new link and the Account Admin will review your request.
            </p>

            @if (session('success'))
                <div class="auth-alert success" role="status">{{ session('success') }}</div>
            @elseif ($resendRequestPending)
                <div class="auth-alert success" role="status">
                    <i class="fa fa-circle-check" aria-hidden="true"></i>
                    <span>The Account Admin has already been notified. Please allow time for them to respond.</span>
                </div>
            @endif

            @if ($resendRequestPending)
                <button type="button" class="btn-signin" disabled>Request Sent</button>
            @else
                <form method="POST" action="{{ route('register.invitation-resend') }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $expiredInvitation->token }}">
                    <button type="submit" class="btn-signin">
                        <i class="fa fa-envelope" aria-hidden="true"></i> Resend Link
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
