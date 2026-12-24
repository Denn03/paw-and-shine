@extends('layouts.app')
@section('title', $title)
@section('content')
<div class="site-shell workspace">
    <x-page-heading :title="$title" />
</div>
@endsection
