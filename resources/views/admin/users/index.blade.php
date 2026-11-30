@extends('layouts.admin')

@section('title', 'Users | SIKLUSKITA')

@section('page-title', 'User Management')

@section('main')

    <div class="mb-6">

        <h1 class="text-2xl font-bold text-[#005322] md:text-3xl">
            User Management
        </h1>

        <p class="mt-2 text-sm text-gray-500">
            Manage user information and account approval.
        </p>

    </div>

    <p id="users-realtime-status" role="status" class="mb-4 text-xs text-gray-500">Menghubungkan pembaruan otomatis...</p>
    <p id="users-feedback" role="status" class="mb-4 text-sm text-green-800"></p>

    {{-- Validation Errors --}}
    @if ($errors->any())
        <div class="mb-5 rounded-lg bg-red-50 p-4 text-sm text-red-700">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    {{-- Search and Filter --}}
    <form method="GET" action="{{ route('admin.users.index') }}" class="mb-5 flex flex-wrap gap-3">

        <input type="search" name="search" value="{{ request('search') }}" placeholder="Search users..."
            class="min-w-0 flex-1 rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm">

        <select name="status" class="rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm">

            <option value="">All Status</option>

            @foreach (['pending', 'approved', 'rejected'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>
                    {{ ucfirst($status) }}
                </option>
            @endforeach

        </select>

        <button type="submit" class="rounded-lg bg-[#005322] px-5 py-2.5 text-sm font-semibold text-white">
            Search
        </button>

        <a href="{{ route('admin.users.index') }}" class="rounded-lg border border-gray-200 bg-white px-5 py-2.5 text-sm">
            Reset
        </a>

    </form>

    {{-- User Table --}}
    {{-- Real-time Update Information --}}
    <div id="users-update-notice" role="status"
        class="mb-4 hidden rounded-lg border border-green-200
    bg-green-50 p-3 text-sm text-green-700">

        New user data is available.
        Close the current dialog to update the user list.

    </div>

    {{-- Real-time Container --}}
    <div id="admin-users-content">

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

            <div class="overflow-x-auto">

                <table class="w-full whitespace-nowrap text-left text-sm">

                    <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                        <tr>
                            <th class="px-5 py-4">ID</th>
                            <th class="px-5 py-4">Name</th>
                            <th class="px-5 py-4">Email</th>
                            <th class="px-5 py-4">Phone</th>
                            <th class="px-5 py-4">Role</th>
                            <th class="px-5 py-4">Status</th>
                            <th class="px-5 py-4">Actions</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">

                        @forelse ($users as $user)
                            <tr class="transition hover:bg-gray-50">

                                <td class="px-5 py-4">
                                    {{ $user->id }}
                                </td>

                                <td class="px-5 py-4 font-medium">
                                    {{ $user->name }}
                                    @if ($user->account_type === 'business')
                                        <p class="mt-1 text-xs font-normal text-green-700">
                                            Bisnis &middot; {{ $user->company_name }}
                                        </p>
                                    @endif
                                </td>

                                <td class="px-5 py-4">
                                    {{ $user->email }}
                                </td>

                                <td class="px-5 py-4">
                                    {{ $user->phone ?? '-' }}
                                </td>

                                <td class="px-5 py-4">

                                    <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium">

                                        {{ ucwords(str_replace('_', ' ', $user->role)) }}

                                    </span>

                                </td>

                                <td class="px-5 py-4">

                                    <span
                                        class="rounded-full px-3 py-1 text-xs font-semibold
                                    {{ match ($user->status) {
                                        'approved' => 'bg-green-100 text-green-700',
                                        'pending' => 'bg-yellow-100 text-yellow-700',
                                        'rejected' => 'bg-red-100 text-red-700',
                                        default => 'bg-gray-100 text-gray-700',
                                    } }}">

                                        {{ ucfirst($user->status) }}

                                    </span>

                                </td>

                                <td class="px-5 py-4">

                                    <button type="button"
                                        onclick="document.getElementById('user-modal-{{ $user->id }}').showModal()"
                                        class="rounded-lg bg-green-50 px-3 py-2 font-medium text-green-700 hover:bg-green-100">

                                        Manage

                                    </button>

                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-gray-500">
                                    No users found.
                                </td>
                            </tr>
                        @endforelse

                    </tbody>

                </table>

            </div>

            {{-- Pagination --}}
            <div class="border-t border-gray-100 p-4">
                {{ $users->links() }}
            </div>

        </div>

        {{-- User Management Modals --}}
        @foreach ($users as $user)
            <dialog id="user-modal-{{ $user->id }}"
                class="fixed inset-0 m-auto max-h-[90vh] w-[92%] max-w-xl overflow-y-auto rounded-xl bg-white p-6 text-gray-800 shadow-xl backdrop:bg-black/50">

                <div class="mb-5 flex items-center justify-between">

                    <h2 class="text-xl font-bold text-[#005322]">
                        Manage {{ $user->name }}
                    </h2>

                    <form method="dialog">
                        <button class="text-2xl text-gray-500 hover:text-red-600">
                            &times;
                        </button>
                    </form>

                </div>

                {{-- User Details --}}
                <div class="mb-5 space-y-2 rounded-lg bg-gray-50 p-4 text-sm">

                    <p>Name: {{ $user->name }}</p>
                    <p>Jenis akun: {{ $user->account_type === 'business' ? 'Bisnis' : 'Pribadi' }}</p>
                    @if ($user->account_type === 'business')
                        <p>Perusahaan: {{ $user->company_name }}</p>
                    @endif
                    <p>Email: {{ $user->email }}</p>
                    <p>Phone: {{ $user->phone ?? '-' }}</p>
                    <p>Address: {{ $user->address ?? '-' }}</p>
                    <p>Role: {{ $user->role }}</p>
                    <p>Status: {{ ucfirst($user->status) }}</p>

                    @if ($user->rejection_reason)
                        <p>Rejection Reason: {{ $user->rejection_reason }}</p>
                    @endif

                </div>

                {{-- Edit Personal Information --}}
                @can('update', $user)
                    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-4">

                        @csrf
                        @method('PUT')

                        <h3 class="font-bold text-[#005322]">
                            Personal Information
                        </h3>

                        <div>
                            <label class="mb-1 block text-sm font-medium">
                                Full Name
                            </label>

                            <input type="text" name="name" value="{{ $user->name }}" required
                                class="w-full rounded-lg border border-gray-200 px-3 py-2">
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium">
                                Phone Number
                            </label>

                            <input type="tel" name="phone" value="{{ $user->phone }}" required
                                class="w-full rounded-lg border border-gray-200 px-3 py-2">
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium">
                                Address
                            </label>

                            <textarea name="address" rows="3" required class="w-full rounded-lg border border-gray-200 px-3 py-2">{{ $user->address }}</textarea>
                        </div>

                        <p data-form-feedback role="status" class="text-sm"></p>
                        <button type="submit" class="rounded-lg bg-[#005322] px-4 py-2 text-sm font-semibold text-white">

                            Save Changes

                        </button>

                    </form>
                @endcan

                {{-- Approve Account --}}
                @can('approve', $user)
                    <form method="POST" action="{{ route('admin.users.approve', $user) }}" data-confirm-account="approve"
                        data-user-name="{{ $user->name }}" class="mt-5 border-t border-gray-200 pt-5">
                        @csrf
                        @method('PATCH')

                        <p data-form-feedback role="status" class="mb-3 text-sm"></p>
                        <button type="submit"
                            class="w-full rounded-lg bg-green-600 px-4 py-2.5 font-semibold text-white hover:bg-green-700">

                            Approve Account

                        </button>

                    </form>
                @endcan

                {{-- Reject Account --}}
                @can('reject', $user)
                    <form method="POST" action="{{ route('admin.users.reject', $user) }}" data-confirm-account="reject"
                        data-user-name="{{ $user->name }}" class="mt-4 space-y-3">
                        @csrf
                        @method('PATCH')

                        <textarea name="rejection_reason" placeholder="Enter rejection reason..." required maxlength="1000" rows="3"
                            class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm"></textarea>

                        <p data-form-feedback role="status" class="text-sm"></p>
                        <button type="submit"
                            class="w-full rounded-lg bg-red-600 px-4 py-2.5 font-semibold text-white hover:bg-red-700">

                            Reject Account

                        </button>

                    </form>
                @endcan

                {{-- Change Role - Super Admin Only --}}
                @can('changeRole', $user)
                    <form method="POST" action="{{ route('admin.users.role', $user) }}"
                        class="mt-5 space-y-3 border-t border-gray-200 pt-5">

                        @csrf
                        @method('PATCH')

                        <label class="block font-semibold text-[#005322]">
                            Change Role
                        </label>

                        <select name="role" required class="w-full rounded-lg border border-gray-200 px-3 py-2">

                            <option value="user" @selected($user->role === 'user')>
                                User
                            </option>

                            <option value="admin" @selected($user->role === 'admin')>
                                Admin
                            </option>

                        </select>

                        <p data-form-feedback role="status" class="mb-3 text-sm"></p>
                        <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white">

                            Save Role

                        </button>

                    </form>
                @endcan

            </dialog>
        @endforeach
    </div>
    @include('admin.components.confirm-account')
@endsection
