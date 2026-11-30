@extends('layouts.admin')

@section('title')
    Pengeluaran
@endsection

@section('content')
    @include('pages.admin.keuangan.partials.buku', ['jenis' => 'pengeluaran', 'data' => $pengeluaran])
@endsection
