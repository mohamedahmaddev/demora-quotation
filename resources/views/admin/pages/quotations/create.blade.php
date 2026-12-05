@extends('admin.layouts.app')

@section('title', __('New Quotation'))

@section('content')
@include('admin.pages.quotations._form')
@endsection
