@extends('layouts.admin')

@section('title', 'Admin Program Kerja')

@section('content')
    @include('pages.admin.program-kerja.form', ['program' => null])
@endsection
