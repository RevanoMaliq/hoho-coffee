@extends('errors.dasar')
@section('judul', 'Sedang bersih-bersih')
@section('isi', 'Website sedang diperbarui dan segera kembali.')
@section('aksi')
<a href="{{ url()->current() }}">Muat ulang</a>
@endsection
