@extends('user.energy.layout')
@section('energy-title','Energy Management')
@section('energy-content')
<section class="energy-card">
    @if($setupPending)
        <h2>Energy setup is pending</h2>
        <p>Ask your deployment administrator to apply the Energy Management database migration for this organization.</p>
    @else
        <h2>Organization activation required</h2>
        <p>Ask your super administrator to enable Energy Management in the organization’s module controls.</p>
    @endif
    <p>Once setup and activation are complete, users with Energy access can open the EnPI register. Users with edit access can add EnPIs and create baselines from EnPI details.</p>
</section>
@endsection
