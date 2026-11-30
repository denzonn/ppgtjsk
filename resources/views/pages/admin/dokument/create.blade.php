@extends('layouts.admin')

@section('title', 'Admin Dokumen')

@section('content')
    @include('pages.admin.dokument.form', ['document' => null])
@endsection
