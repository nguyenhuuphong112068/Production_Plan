@extends ('layout.master')

@section('topNAV')
    @include('layout.topNAV')
@endsection

@section('leftNAV')
    @include('layout.leftNAV')
@endsection

@section('mainContent')
    @include('pages.category.api.dataTable')
@endsection

@section('model')
    @include('pages.category.api.modals')
@endsection
