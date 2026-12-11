@props(['entries'])
<div class="card" style="margin-top:16px"><h3>Latest activity</h3>
    @if ($entries->isEmpty())
        <p class="muted">No sales or top-ups yet.</p>
    @else
    <div class="scroll"><table class="stack">
        <thead><tr><th>Time</th><th>Student</th><th>Activity</th><th class="num">Amount</th></tr></thead>
        <tbody>
        @foreach ($entries as $e)
            <tr>
                <td data-l="Time">{{ $e->created_at->isToday() ? $e->created_at->format('g:i A') : $e->created_at->format('j M g:i A') }}</td>
                <td data-l="Student">{{ $e->student?->full_name }}</td>
                <td data-l="Activity">{{ $e->activityLabel() }}</td>
                <td class="num {{ $e->amount > 0 ? 'posv' : '' }}" data-l="Amount">{{ $e->amount > 0 ? '+' : '' }}@money($e->amount)</td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    @endif
</div>
