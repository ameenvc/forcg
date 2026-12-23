@extends('admin.datatable')
@section('content')
@include('admin.customer_satisfaction.question-form',['questionRecord'=>null,'surveyType'=>$type])
@endsection
