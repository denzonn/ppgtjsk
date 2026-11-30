@extends('layouts.admin')

@section('title', 'Admin Piutang')

@section('content')
    @include('pages.admin.keuangan.partials.form', ['jenis' => 'piutang', 'data' => null])
@endsection
