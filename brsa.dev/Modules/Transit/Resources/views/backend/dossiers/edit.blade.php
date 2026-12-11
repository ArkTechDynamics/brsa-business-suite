@extends('backend.layout.main')

@section('content')
@include('transit::backend.dossiers.create', ['dossier' => $dossier])
@endsection
