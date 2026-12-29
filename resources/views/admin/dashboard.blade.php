@extends('layouts.app')
@section('title', 'Admin dashboard')
@section('content')
<div class="site-shell workspace">
    <x-page-heading title="Studio dashboard" description="An overview of customers, services and grooming visits." />
    <x-metrics :metrics="$metrics" />
    <section class="surface panel mt-4">
        <div class="section-heading compact"><h2>Upcoming appointments</h2><a class="text-link" href="{{ route('admin.appointments.index') }}">Manage appointments <x-icon name="arrow-right" /></a></div>
        <x-appointment-table :appointments="$upcoming" admin />
    </section>
    <section class="surface panel mt-4">
        <div class="section-heading compact"><h2>Recent appointments</h2></div>
        <x-appointment-table :appointments="$appointments" admin />
    </section>
</div>
@endsection
