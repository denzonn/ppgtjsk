@extends('layouts.admin')

@section('title', 'Admin Link Terkait')

@section('content')
    @include('pages.admin.link-terkait.form', ['data' => null])
@endsection
