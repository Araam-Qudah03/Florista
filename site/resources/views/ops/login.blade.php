@extends('layouts.ops', ['title' => __('ops.login')])

@section('content')
<main class="ops-login"><div>
  <form method="post" action="{{ route('ops.login.store') }}" class="ops-card">
    @csrf
    <img src="{{ asset('images/site/emblem-pink.png') }}" alt="{{ config('shop.name.ar') }}" width="72" height="68">
    <h1>{{ __('ops.login') }}</h1>
    <label class="field @error('email') err @enderror"><span>{{ __('ops.email') }}</span><input type="email" name="email" value="{{ old('email') }}" required autocomplete="username" dir="ltr">@error('email')<small class="field-err">{{ $message }}</small>@enderror</label>
    <label class="field"><span>{{ __('ops.password') }}</span><input type="password" name="password" required autocomplete="current-password" dir="ltr"></label>
    <label class="check"><input type="checkbox" name="remember" value="1"> {{ __('ops.remember') }}</label>
    <button type="submit" class="btn primary block">{{ __('ops.login_go') }}</button>
  </form>
  @if (app()->environment('local'))
    {{-- Local builds only, until real team accounts exist: no password is typed while the site is built --}}
    <form method="post" action="{{ route('ops.login.dev') }}" class="ops-card" style="margin-top:12px">
      @csrf
      <button type="submit" class="btn outline block">{{ __('ops.login_dev') }}</button>
    </form>
  @endif
</div></main>
@endsection
