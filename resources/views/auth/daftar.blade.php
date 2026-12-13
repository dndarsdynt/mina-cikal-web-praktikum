@extends('layouts.app')

@section('title', 'Daftar Akun | Mina Cikal')

@section('content')
  <main class="section">
    <div class="container">
      <div class="auth-card card stack">
        <div class="auth-header">
          <h1>Daftar Akun Baru</h1>
          <p class="muted auth-lead">
            Buat akun pelanggan untuk menyimpan riwayat pesanan dan mempercepat checkout.
          </p>
        </div>

        <form id="register" class="stack" method="POST" action="{{ route('register.post') }}" novalidate>
          @csrf
          @if (!empty($next))
            <input type="hidden" name="next" value="{{ $next }}" />
          @endif

          <div class="field">
            <label for="name">Nama lengkap</label>
            <input
              id="name"
              name="name"
              type="text"
              autocomplete="name"
              placeholder="Contoh: Budi Santoso"
              value="{{ old('name') }}"
            />
            <span class="error" data-err="name" role="alert">@error('name'){{ $message }}@enderror</span>
          </div>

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
            <label for="phone">Nomor telepon / WhatsApp</label>
            <input
              id="phone"
              name="phone"
              type="tel"
              autocomplete="tel"
              placeholder="08xxxxxxxxxx"
              value="{{ old('phone') }}"
            />
            <span class="error" data-err="phone" role="alert">@error('phone'){{ $message }}@enderror</span>
          </div>

          <div class="field">
            <label for="password">Password</label>
            <input
              id="password"
              name="password"
              type="password"
              autocomplete="new-password"
              placeholder="Minimal 6 karakter"
            />
            <span class="error" data-err="password" role="alert">@error('password'){{ $message }}@enderror</span>
          </div>

          <span class="error" data-err="form" role="alert">@error('form'){{ $message }}@enderror</span>

          <button class="btn btn--primary btn--full" type="submit">Daftar Sekarang</button>
        </form>

        <p class="auth-switch">
          Sudah punya akun?
          <a id="switch" href="{{ route('login', $next ? ['next' => $next] : []) }}" class="auth-switch-link">Masuk di sini</a>
        </p>
      </div>
    </div>
  </main>
@endsection

@push('scripts')
  <script src="{{ asset('js/pages/auth.js') }}"></script>
@endpush
