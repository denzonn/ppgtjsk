@extends('layouts.admin')

@section('title', 'Admin Jabatan')

@section('content')
    @include('pages.admin.pengurus.jabatan.form', ['jabatan' => null])
@endsection
