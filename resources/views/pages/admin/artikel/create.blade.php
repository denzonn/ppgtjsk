@extends('layouts.admin')

@section('title', 'Admin Artikel')

@section('content')
    @include('pages.admin.artikel.form', ['data' => null, 'tagsArray' => []])
@endsection
