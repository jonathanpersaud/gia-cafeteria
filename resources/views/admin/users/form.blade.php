@extends('layouts.app')
@section('title', $user->exists ? 'Edit '.$user->name : (($forVendor ?? null) ? 'Add user to '.$forVendor->name : 'Add user'))
@if ($forVendor ?? null)@section('subtitle', 'A vendor manager runs top-ups, holds and cash-up; counter staff serve students with a PIN.')@endif
@section('content')
    <p><a href="{{ route('admin.users.index') }}">← Users</a></p>

    <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="panel form narrow" id="user-form">
        @csrf
        @if ($user->exists) @method('PUT') @endif

        @error('role')<p class="notice notice--error">{{ $message }}</p>@enderror

        <label>Full name
            <input type="text" name="name" value="{{ old('name', $user->name) }}" required maxlength="255">
        </label>
        @error('name')<p class="error">{{ $message }}</p>@enderror

        <label>Role
            <select name="role" id="role" required>
                @foreach ($roles as $r)
                    <option value="{{ $r->value }}" data-pin="{{ $r->usesPin() ? 1 : 0 }}" data-vendor="{{ $r->isVendorRole() ? 1 : 0 }}"
                        @selected(old('role', $user->role?->value) === $r->value)>{{ $r->label() }}</option>
                @endforeach
            </select>
        </label>

        <div data-show="vendor">
            <label>Vendor
                <select name="vendor_id">
                    <option value="">Choose…</option>
                    @foreach ($vendors as $v)
                        <option value="{{ $v->id }}" @selected((string) old('vendor_id', $user->vendor_id) === (string) $v->id)>{{ $v->name }}</option>
                    @endforeach
                </select>
            </label>
            @error('vendor_id')<p class="error">{{ $message }}</p>@enderror
        </div>

        <div data-show="email">
            <label>Work email
                <input type="email" name="email" value="{{ old('email', $user->email) }}" maxlength="255" autocomplete="off">
            </label>
            @error('email')<p class="error">{{ $message }}</p>@enderror
            @unless ($user->exists)
                <p class="muted small">A temporary password is created and shown to you once. They choose their own at first sign-in.</p>
            @endunless
        </div>

        <div data-show="pin">
            <div class="form-row">
                <label>{{ $user->exists ? 'New 4-digit PIN (leave blank to keep)' : '4-digit PIN' }}
                    <input type="password" name="pin" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="new-password">
                </label>
                <label>Confirm PIN
                    <input type="password" name="pin_confirmation" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="new-password">
                </label>
            </div>
            @error('pin')<p class="error">{{ $message }}</p>@enderror
        </div>

        @if ($user->exists)
            <input type="hidden" name="is_active" value="0">
            <label class="checkbox"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))> Active (untick to stop this person signing in)</label>
        @endif

        <button type="submit" class="btn btn--primary">{{ $user->exists ? 'Save changes' : 'Add user' }}</button>
    </form>

    <script>
        // Show only the fields that apply to the chosen role.
        (function () {
            const role = document.getElementById('role');
            const sync = () => {
                const opt = role.options[role.selectedIndex];
                const pin = opt.dataset.pin === '1', vendor = opt.dataset.vendor === '1';
                document.querySelector('[data-show=pin]').hidden = !pin;
                document.querySelector('[data-show=email]').hidden = pin;
                document.querySelector('[data-show=vendor]').hidden = !vendor;
            };
            role.addEventListener('change', sync);
            sync();
        })();
    </script>
@endsection
