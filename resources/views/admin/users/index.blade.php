@extends('layouts.app')
@section('title', 'Users')
@section('subtitle', 'Everyone who signs in: GIA staff, the health clinic, vendor managers and counter staff')
@section('actions')<a data-modal href="{{ route('admin.users.create') }}" class="btn pri">Add user</a>@endsection
@section('content')
    @if ($temp = session('temporary_password'))
        <div class="notice notice--key" role="status">
            <strong>Temporary password for {{ $temp['email'] }}:</strong>
            <code class="secret">{{ $temp['password'] }}</code>
            <p class="small">Give it to them privately. It is shown only once, and they must choose their own password when they sign in.
                They can also use "Forgot password?" on the sign-in page.</p>
        </div>
    @endif

    {{-- Employee dashboard --}}
    <div class="kpis">
        <div class="kpi brandk"><span>Active users</span><b>{{ $stats['total'] }}</b></div>
        @foreach ($roles as $r)
            <a class="kpi" href="{{ route('admin.users.index', ['role' => $r->value]) }}"><span>{{ $r->label() }}</span><b>{{ $stats['byRole'][$r->value] }}</b><span class="more">View →</span></a>
        @endforeach
        <div class="kpi"><span>Signed in today</span><b>{{ $stats['today'] }}</b></div>
        <div class="kpi {{ $stats['never'] ? 'alert' : '' }}"><span>Never signed in</span><b>{{ $stats['never'] }}</b></div>
        @if ($stats['deactivated'])
            <a class="kpi" href="{{ route('admin.users.index', ['inactive' => 1]) }}"><span>Deactivated</span><b>{{ $stats['deactivated'] }}</b></a>
        @endif
    </div>

    <div class="card">
        <form method="GET" class="row" style="align-items:flex-end;gap:12px">
            <label class="f" style="flex:1 1 220px">Search<input class="i" type="search" name="q" value="{{ request('q') }}" placeholder="Name or email"></label>
            <label class="f" style="width:200px">Role
                <select class="i" name="role" onchange="this.form.submit()">
                    <option value="">All roles</option>
                    @foreach ($roles as $r)<option value="{{ $r->value }}" @selected(request('role') === $r->value)>{{ $r->label() }}</option>@endforeach
                </select>
            </label>
            <label class="f" style="width:200px">Vendor
                <select class="i" name="vendor" onchange="this.form.submit()">
                    <option value="">All</option>
                    @foreach ($vendors as $v)<option value="{{ $v->id }}" @selected(request('vendor') == $v->id)>{{ $v->name }}</option>@endforeach
                </select>
            </label>
            <label class="row small" style="min-height:44px"><input type="checkbox" name="inactive" value="1" @checked(request()->boolean('inactive')) onchange="this.form.submit()"> Show deactivated</label>
        </form>
        <div class="scroll" style="margin-top:10px"><table class="stack">
            <thead><tr><th>Name</th><th>Role</th><th>Signs in with</th><th>Vendor</th><th>Last sign-in</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($users as $u)
                <tr>
                    <td data-l="Name"><span class="who2"><span class="av" style="background:{{ ['#0D384C', '#4D6173', '#5F8C1B', '#701D20'][$u->id % 4] }}">{{ collect(preg_split('/\s+/', trim(preg_replace('/[^\pL\s]/u', '', $u->name))))->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->implode('') }}</span><b>{{ $u->name }}</b>@if ($u->is(auth()->user()))<span class="pill p-info">You</span>@endif</span></td>
                    <td data-l="Role">{{ $u->role->label() }}</td>
                    <td data-l="Signs in with">{{ $u->role->usesPin() ? 'Name + PIN at the counter' : $u->email }}</td>
                    <td data-l="Vendor">{{ $u->vendor?->name ?? '—' }}</td>
                    <td data-l="Last sign-in" class="nowrap">{{ $u->last_login_at?->timezone(config('app.timezone'))->format('j M, g:i a') ?? 'Never' }}</td>
                    <td data-l="Status">
                        @if (! $u->is_active)<span class="pill p-bad">Deactivated</span>
                        @elseif ($u->must_change_password)<span class="pill p-warn">Temporary password</span>
                        @else<span class="pill p-good">Active</span>@endif
                    </td>
                    <td class="nowrap">
                        <a data-modal href="{{ route('admin.users.edit', $u) }}" class="btn btn--small">Edit</a>
                        @if (! $u->role->usesPin() && ! $u->is(auth()->user()) && $u->is_active)
                            <form method="POST" action="{{ route('admin.users.reset-password', $u) }}" class="inline"
                                  data-confirm="New temporary password for {{ $u->name }}?" data-confirm-text="Their current password stops working. You'll see the new one once, to give them privately.">
                                @csrf
                                <button type="submit" class="btn btn--small">New password</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">No users match.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>
@endsection
