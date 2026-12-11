@extends('layouts.app')
@section('title', 'Top-up')
@section('subtitle', 'Record money received outside the system: cash, POS card, MMG or bank transfer')
@section('content')
    <div class="card">
        <form method="GET" action="{{ route('vendor.top-ups.create') }}">
            <label class="f">Find student
                <input class="i" name="q" value="{{ request('q') }}" placeholder="Name, student ID or family ID, e.g. PERSAUD-F01" autocomplete="off" @if (! $student) autofocus @endif>
            </label>
        </form>
        @if (request()->filled('q') && ! $student)
            <div class="list" style="margin-top:8px">
                @forelse ($results as $r)
                    <a class="mi" href="{{ route('vendor.top-ups.create', ['student' => $r->id]) }}" style="text-decoration:none;color:inherit">
                        <span class="who2"><x-av :student="$r" /><span><b>{{ $r->full_name }}</b> <span class="small muted">{{ $r->student_code }} · {{ $r->class_name }} · {{ $r->family->code }} · @money($r->balance)</span></span></span>
                    </a>
                @empty
                    <p class="muted small">No active students match "{{ request('q') }}".</p>
                @endforelse
            </div>
        @endif
    </div>

    @if ($student)
        @php($kids = $student->family->students)
        <form method="POST" action="{{ route('vendor.top-ups.store') }}" class="card" style="margin-top:16px" id="tuForm">
            @csrf
            <div class="row" style="justify-content:space-between">
                <span class="who2"><x-av :student="$student" /><span><b>{{ $student->full_name }}</b><br><span class="small muted">{{ $student->student_code }} · {{ $student->class_name }} · Family {{ $student->family->code }} · balance @money($student->balance)</span></span></span>
                <a class="btn ghost" href="{{ route('vendor.top-ups.create') }}">Change student</a>
            </div>
            @if ($kids->count() > 1)
                <div class="chips" style="margin:14px 0">
                    <button type="button" class="chip" data-split="0" aria-pressed="false">Just {{ $student->first_name }}</button>
                    <button type="button" class="chip" data-split="1" aria-pressed="true">Split across {{ $kids->count() }} siblings</button>
                </div>
            @endif
            @error('amounts')<p class="notice err">{{ $message }}</p>@enderror
            <div class="grid g3" style="margin-top:14px">
                <label class="f">Total received (GYD)<input class="i" type="number" id="tuTotal" min="0" step="1" inputmode="numeric" value="{{ old('total') }}" name="total"></label>
                <label class="f">Payment method
                    <select class="i" name="method" required>
                        @foreach ($methods as $m)
                            <option value="{{ $m->value }}" @selected(old('method') === $m->value)>{{ $m->label() }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="f">Reference (optional)<input class="i" name="note" maxlength="255" value="{{ old('note') }}" placeholder="Receipt book no."></label>
            </div>
            <div style="margin-top:16px" id="allocBox">
                <div class="row" style="justify-content:space-between"><h3>Allocate to each child</h3><button type="button" class="btn" id="tuEqual">Split equally</button></div>
                <table style="margin-top:8px"><tbody>
                    @foreach ($kids as $child)
                        <tr data-kid="{{ $child->is($student) ? 'main' : 'sib' }}">
                            <td>{{ $child->full_name }} @if ($child->isOnHold())<span class="pill p-bad">On hold</span>@endif<br><span class="small muted">now @money($child->balance)</span></td>
                            <td style="width:180px"><input class="i num" type="number" min="0" step="1" inputmode="numeric" name="amounts[{{ $child->id }}]" value="{{ old("amounts.{$child->id}") }}" aria-label="Amount for {{ $child->first_name }}" data-alloc></td>
                        </tr>
                    @endforeach
                </tbody></table>
                <p class="row" style="justify-content:space-between;margin-top:10px"><b>Left to allocate</b><b id="tuLeft">G$0</b></p>
            </div>
            <button type="submit" class="btn pri confirm" style="margin-top:14px" id="tuSave" disabled>Save top-up</button>
        </form>
    @endif
@endsection
@push('scripts')
<script>
(() => {
    const form = document.getElementById('tuForm'); if (!form) return;
    const total = document.getElementById('tuTotal'), left = document.getElementById('tuLeft'), save = document.getElementById('tuSave');
    const allocs = () => [...form.querySelectorAll('[data-alloc]')].filter(i => !i.closest('tr').hidden);
    const fmt = n => (n < 0 ? '−' : '') + 'G$' + Math.abs(n).toLocaleString('en-US');
    const update = () => {
        const t = +total.value || 0, sum = allocs().reduce((a, i) => a + (+i.value || 0), 0), rest = t - sum;
        left.textContent = fmt(rest); left.className = rest === 0 ? 'posv' : 'neg';
        save.disabled = !(t > 0 && rest === 0);
        save.textContent = t > 0 ? 'Save top-up ' + fmt(t) : 'Save top-up';
    };
    const split = on => {
        form.querySelectorAll('tr[data-kid=sib]').forEach(r => { r.hidden = !on; if (!on) r.querySelector('input').value = ''; });
        form.querySelectorAll('[data-split]').forEach(c => c.setAttribute('aria-pressed', String((c.dataset.split === '1') === on)));
        document.getElementById('tuEqual').hidden = !on;
        if (!on) form.querySelector('tr[data-kid=main] input').value = total.value;
        update();
    };
    form.querySelectorAll('[data-split]').forEach(c => c.addEventListener('click', () => split(c.dataset.split === '1')));
    document.getElementById('tuEqual').addEventListener('click', () => {
        const list = allocs(), t = +total.value || 0, each = Math.floor(t / list.length / 100) * 100;
        list.forEach((i, n) => i.value = n === 0 ? t - each * (list.length - 1) : each);
        update();
    });
    total.addEventListener('input', () => {
        if (allocs().length === 1) allocs()[0].value = total.value;
        update();
    });
    form.addEventListener('input', e => { if (e.target.matches('[data-alloc]')) update(); });
    if (!total.value) total.value = allocs().reduce((a, i) => a + (+i.value || 0), 0) || '';
    update();
})();
</script>
@endpush
