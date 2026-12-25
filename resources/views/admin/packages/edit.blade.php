@extends('layouts.app')
@section('title', 'Edit Plan')

@section('content')
    @include('admin.packages._form', ['title' => 'Edit Plan'])
@endsection
