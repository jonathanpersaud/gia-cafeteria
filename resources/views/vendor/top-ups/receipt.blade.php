@extends('layouts.app')
@section('title', 'Top-up saved')
@section('subtitle', 'The receipt has been emailed to the family.')
@section('actions')<a class="btn pri" href="{{ route('vendor.top-ups.create') }}"><x-icon name="topup" />New top-up</a>@endsection
@section('content')
    <div class="card">
        <div class="scroll"><table class="stack">
            <thead><tr><th>Receipt</th><th>Child</th><th>Method</th><th class="num">Amount</th><th class="num">New balance</th></tr></thead>
            <tbody>
            @foreach ($entries as $e)
                <tr>
                    <td data-l="Receipt"><b>{{ $e->reference }}</b></td>
                    <td data-l="Child">{{ $e->student->full_name }} <span class="muted small">{{ $e->student->family->code }}</span></td>
                    <td data-l="Method">{{ $e->method?->label() }}</td>
                    <td class="num posv" data-l="Amount">+@money($e->amount)</td>
                    <td class="num {{ $e->balance_after < 0 ? 'neg' : '' }}" data-l="New balance">@money($e->balance_after)</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot><tr><th colspan="3">Total</th><th class="num">@money($entries->sum('amount'))</th><th></th></tr></tfoot>
        </table></div>
    </div>
@endsection
