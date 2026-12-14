<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly UserManagementService $userManagementService
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['search', 'role', 'is_active']);
        $users = $this->userManagementService->listManagedUsers($filters);
        $roles = [UserRole::Customer, UserRole::Staff];

        return view('admin.users.index', compact('users', 'roles', 'filters'));
    }

    public function create(): View
    {
        $roles = [UserRole::Staff, UserRole::Customer];

        return view('admin.users.create', compact('roles'));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = $this->userManagementService->create($request->validated());

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Akun '.$user->role->label().' ('.$user->name.') berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        abort_if($user->isAdmin(), 403, 'Akun administrator tidak dapat diubah di halaman ini.');

        $roles = [UserRole::Staff, UserRole::Customer];

        return view('admin.users.edit', compact('user', 'roles'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        try {
            $this->userManagementService->update($user, $request->validated());
        } catch (ValidationException $exception) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', collect($exception->errors())->flatten()->first() ?? 'Gagal memperbarui akun.');
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Data pengguna '.$user->name.' berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        try {
            $updated = $this->userManagementService->toggleActiveStatus($user, $request->user());
        } catch (ValidationException $exception) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', collect($exception->errors())->flatten()->first() ?? 'Gagal mengubah status akun.');
        }

        $label = $updated->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Akun '.$updated->name.' berhasil '.$label.'.');
    }
}
