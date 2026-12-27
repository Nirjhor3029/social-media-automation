<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MassDestroyUserRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class UsersController extends Controller
{
    public function index()
    {
        abort_if(Gate::denies('user_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $users = User::with(['roles'])->get();

        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        abort_if(Gate::denies('user_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $roles = Role::pluck('title', 'id');

        return view('admin.users.create', compact('roles'));
    }

    public function store(StoreUserRequest $request)
    {
        $user = User::create($request->only(['name', 'email', 'password', 'phone', 'user_name']));
        $user->roles()->sync($this->allowedRoleIds($request->input('roles', [])));

        return redirect()->route('admin.users.index');
    }

    public function edit(User $user)
    {
        abort_if(Gate::denies('user_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $this->abortIfNotAllowedToManage($user);

        $roles = Role::pluck('title', 'id');

        $user->load('roles');

        return view('admin.users.edit', compact('roles', 'user'));
    }

    public function update(UpdateUserRequest $request, User $user)
    {
        $this->abortIfNotAllowedToManage($user);

        $user->update($request->only(['name', 'email', 'password', 'phone', 'user_name']));
        $user->roles()->sync($this->allowedRoleIds($request->input('roles', [])));

        return redirect()->route('admin.users.index');
    }

    public function show(User $user)
    {
        abort_if(Gate::denies('user_show'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $user->load('roles', 'userCustomers', 'userMessageTemplates', 'userWhstappSubscribers');

        return view('admin.users.show', compact('user'));
    }

    public function destroy(User $user)
    {
        abort_if(Gate::denies('user_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $this->abortIfNotAllowedToManage($user);
        abort_if($user->id === auth()->id(), Response::HTTP_FORBIDDEN, 'You cannot delete your own account.');

        $user->delete();

        return back();
    }

    public function massDestroy(MassDestroyUserRequest $request)
    {
        $users = User::find(request('ids'));

        foreach ($users as $user) {
            if ($user->id === auth()->id()) {
                continue;
            }
            $this->abortIfNotAllowedToManage($user);
            $user->delete();
        }

        return response(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * Only an admin may hand out the admin role (role id 1).
     */
    private function allowedRoleIds(array $roleIds): array
    {
        if (auth()->user()->is_admin) {
            return $roleIds;
        }

        return array_values(array_filter($roleIds, fn ($id) => (int) $id !== 1));
    }

    /**
     * Non-admins must not edit or delete admin accounts.
     */
    private function abortIfNotAllowedToManage(User $user): void
    {
        abort_if(
            ! auth()->user()->is_admin && $user->is_admin,
            Response::HTTP_FORBIDDEN,
            '403 Forbidden'
        );
    }
}
