<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserManagementService
{
    /**
     * @param  array{search?: ?string, role?: ?string, is_active?: mixed}  $filters
     */
    public function listManagedUsers(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return User::query()
            ->whereIn('role', [UserRole::Customer->value, UserRole::Staff->value])
            ->withCount('bookings')
            ->when(! empty($filters['search']), function (Builder $query) use ($filters): void {
                $term = '%'.trim((string) $filters['search']).'%';
                $query->where(function (Builder $sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('phone', 'like', $term);
                });
            })
            ->when(! empty($filters['role']), function (Builder $query) use ($filters): void {
                $query->where('role', (string) $filters['role']);
            })
            ->when(isset($filters['is_active']) && $filters['is_active'] !== '' && $filters['is_active'] !== null, function (Builder $query) use ($filters): void {
                $query->where('is_active', (bool) ((int) $filters['is_active']));
            })
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): User
    {
        return User::query()->create([
            'name' => trim((string) $data['name']),
            'email' => strtolower(trim((string) $data['email'])),
            'password' => $data['password'],
            'role' => UserRole::from((string) $data['role']),
            'phone' => isset($data['phone']) && trim((string) $data['phone']) !== '' ? trim((string) $data['phone']) : null,
            'address' => isset($data['address']) && trim((string) $data['address']) !== '' ? trim((string) $data['address']) : null,
            'id_card_number' => isset($data['id_card_number']) && trim((string) $data['id_card_number']) !== '' ? trim((string) $data['id_card_number']) : null,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'email_verified_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function update(User $target, array $data): User
    {
        if ($target->isAdmin()) {
            throw ValidationException::withMessages([
                'user' => 'Akun administrator tidak dapat diubah dari modul manajemen customer/petugas.',
            ]);
        }

        $payload = [
            'name' => trim((string) $data['name']),
            'email' => strtolower(trim((string) $data['email'])),
            'role' => UserRole::from((string) $data['role']),
            'phone' => isset($data['phone']) && trim((string) $data['phone']) !== '' ? trim((string) $data['phone']) : null,
            'address' => isset($data['address']) && trim((string) $data['address']) !== '' ? trim((string) $data['address']) : null,
            'id_card_number' => isset($data['id_card_number']) && trim((string) $data['id_card_number']) !== '' ? trim((string) $data['id_card_number']) : null,
            'is_active' => (bool) ($data['is_active'] ?? false),
        ];

        if (! empty($data['password'])) {
            $payload['password'] = $data['password'];
        }

        $target->update($payload);

        if (! $payload['is_active']) {
            $this->terminateUserSessions($target);
        }

        return $target->refresh();
    }

    /**
     * @throws ValidationException
     */
    public function toggleActiveStatus(User $target, User $actor): User
    {
        if ($target->isAdmin() || $target->id === $actor->id) {
            throw ValidationException::withMessages([
                'user' => 'Status akun administrator tidak dapat dinonaktifkan.',
            ]);
        }

        $target->update([
            'is_active' => ! $target->is_active,
        ]);

        if (! $target->is_active) {
            $this->terminateUserSessions($target);
        }

        return $target->refresh();
    }

    private function terminateUserSessions(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::table((string) config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->delete();
        }
    }
}
