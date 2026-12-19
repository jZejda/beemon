<?php

namespace App\Http\Controllers\Tenant;

use App\Actions\Tenants\InviteMember;
use App\Enums\TenantPermission;
use App\Enums\TenantRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\TenantManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MemberController extends Controller
{
    public function __construct(private readonly TenantManager $tenants) {}

    public function index(Request $request): Response
    {
        Gate::authorize(TenantPermission::MembersView->value);

        $members = $this->tenants->get()->users()->orderBy('name')->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->getRoleNames()->first(),
            ]);

        return Inertia::render('members/index', [
            'members' => $members,
            'roles' => collect(TenantRole::cases())->map(fn (TenantRole $r) => [
                'value' => $r->value,
                'label' => $r->label(),
            ]),
        ]);
    }

    public function store(Request $request, InviteMember $invite): RedirectResponse
    {
        Gate::authorize(TenantPermission::MembersManage->value);

        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
            'name' => ['nullable', 'string', 'max:255'],
            'role' => ['required', Rule::enum(TenantRole::class)],
        ]);

        $invite->handle($this->tenants->get(), $data['email'], TenantRole::from($data['role']), $data['name'] ?? null);

        return back();
    }

    public function update(Request $request, User $user, InviteMember $invite): RedirectResponse
    {
        Gate::authorize(TenantPermission::MembersManage->value);
        $this->ensureMember($user);

        $data = $request->validate(['role' => ['required', Rule::enum(TenantRole::class)]]);
        $role = TenantRole::from($data['role']);

        if ($role !== TenantRole::Owner && $this->isLastOwner($user)) {
            return back()->withErrors(['role' => 'Včelařství musí mít aspoň jednoho vlastníka.']);
        }

        $invite->assignRole($this->tenants->get(), $user, $role);

        return back();
    }

    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize(TenantPermission::MembersManage->value);
        $this->ensureMember($user);

        if ($this->isLastOwner($user)) {
            return back()->withErrors(['member' => 'Posledního vlastníka nelze odebrat.']);
        }

        $user->syncRoles([]);
        $this->tenants->get()->users()->detach($user->id);

        return back();
    }

    private function ensureMember(User $user): void
    {
        abort_unless($this->tenants->get()->users()->whereKey($user->id)->exists(), 404);
    }

    private function isLastOwner(User $user): bool
    {
        $owners = $this->tenants->get()->users()->role(TenantRole::Owner->value)->pluck('users.id');

        return $owners->count() === 1 && $owners->first() === $user->id;
    }
}
