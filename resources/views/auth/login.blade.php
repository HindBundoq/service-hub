@extends('layouts.auth')
@section('title', 'تسجيل الدخول')
@section('page_id', 'login')
@section('auth-content')
<main>
    <div class="container page-head" style="max-width:620px">
        <div class="panel">
            <h1>تسجيل الدخول</h1>
            @if ($errors->any())
                <ul class="notice" role="alert">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="field"><label for="email">البريد الإلكتروني</label><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required></div>
                <div class="field"><label for="password">كلمة المرور</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
                <div class="login-options">
                    <label><input type="checkbox" name="remember" value="1" @checked(old('remember'))> تذكرني</label>
                    <a href="{{ route('password.request') }}">نسيت كلمة المرور؟</a>
                </div>
                <button class="btn btn-yellow" type="submit">دخول</button>
            </form>
            <p class="login-signup"><span>ما عندك حساب؟</span> <a href="{{ route('register') }}">إنشاء حساب</a></p>
        </div>
    </div>
</main>
@endsection
