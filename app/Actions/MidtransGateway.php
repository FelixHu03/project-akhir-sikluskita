<?php

namespace App\Actions;

use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class MidtransGateway
{
    public function available(): bool
    {
        return (bool) config('midtrans.enabled') && filled(config('midtrans.server_key')) && filled(config('midtrans.client_key'));
    }

    public function environment(): string
    {
        return config('midtrans.is_production') ? 'production' : 'sandbox';
    }

    public function snapBaseUrl(): string
    {
        return config('midtrans.is_production') ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com';
    }

    public function statusBaseUrl(): string
    {
        return config('midtrans.is_production') ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
    }

    public function checkoutUrl(string $token): string
    {
        return $this->snapBaseUrl().'/snap/v2/vtweb/'.rawurlencode($token);
    }

    public function assertEnvironment(Payment $payment): void
    {
        abort_unless(filled(config('midtrans.server_key')), 503, 'Server Key Midtrans belum dikonfigurasi.');
        abort_unless($payment->midtrans_environment === $this->environment(), 409, 'Mode Midtrans tagihan berbeda dari konfigurasi saat ini.');
    }

    public function createToken(Payment $payment): string
    {
        $this->assertEnvironment($payment);
        abort_unless($this->available(), 503, 'Midtrans belum siap. Isi Sandbox Client Key dan Server Key.');
        $payment->loadMissing(['user', 'productOrder']);
        $order = $payment->kind === 'product' ? $payment->productOrder : null;
        if ($payment->kind === 'product' && ($order === null || $order->inventory_status !== 'reserved' || $order->expires_at->lte(now()->addSeconds(20)))) {
            throw ValidationException::withMessages(['payment' => 'Batas waktu checkout berakhir. Periksa status dan buat pesanan baru.']);
        }
        $payload = [
            'transaction_details' => ['order_id' => $payment->reference, 'gross_amount' => $payment->amount],
            'credit_card' => ['secure' => true],
            'item_details' => [[
                'id' => $order ? 'product-'.$order->product_id : ($payment->plan ?? 'custom'),
                'price' => $order?->unit_price ?? $payment->amount,
                'quantity' => $order?->quantity ?? 1,
                'name' => mb_substr($order ? $order->product_name.' / '.$order->unit : $payment->service_name, 0, 50),
            ]],
            'customer_details' => [
                'first_name' => mb_substr($order?->buyer_name ?? $payment->user->name, 0, 100),
                'email' => $order?->buyer_email ?? $payment->user->email,
                'phone' => $order?->recipient_phone ?? $payment->user->phone,
            ],
            'callbacks' => ['finish' => route('payments.show', $payment)],
        ];
        if ($order) {
            $payload['expiry'] = ['start_time' => $order->expires_at->copy()->subMinutes(30)->timezone('Asia/Jakarta')->format('Y-m-d H:i:s O'), 'unit' => 'minutes', 'duration' => 30];
        }
        try {
            $response = $this->client()->post($this->snapBaseUrl().'/snap/v1/transactions', $payload);
        } catch (ConnectionException) {
            abort(503, 'Koneksi Midtrans belum tersedia. Tagihan tetap tersimpan; silakan coba lagi.');
        }
        $token = $response->json('token');
        if (! $response->successful() || ! is_string($token) || $token === '' || strlen($token) > 255) {
            throw ValidationException::withMessages(['midtrans' => 'Sesi Midtrans tidak dapat dibuat. Periksa konfigurasi Sandbox atau coba lagi nanti.']);
        }

        return $token;
    }

    /** @return array<string, mixed>|null */
    public function status(Payment $payment): ?array
    {
        $this->assertEnvironment($payment);
        try {
            $response = $this->client()->get($this->statusBaseUrl().'/v2/'.rawurlencode($payment->reference).'/status');
        } catch (ConnectionException) {
            abort(503, 'Koneksi Midtrans belum tersedia. Status belum berubah; silakan coba lagi.');
        }
        if ($response->status() === 404 || $response->json('status_code') === '404') {
            return null;
        }
        abort_unless($response->successful() && is_array($response->json()), 503, 'Status Midtrans belum dapat diperiksa. Silakan coba lagi.');

        return $response->json();
    }

    private function client(): PendingRequest
    {
        return Http::withBasicAuth((string) config('midtrans.server_key'), '')
            ->acceptJson()->asJson()->connectTimeout(5)->timeout(15);
    }
}
