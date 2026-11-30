@extends('layouts.admin')

@section('title')
    Pemasukan
@endsection

@section('content')
    @include('pages.admin.keuangan.partials.buku', ['jenis' => 'pemasukan', 'data' => $pemasukan])
@endsection
