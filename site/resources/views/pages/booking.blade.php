@extends('layouts.shop', ['title' => __('booking.title'), 'page' => 'booking'])

@section('content')
<main class="bk wrap">
  <livewire:booking-form :product="$product" />
</main>
@endsection
