@extends('layouts.admin')
@section('title', 'Audit Perusahaan | SIKLUSKITA')
@section('page-title', 'Audit Perusahaan')
@section('main')
    <section data-content-manager data-private-channel data-channel="admin.company-requests" data-event=".company-requests.updated">
        <h1 class="text-2xl font-bold text-[#005322]">Audit aktivitas perusahaan</h1>
        <p class="mt-3 text-sm leading-6 text-gray-500">Hanya super admin. Snapshot nama, email, role, dan perusahaan dipertahankan sesuai waktu tindakan. Log tidak dapat diedit atau dihapus melalui aplikasi.</p>
        @include('components.realtime-feedback')
        <form action="{{ route('admin.company-activities.index') }}" method="GET" class="my-5 flex gap-3">
            <label for="audit-search" class="sr-only">Cari perusahaan atau admin</label>
            <input id="audit-search" name="search" maxlength="255" value="{{ request('search') }}" placeholder="Cari perusahaan, nama atau email admin" class="w-full max-w-lg rounded-lg border border-gray-200 px-4 py-3">
            <button class="rounded-lg bg-green-800 px-5 py-3 text-sm font-semibold text-white">Cari</button>
        </form>
        <div id="company-audit-list" data-manager-fragment class="space-y-4">
            @forelse ($activities as $activity)
                <article class="rounded-xl border border-gray-200 bg-white p-5 text-sm">
                    <h2 class="font-bold text-green-900">{{ $activity->actionLabel() }} — {{ $activity->company_name }}</h2>
                    <p class="mt-2 break-words">{{ $activity->actor_name }} · {{ $activity->actor_email }} · {{ $activity->actor_role }} · ID akun {{ $activity->actor_id }}</p>
                    <p class="mt-2 text-xs text-gray-500">{{ $activity->created_at->format('d M Y H:i:s') }} ({{ config('app.timezone') }}) · ID perusahaan {{ $activity->company_user_id }} · Log #{{ $activity->id }}</p>
                    @if ($activity->companyRequest)<a href="{{ route('admin.company-requests.show', $activity->companyRequest) }}" class="mt-3 inline-block font-semibold text-green-800 underline">{{ $activity->companyRequest->reference }}</a>@endif
                    @if ($activity->payment)<a href="{{ route('payments.show', $activity->payment) }}" class="mt-3 inline-block font-semibold text-green-800 underline">{{ $activity->payment->reference }}</a>@endif
                    <dl class="mt-4 space-y-1 break-words text-xs text-gray-600">
                        @foreach ($activity->details as $key => $value)
                            <div><dt class="inline font-semibold">{{ $key }}:</dt> <dd class="inline whitespace-pre-line">{{ is_scalar($value) || $value === null ? $value : json_encode($value, JSON_UNESCAPED_UNICODE) }}</dd></div>
                        @endforeach
                    </dl>
                </article>
            @empty
                <p class="rounded-xl bg-white p-5 text-sm text-gray-500">Belum ada aktivitas yang sesuai.</p>
            @endforelse
            {{ $activities->links() }}
        </div>
    </section>
@endsection
