@extends('layouts.admin')

@section('title', 'Admin Inventaris')

@section('content')
    @include('pages.admin.inventaris.form', ['inventaris' => null])
@endsection
