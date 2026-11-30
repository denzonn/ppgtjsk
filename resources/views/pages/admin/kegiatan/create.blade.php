@extends('layouts.admin')

@section('title', 'Admin Kegiatan')

@section('content')
    @include('pages.admin.kegiatan.form', ['kegiatan' => null, 'linkDrive' => []])
@endsection
