<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Illuminate\View\View;

/**
 * GIA Super Admin manages every staff account: GIA admins, health clinic,
 * vendor managers and counter staff. Vendor managers cannot add staff.
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::with('vendor')
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->string('role')))
            ->when($request->filled('vendor'), fn ($q) => $q->where('vendor_id', $request->integer('vendor')))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.$request->string('q').'%')->orWhere('email', 'like', '%'.$request->string('q').'%')))
            ->when(! $request->boolean('inactive'), fn ($q) => $q->where('is_active', true))
            ->orderBy('role')->orderBy('name')
            ->get();

        $all = User::all(['id', 'role', 'is_active', 'last_login_at', 'vendor_id', 'must_change_password']);
        $active = $all->where('is_active', true);
        $today = now(config('app.timezone'))->startOfDay()->utc();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => Role::cases(),
            'vendors' => Vendor::orderBy('name')->get(),
            'stats' => [
                'total' => $active->count(),
                'byRole' => collect(Role::cases())->mapWithKeys(fn ($r) => [$r->value => $active->where('role', $r)->count()]),
                'today' => $active->filter(fn ($u) => $u->last_login_at && $u->last_login_at->gte($today))->count(),
                'never' => $active->whereNull('last_login_at')->count(),
                'temporary' => $active->where('must_change_password', true)->count(),
                'deactivated' => $all->where('is_active', false)->count(),
            ],
        ]);
    }

    /** ?vendor=ID (from the Vendors page) limits the form to that vendor's managers and counter staff. */
    public function create(Request $request): View
    {
        $vendor = $request->filled('vendor') ? Vendor::where('is_active', true)->find($request->integer('vendor')) : null;

        return view('admin.users.form', [
            'user' => new User(['role' => $vendor ? Role::VendorManager : Role::CounterStaff, 'is_active' => true, 'vendor_id' => $vendor?->id]),
            'roles' => $vendor ? array_values(array_filter(Role::cases(), fn (Role $r) => $r->isVendorRole())) : Role::cases(),
            'vendors' => Vendor::where('is_active', true)->orderBy('name')->get(),
            'forVendor' => $vendor,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $role = Role::from($data['role']);
        $temporary = null;

        $user = new User([
            'name' => $data['name'],
            'role' => $role,
            'vendor_id' => $role->isVendorRole() ? $data['vendor_id'] : null,
            'is_active' => true,
        ]);

        if ($role->usesPin()) {
            $user->pin = $data['pin'];
        } else {
            $temporary = User::temporaryPassword();
            $user->email = strtolower($data['email']);
            $user->password = $temporary;
            $user->must_change_password = true;
        }

        $user->save();
        AuditLog::record('user.created', $user, ['role' => $role->value, 'vendor_id' => $user->vendor_id]);

        return redirect()->route('admin.users.index')
            ->with('status', "{$user->name} added as {$role->label()}.")
            ->with('temporary_password', $temporary ? ['email' => $user->email, 'password' => $temporary] : null);
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', [
            'user' => $user,
            'roles' => Role::cases(),
            'vendors' => Vendor::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);
        $role = Role::from($data['role']);

        if ($user->is($request->user()) && ($role !== $user->role || ! $data['is_active'])) {
            return back()->withInput()->withErrors(['role' => 'You cannot change your own role or deactivate yourself.']);
        }

        if ($this->wouldRemoveLastAdmin($user, $role, (bool) $data['is_active'])) {
            return back()->withInput()->withErrors(['role' => 'There must always be at least one active GIA Super Admin.']);
        }

        if ($role->usesPin() !== $user->role->usesPin()) {
            return back()->withInput()->withErrors(['role' => 'Counter staff and email-based staff are different kinds of account. Deactivate this one and add a new one instead.']);
        }

        $before = $user->only(['name', 'email', 'vendor_id', 'is_active']) + ['role' => $user->role->value];

        $user->fill([
            'name' => $data['name'],
            'role' => $role,
            'vendor_id' => $role->isVendorRole() ? $data['vendor_id'] : null,
            'is_active' => (bool) $data['is_active'],
        ]);

        if (! $role->usesPin()) {
            $user->email = strtolower($data['email']);
        } elseif (! empty($data['pin'])) {
            $user->pin = $data['pin'];
        }

        $user->save();

        $after = $user->only(['name', 'email', 'vendor_id', 'is_active']) + ['role' => $user->role->value];
        AuditLog::record('user.updated', $user, array_filter(
            ['before' => array_diff_assoc($before, $after), 'after' => array_diff_assoc($after, $before)]
        ) + (! empty($data['pin']) ? ['pin' => 'changed'] : []));

        return redirect()->route('admin.users.index')->with('status', "{$user->name} updated.");
    }

    /** Issue a new temporary password; the user must change it at next sign-in. */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        abort_if($user->role->usesPin(), 422, 'Counter staff use a PIN. Edit the user to set a new PIN.');
        abort_if($user->is($request->user()), 422, 'Use "Change password" for your own account.');

        $temporary = User::temporaryPassword();
        $user->forceFill(['password' => $temporary, 'must_change_password' => true])->save();

        AuditLog::record('user.password_reset', $user);

        return redirect()->route('admin.users.index')
            ->with('status', "New temporary password issued for {$user->name}.")
            ->with('temporary_password', ['email' => $user->email, 'password' => $temporary]);
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $role = Role::tryFrom((string) $request->input('role'));
        $isPin = $role?->usesPin() ?? false;

        $validator = validator($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'role' => ['required', Rule::enum(Role::class)],
            'email' => [Rule::requiredIf(! $isPin), 'nullable', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($user?->id)],
            'vendor_id' => [Rule::requiredIf($role?->isVendorRole() ?? false), 'nullable', 'integer', 'exists:vendors,id'],
            'pin' => [Rule::requiredIf($isPin && ! $user), 'nullable', 'digits:4', 'confirmed'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'pin.digits' => 'The PIN must be exactly 4 digits.',
            'vendor_id.required' => 'Choose which vendor this person works for.',
        ]);

        $validator->after(function (Validator $v) use ($request) {
            if (in_array($request->input('pin'), ['0000', '1111', '1234', '2222', '4321', '9999'], true)
                && app()->isProduction()) {
                $v->errors()->add('pin', 'Choose a less obvious PIN.');
            }
        });

        $data = $validator->validate();
        $data['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : ($user?->is_active ?? true);

        return $data;
    }

    private function wouldRemoveLastAdmin(User $user, Role $newRole, bool $active): bool
    {
        if ($user->role !== Role::SuperAdmin || ($newRole === Role::SuperAdmin && $active)) {
            return false;
        }

        return ! User::where('role', Role::SuperAdmin)->where('is_active', true)->whereKeyNot($user->id)->exists();
    }
}
