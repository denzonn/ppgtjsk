@extends('layouts.admin')

@section('title', 'Admin Kegiatan Mingguan')

@section('content')
    @include('pages.admin.kegiatan_mingguan.form', ['kegiatanMingguan' => null])
@endsection
