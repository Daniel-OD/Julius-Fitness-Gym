<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\UserStoreRequest;
use App\Http\Requests\Api\V1\UserUpdateRequest;
use App\Http\Resources\V1\UserResource;
use App\Models\User;
use App\Services\Api\QueryFilters;
use App\Services\Users\RoleAssignmentGuard;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Spatie\Permission\Models\Role;

/**
 * Users CRUD endpoints.
 */
class UsersController extends ApiController
{
    private const string RESOURCE_KEY = 'users';

    /**
     * Display a listing of users.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->requirePermission($request, 'ViewAny:User');

        $query = User::query()->with('roles');

        QueryFilters::applyIndexFilters($query, $request, self::RESOURCE_KEY);

        $perPage = QueryFilters::perPage($request->query('per_page'));

        return UserResource::collection($query->paginate($perPage));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(UserStoreRequest $request): UserResource
    {
        $this->requirePermission($request, 'Create:User');

        $data = $request->validated();
        $roleIds = $data['role_ids'] ?? null;
        unset($data['role_ids']);
        $roles = $this->assignableRoles($request, $roleIds);

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->storePublicly('images', 'public');
        }

        $user = User::create($data);

        if (is_array($roleIds) && $roleIds !== []) {
            $user->syncRoles($roles);
        }

        $user->load('roles');

        return new UserResource($user);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, User $user): UserResource
    {
        $this->requirePermission($request, 'View:User');

        $user->load('roles');

        return new UserResource($user);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UserUpdateRequest $request, User $user): UserResource
    {
        $this->requirePermission($request, 'Update:User');
        $this->requireManageable($request, $user);

        $data = $request->validated();
        $roleIds = $data['role_ids'] ?? null;
        unset($data['role_ids']);
        $roles = $this->assignableRoles($request, $roleIds);

        if (array_key_exists('password', $data) && blank($data['password'])) {
            unset($data['password']);
        }

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->storePublicly('images', 'public');
        }

        $user->update($data);

        if (is_array($roleIds)) {
            $user->syncRoles($roles);
        }

        $user->load('roles');

        return new UserResource($user);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, User $user): Response
    {
        $this->requireManageable($request, $user);

        return $this->deleteModel($request, 'Delete:User', $user);
    }

    /**
     * Restore a soft deleted user.
     */
    public function restore(Request $request, int $user): UserResource
    {
        $this->requireManageable($request, User::withTrashed()->findOrFail($user));

        $record = $this->restoreSoftDeleted($request, 'RestoreAny:User', User::class, $user);
        $record->load('roles');

        return new UserResource($record->refresh());
    }

    /**
     * Permanently delete a user.
     */
    public function forceDelete(Request $request, int $user): Response
    {
        $this->requireManageable($request, User::withTrashed()->findOrFail($user));

        $this->forceDeleteSoftDeleted($request, 'ForceDeleteAny:User', User::class, $user);

        return $this->noContent();
    }

    private function requireManageable(Request $request, User $target): void
    {
        abort_unless(app(RoleAssignmentGuard::class)->canManage($this->currentUser($request), $target), 403);
    }

    /**
     * Resolve the requested roles, refusing any the current user may not grant.
     *
     * @return Collection<int, Role>
     */
    private function assignableRoles(Request $request, mixed $roleIds): Collection
    {
        $roles = Role::query()->with('permissions')->whereIn('id', is_array($roleIds) ? $roleIds : [])->get();

        abort_unless(app(RoleAssignmentGuard::class)->canAssign($this->currentUser($request), $roles), 403);

        return $roles;
    }
}
