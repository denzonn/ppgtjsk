@extends('layouts.admin')

@section('title', 'Admin Pengurus')

@section('content')
    @include('pages.admin.pengurus.pengurus.form', ['pengurus' => null])
@endsection
