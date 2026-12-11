@extends('layouts.app')
@section('title', 'Quick-sale buttons')
@section('content')
    <p class="muted">These are the buttons on the counter screen. Change a price any time; it applies to the next sale.</p>
    <div class="panel table-wrap">
        <table class="table">
            <thead><tr><th>Label</th><th>Price (G$)</th><th>Order</th><th>Shown</th><th></th></tr></thead>
            <tbody>
            @foreach ($items as $item)
                <tr>
                    <td colspan="5" class="p0">
                        <form method="POST" action="{{ route('vendor.quick-sale.update', $item) }}" class="grid-row">
                            @csrf @method('PUT')
                            <input type="text" name="label" value="{{ $item->label }}" maxlength="40" required aria-label="Label">
                            <input type="number" name="price" value="{{ $item->price }}" min="1" required aria-label="Price" class="input-amount">
                            <input type="number" name="sort_order" value="{{ $item->sort_order }}" min="0" aria-label="Order" class="input-small">
                            <label class="checkbox"><input type="checkbox" name="is_active" value="1" @checked($item->is_active)> Shown</label>
                            <button type="submit" class="btn">Save</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <h2>Add a button</h2>
        <form method="POST" action="{{ route('vendor.quick-sale.store') }}" class="grid-row">
            @csrf
            <input type="text" name="label" maxlength="40" required placeholder="e.g. Pastry" aria-label="Label" value="{{ old('label') }}">
            <input type="number" name="price" min="1" required placeholder="Price" aria-label="Price" class="input-amount" value="{{ old('price') }}">
            <input type="number" name="sort_order" min="0" placeholder="Order" aria-label="Order" class="input-small">
            <span></span>
            <button type="submit" class="btn btn--primary">Add</button>
        </form>
        @if ($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
    </div>
@endsection
