@extends('admin.layout')

@section('title', 'Admin Login')

@section('content')
<div style="max-width:420px;margin:4rem auto;">
    <div class="card">
        <h1 style="margin:0 0 0.25rem;font-size:1.4rem;">SkillScroll Admin</h1>
        <p class="muted" style="margin:0 0 1.25rem;">Sign in with an administrator account to moderate videos.</p>

        <form method="POST" action="{{ route('admin.login.submit') }}">
            @csrf
            <div style="margin-bottom:0.9rem;">
                <label for="email" class="muted" style="display:block;margin-bottom:0.3rem;">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
            </div>
            <div style="margin-bottom:0.9rem;">
                <label for="password" class="muted" style="display:block;margin-bottom:0.3rem;">Password</label>
                <input id="password" type="password" name="password" required>
            </div>
            <div style="margin-bottom:1.1rem;">
                <label style="display:flex;align-items:center;gap:0.4rem;font-size:0.85rem;color:var(--muted);">
                    <input type="checkbox" name="remember" value="1"> Keep me signed in
                </label>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;padding:0.65rem;">Sign In</button>
        </form>
    </div>
</div>
@endsection
