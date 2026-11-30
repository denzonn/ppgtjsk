@extends('layouts.admin')

@section('title', 'Admin Pemasukan')

@section('content')
    @include('pages.admin.keuangan.partials.form', ['jenis' => 'pemasukan', 'data' => $pemasukan])
@endsection
