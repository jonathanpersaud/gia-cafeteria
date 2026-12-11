@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
    {{-- The health clinic never sees balances, transactions or statements. --}}
    <div class="stats">
        <x-stat label="Active students" :value="$stats['students']" />
        <x-stat label="Families" :value="$stats['families']" />
        <x-stat label="Students with allergies" :value="$stats['with_allergies']" tone="red" />
    </div>
@endsection
