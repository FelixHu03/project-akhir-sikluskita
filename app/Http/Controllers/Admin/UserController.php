<?php

namespace App\Http\Controllers\Admin;

use App\Events\AccountStatusUpdated;
use App\Events\UserStatisticsUpdated;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\AccountStatusNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    // Menampilkan daftar pengguna
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $query = User::query();

        // Admin hanya dapat melihat akun User biasa
        if ($request->user()->role !== 'super_admin') {
            $query->where('role', 'user');
        }

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:pending,approved,rejected'],
        ]);

        // Search
        if (! empty($filters['search'])) {

            $search = $filters['search'];

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Filter status
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $users = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return response()->view('admin.users.index', compact('users'))
            ->header('Cache-Control', 'no-store');
    }

    // Edit informasi pribadi
    public function update(Request $request, User $user): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $user);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => [
                'required',
                'string',
                'max:20',
                'regex:/^(\+62|62|0)[0-9]{8,13}$/',
            ],
            'address' => ['required', 'string', 'max:255'],
        ]);

        $this->mutateUser($user, 'update', $validated);

        return $this->respond($request, 'User information updated successfully.');
    }

    // Approve Account
    public function approve(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $this->mutateUser($user, 'approve', [
            'status' => 'approved',
            'verified_at' => now(),
            'verified_by' => $request->user()->id,
            'rejection_reason' => null,
        ]);

        return $this->respond($request, 'Account approved successfully.');
    }

    // Reject Account
    public function reject(Request $request, User $user): JsonResponse|RedirectResponse
    {
        Gate::authorize('reject', $user);

        $validated = $request->validate([
            'rejection_reason' => [
                'required',
                'string',
                'max:1000',
            ],
        ]);

        $this->mutateUser($user, 'reject', [
            'status' => 'rejected',
            'verified_at' => now(),
            'verified_by' => $request->user()->id,
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        return $this->respond($request, 'Account rejected successfully.');
    }

    // Change Role - Super Admin Only
    public function changeRole(Request $request, User $user): JsonResponse|RedirectResponse
    {
        Gate::authorize('changeRole', $user);

        $validated = $request->validate([
            'role' => ['required', 'in:user,admin'],
        ]);

        $this->mutateUser($user, 'changeRole', [
            'role' => $validated['role'],
        ]);

        return $this->respond($request, 'User role updated successfully.');
    }

    private function respond(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return back()->with('success', $message);
    }

    /** @param array<string, mixed> $attributes */
    // Menyimpan perubahan dengan pemeriksaan Policy

    private function mutateUser(
        User $user,
        string $ability,
        array $attributes
    ): void {

        DB::transaction(function () use (
            $user,
            $ability,
            $attributes
        ) {

            $record = User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);

            // Pemeriksaan hak akses
            Gate::authorize($ability, $record);

            // Menyimpan perubahan data
            foreach ($attributes as $key => $value) {

                $record->{$key} = $value;
            }

            $record->save();

            // Simpan notifikasi jika akun di-approve atau di-reject
            if (in_array($ability, ['approve', 'reject'], true)) {

                $record->notify(
                    new AccountStatusNotification(
                        $record->status,
                        $record->rejection_reason
                    )
                );
            }
        });

        // Memperbarui statistik Admin
        rescue(function () {

            UserStatisticsUpdated::dispatch();
        });

        // Mengirim event real-time kepada User
        if (in_array($ability, ['approve', 'reject'], true)) {

            rescue(function () use ($user) {

                AccountStatusUpdated::dispatch($user->id);
            });
        }
    }
}
