@extends('layouts.admin')

@section('title', 'Admin Profil PPGT')

@section('content')
    @include('pages.admin.profil.form', ['profil' => null])
@endsection
