
@extends('layouts.admin')

@section('title', 'Dashboard | SIKLUSKITA')

@section('page-title', 'Dashboard')

@section('main')

    {{-- Real-time Connection Status --}}
    <div class="mb-5 flex items-center gap-2 text-sm">

        <span id="realtime-dot"
            class="h-2.5 w-2.5 rounded-full bg-gray-400">
        </span>

        <span id="realtime-status" class="text-gray-500">
            Connecting...
        </span>

    </div>

    {{-- Welcome --}}
    <div class="mb-7">

        <h1 class="text-2xl font-bold text-[#005322] md:text-3xl">

            Welcome back, {{ auth()->user()->name }}!

        </h1>

        <p class="mt-2 text-sm text-gray-500">

            Monitor and manage SIKLUSKITA activities.

        </p>

    </div>

    {{-- Real-time Notification --}}
    <div id="admin-alert"
        role="status"
        class="mb-5 hidden rounded-lg border border-green-200 bg-green-100 p-4 text-green-800">
    </div>

    {{-- Statistics --}}
    @php

        $cards = [
            'total_users' => [
                'title' => 'Total Users',
                'value' => $statistics['total_users'],
                'color' => 'text-blue-600',
            ],

            'approved_users' => [
                'title' => 'Approved Users',
                'value' => $statistics['approved_users'],
                'color' => 'text-green-600',
            ],

            'pending_users' => [
                'title' => 'Pending Users',
                'value' => $statistics['pending_users'],
                'color' => 'text-amber-600',
            ],

            'rejected_users' => [
                'title' => 'Rejected Users',
                'value' => $statistics['rejected_users'],
                'color' => 'text-red-600',
            ],
        ];

    @endphp

    <div id="admin-statistics"
        data-url="{{ route('admin.statistics') }}"
        class="grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-6">

        @foreach ($cards as $key => $card)

            <div class="rounded-xl border border-gray-100 bg-white p-4 shadow-sm md:p-6">

                <p class="text-xs font-medium text-gray-500 md:text-sm">

                    {{ $card['title'] }}

                </p>

                <h2 id="{{ $key }}"
                    class="mt-3 text-2xl font-bold md:text-4xl {{ $card['color'] }}">

                    {{ number_format($card['value']) }}

                </h2>

            </div>

        @endforeach

    </div>

    {{-- Dashboard Information --}}
    <div class="mt-7 rounded-xl border border-gray-100 bg-white p-5 shadow-sm md:p-7">

        <h2 class="text-lg font-bold text-[#005322]">

            Management Overview

        </h2>

        <p class="mt-2 text-sm leading-relaxed text-gray-500">

            Manage users, website content, subscriptions,
            and payments from the SIKLUSKITA management dashboard.

        </p>

    </div>

@endsection
