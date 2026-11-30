<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentSettingRequest;
use App\Models\PaymentSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class PaymentSettingController extends Controller
{
    public function edit(): View
    {
        Gate::authorize('manage', PaymentSetting::class);

        return view('admin.payments.settings', ['setting' => PaymentSetting::query()->find(1) ?? new PaymentSetting]);
    }

    public function update(PaymentSettingRequest $request): RedirectResponse
    {
        $attributes = Arr::except($request->validated(), 'qris_file');
        $newPath = null;
        if ($request->hasFile('qris_file')) {
            $newPath = Storage::disk('public')->putFile('payment-methods', $request->file('qris_file'));
            if ($newPath === false) {
                throw new RuntimeException('Gambar QRIS tidak dapat disimpan.');
            }
            $attributes['qris_image'] = $newPath;
        }
        try {
            PaymentSetting::query()->updateOrCreate(['id' => 1], $attributes);
        } catch (Throwable $exception) {
            if ($newPath !== null) {
                Storage::disk('public')->delete($newPath);
            }
            throw $exception;
        }

        return to_route('admin.payments.settings')->with('success', 'Pengaturan disimpan. Berlaku untuk tagihan baru; instruksi tagihan lama tetap disimpan untuk audit.');
    }
}
