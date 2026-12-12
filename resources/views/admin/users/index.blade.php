@extends('layouts.app')
@section('title', 'Vendors & users')
@section('content')
    @if (session('status'))<p class="notice">{{ session('status') }}</p>@endif
    @if ($temp = session('temporary_password'))
        <div class="notice notice--key" role="status">
            <strong>Temporary password for {{ $temp['email'] }}:</strong>
            <code class="secret">{{ $temp['password'] }}</code>
            <p class="small">Give it to them privately. It is shown only once, and they must choose their own password when they sign in.
                They can also use "Forgot password?" on the sign-in page.</p>
        </div>
    @endif

    <div class="toolbar">
        <form method="GET" class="filters">
            <select name="role" aria-label="Role" onchange="this.form.submit()">
                <option value="">All roles</option>
                @foreach ($roles as $r)
                    <option value="{{ $r->value }}" @selected(request('role') === $r->value)>{{ $r->label() }}</option>
                @endforeach
            </select>
            <label class="checkbox"><input type="checkbox" name="inactive" value="1" @checked(request()->boolean('inactive')) onchange="this.form.submit()"> Show deactivated</label>
        </form>
        <a data-modal href="{{ route('admin.users.create') }}" class="btn btn--primary">+ Add user</a>
    </div>

    <div class="panel">
        <table class="table">
            <thead><tr><th>Name</th><th>Role</th><th>Signs in with</th><th>Vendor</th><th>Last sign-in</th><th></th></tr></thead>
            <tbody>
            @forelse ($users as $u)
                <tr @class(['is-muted' => ! $u->is_active])>
                    <td><strong>{{ $u->name }}</strong>
                        @if (! $u->is_active)<span class="tag tag--red">Deactivated</span>@endif
                        @if ($u->must_change_password)<span class="tag">Temporary password</span>@endif
                        @if ($u->is(auth()->user()))<span class="tag">You</span>@endif
                    </td>
                    <td>{{ $u->role->label() }}</td>
                    <td>{{ $u->role->usesPin() ? 'Name + PIN at the counter' : $u->email }}</td>
                    <td>{{ $u->vendor?->name ?? '—' }}</td>
                    <td class="nowrap">{{ $u->last_login_at?->timezone(config('app.timezone'))->format('j M, g:i a') ?? 'Never' }}</td>
                    <td class="nowrap actions">
                        <a data-modal href="{{ route('admin.users.edit', $u) }}">Edit</a>
                        @if (! $u->role->usesPin() && ! $u->is(auth()->user()) && $u->is_active)
                            <form method="POST" action="{{ route('admin.users.reset-password', $u) }}">
                                @csrf
                                <button type="submit" class="link">New temporary password</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">No users match.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <h2>Vendors</h2>
    <div class="panel">
        <table class="table">
            <thead><tr><th>Vendor</th><th>Contact</th><th>Staff</th></tr></thead>
            <tbody>
            @forelse ($vendors as $v)
                <tr><td><strong>{{ $v->name }}</strong></td><td>{{ $v->contact_name }} {{ $v->contact_email }}</td>
                    <td>{{ $users->where('vendor_id', $v->id)->count() }}</td></tr>
            @empty
                <tr><td colspan="3" class="muted">No vendors yet. Add one before adding vendor managers or counter staff.</td></tr>
            @endforelse
            </tbody>
        </table>
        <form method="POST" action="{{ route('admin.vendors.store') }}" class="inline-form">
            @csrf
            <input type="text" name="name" placeholder="Vendor name" required aria-label="Vendor name" value="{{ old('name') }}">
            <input type="text" name="contact_name" placeholder="Contact name" aria-label="Contact name">
            <input type="email" name="contact_email" placeholder="Contact email" aria-label="Contact email">
            <button type="submit" class="btn">Add vendor</button>
        </form>
        @error('name')<p class="error">{{ $message }}</p>@enderror
    </div>
@endsection
