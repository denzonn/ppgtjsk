@extends('layouts.admin')

@section('title', 'Admin Jenis Inventaris')

@section('content')
    @include('pages.admin.inventaris.jenis.form', ['jenis' => null])
@endsection
