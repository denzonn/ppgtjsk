@extends('layouts.admin')

@section('title', 'Admin FAQ')

@section('content')
    @include('pages.admin.faq.form', ['faq' => null])
@endsection
