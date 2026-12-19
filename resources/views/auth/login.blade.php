@extends('layouts.app')

@section('content')
<div class="auth-shell">
    <aside class="auth-aside">
        <span class="eyebrow" style="color:#5eead4;">Staff &amp; customers</span>
        <h2 style="margin-top:14px;">One login for booking and for the front desk.</h2>
        <ul>
            <li><span class="tick">✓</span> Customers see and cancel their own appointments.</li>
            <li><span class="tick">✓</span> Staff see the whole week on one calendar.</li>
            <li><span class="tick">✓</span> Admins manage services and availability.</li>
        </ul>
    </aside>

    <div class="auth-main">
        <div class="auth-form">
            <h1>Welcome back</h1>
            <p class="sub">Log in to manage your appointments.</p>

            @if (session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}"
                           class="input @error('email') has-error @enderror" required autofocus autocomplete="email">
                    @error('email') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <input id="password" type="password" name="password"
                           class="input @error('password') has-error @enderror" required autocomplete="current-password">
                    @error('password') <div class="error">{{ $message }}</div> @enderror
                </div>

                <label class="small muted" style="display:flex; gap:8px; align-items:center; margin-bottom:18px;">
                    <input type="checkbox" name="remember" value="1"> Remember me
                </label>

                <button type="submit" class="btn btn-primary btn-block btn-lg">Log in</button>
            </form>

            <p class="small muted" style="margin-top:20px;">
                No account yet? <a href="{{ route('register') }}" style="color: var(--brand); font-weight:600;">Create one</a>
            </p>
        </div>
    </div>
</div>
@endsection
