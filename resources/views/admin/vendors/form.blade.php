@extends('layouts.app')
@section('title', $vendor->exists ? 'Edit '.$vendor->name : 'Add vendor')
@section('content')
    <form method="POST" action="{{ $vendor->exists ? route('admin.vendors.update', $vendor) : route('admin.vendors.store') }}" class="card grid" style="gap:12px">
        @csrf
        @if ($vendor->exists) @method('PUT') @endif
        <label class="f">Business name<input class="i" name="name" value="{{ old('name', $vendor->name) }}" required maxlength="255"></label>
        @error('name')<p class="ferr">{{ $message }}</p>@enderror
        <div class="grid g2" style="gap:12px">
            <label class="f">Contact person<input class="i" name="contact_name" value="{{ old('contact_name', $vendor->contact_name) }}" required maxlength="255"></label>
            <label class="f">Phone number<input class="i" name="contact_phone" value="{{ old('contact_phone', $vendor->contact_phone) }}" required placeholder="+592 600 0000"></label>
        </div>
        @error('contact_name')<p class="ferr">{{ $message }}</p>@enderror
        @error('contact_phone')<p class="ferr">{{ $message }}</p>@enderror
        <div class="grid g2" style="gap:12px">
            <label class="f">Email address<input class="i" type="email" name="contact_email" value="{{ old('contact_email', $vendor->contact_email) }}" required maxlength="255"></label>
            <label class="f">Date started<input class="i" type="date" name="started_on" value="{{ old('started_on', $vendor->started_on?->format('Y-m-d')) }}" required max="{{ now()->format('Y-m-d') }}"></label>
        </div>
        @error('contact_email')<p class="ferr">{{ $message }}</p>@enderror
        @error('started_on')<p class="ferr">{{ $message }}</p>@enderror
        <label class="f">Physical address<textarea class="i" name="address" rows="2" required maxlength="500">{{ old('address', $vendor->address) }}</textarea></label>
        @error('address')<p class="ferr">{{ $message }}</p>@enderror
        @if ($vendor->exists)
            <label class="row small"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $vendor->is_active))> Active (its staff can sign in and sell)</label>
        @endif
        <div class="row" style="justify-content:flex-end">
            <a href="{{ route('admin.vendors.index') }}" class="btn">Cancel</a>
            <button type="submit" class="btn pri">{{ $vendor->exists ? 'Save vendor' : 'Add vendor' }}</button>
        </div>
    </form>
@endsection
