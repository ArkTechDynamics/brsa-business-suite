@extends('backend.layout.main')

@section('content')
@include('crm::backend.opportunities.create', ['opportunity' => $opportunity])
@endsection
