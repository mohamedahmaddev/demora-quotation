@extends('admin.layouts.app')

@section('title', 'Edit '.$quotation->quotation_number)

@section('content')
@include('admin.pages.quotations._form')
@endsection
