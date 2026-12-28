@extends('layouts.shop', ['title' => __('pages.terms.title'), 'page' => 'terms'])

@section('content')
@include('partials.policy', ['policy' => __('pages.terms')])
@endsection
