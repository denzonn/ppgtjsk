@extends('layouts.admin')

@section('title')
    Piutang
@endsection

@section('content')
    @include('pages.admin.keuangan.partials.buku', ['jenis' => 'piutang', 'data' => $piutang])
@endsection
