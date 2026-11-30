@extends('layouts.admin')

@section('title', 'Admin Data Anggota')

@section('content')
    @include('pages.admin.anggota.form', ['anggota' => null, 'kaderisasi' => collect()])
@endsection
