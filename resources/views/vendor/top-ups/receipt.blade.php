@extends('layouts.app')
@section('title', 'Top-up recorded')
@section('content')
    <div class="panel">
        <p>The receipt has been emailed to the family's guardians.</p>
        <table class="table">
            <thead><tr><th>Receipt</th><th>Child</th><th>Method</th><th class="num">Amount</th><th class="num">New balance</th></tr></thead>
            <tbody>
            @foreach ($entries as $e)
                <tr>
                    <td><strong>{{ $e->reference }}</strong></td>
                    <td>{{ $e->student->full_name }} <span class="muted">{{ $e->student->family->code }}</span></td>
                    <td>{{ $e->method?->label() }}</td>
                    <td class="num">@money($e->amount)</td>
                    <td @class(['num', 'is-negative' => $e->balance_after < 0])>@money($e->balance_after)</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot><tr><th colspan="3">Total</th><th class="num">@money($entries->sum('amount'))</th><th></th></tr></tfoot>
        </table>
        <p><a class="btn btn--primary" href="{{ route('vendor.top-ups.create') }}">New top-up</a></p>
    </div>
@endsection
