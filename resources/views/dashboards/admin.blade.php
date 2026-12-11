@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
    <div class="stats">
        <x-stat label="Prepaid balances held" :value="$stats['prepaid_held']" money tone="navy" />
        <x-stat label="Owed by parents (negative)" :value="$stats['owed']" money tone="red" />
        <x-stat label="Sales today" :value="$stats['sales_today']" money />
        <x-stat label="Top-ups today" :value="$stats['top_ups_today']" money tone="green" />
        <x-stat label="Students on hold" :value="$stats['on_hold']" />
        <x-stat label="Below alert level" :value="$stats['below_alert']" />
    </div>
    <div class="stats">
        <x-stat label="Active students" :value="$stats['students']" />
        <x-stat label="Families" :value="$stats['families']" />
        <x-stat label="Need a barcode sticker" :value="$stats['needs_sticker']" />
    </div>
@endsection
