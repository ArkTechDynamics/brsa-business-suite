@extends('backend.layout.main')

@section('content')
@include('crm::backend.leads.create', ['lead' => $lead])
@endsection
