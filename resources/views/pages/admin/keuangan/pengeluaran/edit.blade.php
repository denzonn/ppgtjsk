@extends('layouts.admin')

@section('title', 'Admin Pengeluaran')

@section('content')
    @include('pages.admin.keuangan.partials.form', ['jenis' => 'pengeluaran', 'data' => $pengeluaran])
@endsection
