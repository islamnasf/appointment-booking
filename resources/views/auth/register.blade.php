@extends('layouts.app')

@section('content')
<div class="auth-shell">
    <aside class="auth-aside">
        <span class="eyebrow" style="color:#5eead4;">Create an account</span>
        <h2 style="margin-top:14px;">Your bookings, in one place.</h2>
        <ul>
            <li><span class="tick">✓</span> See every appointment you have booked.</li>
            <li><span class="tick">✓</span> Cancel a slot yourself when plans change.</li>
            <li><span class="tick">✓</span> Your details are filled in automatically next time.</li>
        </ul>
    </aside>

    <div class="auth-main">
        <div class="auth-form">
            <h1>Create your account</h1>
            <p class="sub">It takes about twenty seconds.</p>

            <form method="POST" action="{{ route('register') }}">
                @csrf
                <div class="field">
                    <label for="name">Full name</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}"
                           class="input @error('name') has-error @enderror" required autofocus>
                    @error('name') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}"
                           class="input @error('email') has-error @enderror" required>
                    @error('email') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div class="field">
                    <label for="phone">Phone <span class="muted">(optional)</span></label>
                    <input id="phone" type="text" name="phone" value="{{ old('phone') }}" class="input">
                </div>

                <div class="field-row">
                    <div class="field">
                        <label for="password">Password</label>
                        <input id="password" type="password" name="password"
                               class="input @error('password') has-error @enderror" required>
                        @error('password') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label for="password_confirmation">Confirm</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" class="input" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">Create account</button>
            </form>

            <p class="small muted" style="margin-top:20px;">
                Already registered? <a href="{{ route('login') }}" style="color: var(--brand); font-weight:600;">Log in</a>
            </p>
        </div>
    </div>
</div>
@endsection
