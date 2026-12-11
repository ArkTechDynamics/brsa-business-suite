@extends('backend.layout.main')

@section('content')
@include('fleet::backend.vehicles.create', ['vehicle' => $vehicle])
@endsection
