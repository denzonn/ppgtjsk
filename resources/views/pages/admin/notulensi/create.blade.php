@extends('layouts.admin')

@section('title', 'Admin Notulensi Rapat')

@section('content')
    @include('pages.admin.notulensi.form', ['notulen' => null])
@endsection
