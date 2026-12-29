<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Team accounts and their permissions: the admin only, with the admin panel unlocked. Nobody changes their own role or
 * disables themselves, and the last admin stays (App\Models\User). Accounts are disabled, not deleted, so the histories
 * keep their names.
 */
class AccountController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => User::whereNotNull('role')->orderByRaw('disabled_at is not null')->orderBy('role')->orderBy('name')->get()
                ->map(fn (User $account): array => $this->row($account, $request->user())),
            'permissions' => collect(Permission::forStaff())->map(fn (Permission $permission): array => [
                'key' => $permission->value,
                'label' => $permission->label(),
                'needs' => $permission->needs()?->value,
            ]),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules() + ['password' => $this->passwordRules()]);
        $account = new User;
        $this->save($account, $data, $request->user());

        return $this->answer($account, $request, 201);
    }

    public function update(Request $request, User $account): JsonResponse
    {
        $this->teamOnly($account);
        $this->save($account, $request->validate($this->rules($account)), $request->user());

        return $this->answer($account, $request);
    }

    public function password(Request $request, User $account): JsonResponse
    {
        $this->teamOnly($account);
        $data = $request->validate(['password' => $this->passwordRules()]);
        $account->forceFill(['password' => $data['password']])->save();

        return $this->answer($account, $request);
    }

    public function disable(Request $request, User $account): JsonResponse
    {
        $this->teamOnly($account);

        if ($account->is($request->user())) {
            throw ValidationException::withMessages(['account' => __('admin.user.not_yourself')]);
        }

        DB::transaction(fn () => $account->forceFill(['disabled_at' => $account->disabled_at ?? now()])->save());

        return $this->answer($account, $request);
    }

    public function enable(Request $request, User $account): JsonResponse
    {
        $this->teamOnly($account);
        $account->forceFill(['disabled_at' => null])->save();

        return $this->answer($account, $request);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function save(User $account, array $data, User $admin): void
    {
        $role = UserRole::from($data['role']);

        if ($account->is($admin) && $role !== UserRole::Owner) {
            throw ValidationException::withMessages(['role' => __('admin.user.not_yourself')]);
        }

        DB::transaction(function () use ($account, $data, $role): void {
            $account->fill([
                'name' => trim($data['name']),
                'email' => mb_strtolower(trim($data['email'])),
                'role' => $role,
                'locale' => $data['locale'] ?? $account->locale ?? 'ar',
                // A new account, or an admin who becomes staff, starts with nothing but the switches sent
                'permissions' => $role === UserRole::Owner ? [] : ($data['permissions'] ?? $account->permissions ?? []),
            ]);

            if (isset($data['password'])) {
                $account->password = $data['password'];
            }

            $account->save();
        });
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function rules(?User $account = null): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($account)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'locale' => ['sometimes', Rule::in(['ar', 'en'])],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => [Rule::enum(Permission::class)],
        ];
    }

    /**
     * @return list<string>
     */
    private function passwordRules(): array
    {
        return ['required', 'string', 'min:12', 'max:255'];
    }

    private function teamOnly(User $account): void
    {
        abort_if($account->role === null, 404);
    }

    private function answer(User $account, Request $request, int $status = 200): JsonResponse
    {
        return response()->json(['data' => $this->row($account->refresh(), $request->user())], $status);
    }

    /**
     * @return array<string, mixed>
     */
    private function row(User $account, User $admin): array
    {
        return [
            'id' => $account->id,
            'name' => $account->name,
            'email' => $account->email,
            'role' => $account->role->value,
            'role_label' => $account->role->label(),
            'locale' => $account->locale,
            'permissions' => $account->role === UserRole::Owner ? array_column(Permission::cases(), 'value') : Permission::normalise($account->permissions ?? []),
            'disabled' => $account->disabled_at !== null,
            'is_me' => $account->is($admin),
            'is_last_admin' => $account->isLastOwner(),
        ];
    }
}
