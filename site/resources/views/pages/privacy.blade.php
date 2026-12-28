@extends('layouts.shop', ['title' => __('pages.privacy.title'), 'page' => 'privacy'])

@section('content')
@include('partials.policy', ['policy' => __('pages.privacy')])
@endsection
