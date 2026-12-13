@extends('layouts.app')

@section('title', 'Masuk | Mina Cikal')

@section('content')
  <main class="section">
    <div class="container">
      <div class="auth-card card stack">
        <div class="auth-header">
          <h1>Masuk ke Akun</h1>
          <p class="muted auth-lead">
            Masuk untuk melihat pesanan Anda atau melanjutkan pembelian bibit.
          </p>
        </div>

        <form id="login" class="stack" method="POST" action="{{ route('login.post') }}" novalidate>
          @csrf
          @if (!empty($next))
            <input type="hidden" name="next" value="{{ $next }}" />
          @endif

          <div class="field">
            <label for="email">Email</label>
            <input
              id="email"
              name="email"
              type="email"
              autocomplete="email"
              autocorrect="off"
              autocapitalize="none"
              spellcheck="false"
              placeholder="nama@email.com"
              value="{{ old('email') }}"
            />
            <span class="error" data-err="email" role="alert">@error('email'){{ $message }}@enderror</span>
          </div>

          <div class="field">
            <label for="password">Password</label>
            <input
              id="password"
              name="password"
              type="password"
              autocomplete="current-password"
              placeholder="Masukkan password Anda"
            />
            <span class="error" data-err="password" role="alert">@error('password'){{ $message }}@enderror</span>
          </div>

          <span class="error" data-err="form" role="alert">@error('form'){{ $message }}@enderror</span>

          <button class="btn btn--primary btn--full" type="submit">Masuk</button>
        </form>

        <p class="auth-switch">
          Belum punya akun?
          <a id="switch" href="{{ route('register', $next ? ['next' => $next] : []) }}" class="auth-switch-link">Daftar Akun Baru</a>
        </p>

        <details class="auth-demo-box">
          <summary class="auth-demo-summary">Bantuan Uji Coba: Akun Admin Demo</summary>
          <p class="muted auth-demo-body">
            Email: <code>admin@minacikal.demo</code><br />
            Password: <code>admin123</code>
          </p>
        </details>
      </div>
    </div>
  </main>
@endsection

@push('scripts')
  <script src="{{ asset('js/pages/auth.js') }}"></script>
@endpush
