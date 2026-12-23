@extends('admin.datatable')
@section('content')
@include('admin.customer_satisfaction.question-form',['questionRecord'=>$customer_detail,'surveyType'=>$customer_detail->type])
@endsection
