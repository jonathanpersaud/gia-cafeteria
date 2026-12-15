@extends('layouts.app')
@section('title', 'Top-up')
@section('subtitle', 'Record money received outside the system: cash, POS card, MMG or bank transfer')
@section('content')
    <div class="card">
        <form method="GET" action="{{ route('vendor.top-ups.create') }}">
            <label class="f">Find student
                <input class="i" name="q" placeholder="Name, student ID or family ID, e.g. PERSAUD-F01" autocomplete="off">
            </label>
        </form>
    </div>

    {{-- "Top-up saved" pop-up, as in the prototype. --}}
    <div class="modalw" role="dialog" aria-modal="true" aria-labelledby="tuDone">
        <div class="modal wide">
            <h2 id="tuDone" style="font-size:22px">Top-up saved</h2>
            <p class="muted small">The receipt has been emailed to the family.</p>
            <div class="scroll"><table class="stack" style="margin-top:8px">
                <thead><tr><th>Receipt</th><th>Child</th><th>Method</th><th class="num">Amount</th><th class="num">New balance</th></tr></thead>
                <tbody>
                @foreach ($entries as $e)
                    <tr>
                        <td data-l="Receipt"><b>{{ $e->reference }}</b></td>
                        <td data-l="Child">{{ $e->student->full_name }} <span class="muted small">{{ $e->student->family->code }}</span></td>
                        <td data-l="Method">{{ $e->method?->label() }}{{ $e->note ? ' · '.$e->note : '' }}</td>
                        <td class="num posv" data-l="Amount">+@money($e->amount)</td>
                        <td class="num {{ $e->balance_after < 0 ? 'neg' : '' }}" data-l="New balance">@money($e->balance_after)</td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot><tr><th colspan="3">Total</th><th class="num">@money($entries->sum('amount'))</th><th></th></tr></tfoot>
            </table></div>
            <div class="row" style="justify-content:flex-end;margin-top:16px">
                <a class="btn" href="{{ route('vendor.dashboard') }}">Done</a>
                <a class="btn pri" href="{{ route('vendor.top-ups.create') }}" autofocus>New top-up</a>
            </div>
        </div>
    </div>
@endsection
