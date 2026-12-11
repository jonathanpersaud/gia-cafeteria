@extends('layouts.guest', ['as' => 'counter'])
@section('title', 'Counter sign in')
@section('content')
    <h2>Counter sign-in</h2>
    <p class="muted small" style="margin:0">Pick your name and enter your 4-digit PIN.</p>
    <form method="POST" action="{{ route('counter.login.store') }}" class="grid" style="gap:12px" id="pinForm">
        @csrf
        <label class="f">Staff member
            <select class="i" name="user_id" required>
                @forelse ($staff as $person)
                    <option value="{{ $person->id }}" @selected(old('user_id') == $person->id)>{{ $person->name }}</option>
                @empty
                    <option value="">No counter staff yet</option>
                @endforelse
            </select>
        </label>
        <input type="hidden" name="pin" id="pin">
        <div class="dots" aria-live="polite" aria-label="PIN digits entered"><i></i><i></i><i></i><i></i></div>
        @error('pin')<p class="ferr" style="text-align:center">{{ $message }}</p>@enderror
        <div class="pinpad">
            @foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9] as $d)
                <button type="button" data-pin="{{ $d }}">{{ $d }}</button>
            @endforeach
            <span></span>
            <button type="button" data-pin="0">0</button>
            <button type="button" data-pin="del" aria-label="Delete">⌫</button>
        </div>
    </form>
    <p class="small muted" style="margin:0">Locks after 2 minutes idle. Managers use <a href="{{ route('login', ['as' => 'vendor']) }}">email sign-in</a>.</p>
@endsection
@push('scripts')
<script>
(() => {
    const pin = document.getElementById('pin'), dots = document.querySelectorAll('.dots i'), form = document.getElementById('pinForm');
    const show = () => dots.forEach((d, i) => d.classList.toggle('on', i < pin.value.length));
    const press = (k) => {
        if (k === 'del') pin.value = pin.value.slice(0, -1);
        else if (pin.value.length < 4) pin.value += k;
        show();
        if (pin.value.length === 4) form.submit();
    };
    document.querySelectorAll('[data-pin]').forEach(b => b.addEventListener('click', () => press(b.dataset.pin)));
    document.addEventListener('keydown', e => {
        if (/^[0-9]$/.test(e.key)) press(e.key);
        else if (e.key === 'Backspace') press('del');
    });
})();
</script>
@endpush
