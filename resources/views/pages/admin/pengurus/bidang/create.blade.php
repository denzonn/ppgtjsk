@extends('layouts.admin')

@section('title', 'Admin Bidang Pengurus')

@section('content')
    @include('pages.admin.pengurus.bidang.form', ['bidang' => null])
@endsection
