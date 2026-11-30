<?php

namespace App\Http\Controllers;

use App\Actions\MidtransGateway;
use App\Http\Requests\CreatePaymentRequest;
use App\Http\Requests\SubmitPaymentProofRequest;
use App\Models\Payment;
use App\Models\PaymentSetting;
use App\Models\PaymentSubmission;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PaymentController extends Controller
{
    public function index(Request $request, MidtransGateway $gateway): Response
    {
        Gate::authorize('viewAny', Payment::class);

        return response()->view('payments.index', [
            'payments' => $request->user()->payments()->latest('id')->paginate(10),
            'plans' => config('payments.plans'),
            'hasMethods' => PaymentSetting::instructions() !== [] || $gateway->available(),
            'midtransAvailable' => $gateway->available(),
            'manualAvailable' => PaymentSetting::instructions() !== [],
        ])->header('Cache-Control', 'no-store');
    }

    public function store(CreatePaymentRequest $request, MidtransGateway $gateway): RedirectResponse
    {
        $requestKey = $request->validated('request_key') ?? (string) Str::uuid();
        $existing = Payment::query()->where('request_key', $requestKey)->first();
        if ($existing !== null) {
            if ($existing->user_id !== $request->user()->id || $existing->kind !== 'subscription') {
                throw ValidationException::withMessages(['request_key' => 'Permintaan pembayaran tidak valid. Muat ulang halaman.']);
            }

            return to_route('payments.show', ['payment' => $existing, ...($existing->provider === 'midtrans' ? ['pay' => 1] : [])]);
        }
        $instructions = PaymentSetting::instructions();
        $provider = $request->validated('provider') ?? 'manual';
        if ($provider === 'midtrans' && ! $gateway->available()) {
            throw ValidationException::withMessages(['provider' => 'Midtrans belum dikonfigurasi. Isi Sandbox Client Key dan Server Key terlebih dahulu.']);
        }
        if ($provider === 'manual' && $instructions === []) {
            throw ValidationException::withMessages(['plan' => 'Metode pembayaran belum dikonfigurasi. Hubungi admin.']);
        }
        $plan = config('payments.plans.'.$request->validated('plan'));
        $payment = Payment::query()->firstOrCreate([
            'request_key' => $requestKey,
        ], [
            'user_id' => $request->user()->id,
            'reference' => 'SK-'.Str::ulid(),
            'kind' => 'subscription',
            'plan' => $request->validated('plan'),
            'service_name' => 'Paket '.$plan['name'].' — 1 bulan',
            'amount' => $plan['amount'],
            'instructions' => $instructions,
            'status' => 'unpaid',
            'provider' => $provider,
            'duration_months' => 1,
            'midtrans_environment' => $provider === 'midtrans' ? $gateway->environment() : null,
        ]);
        if ($payment->user_id !== $request->user()->id || $payment->kind !== 'subscription') {
            throw ValidationException::withMessages(['request_key' => 'Permintaan pembayaran tidak valid. Muat ulang halaman.']);
        }

        return to_route('payments.show', ['payment' => $payment, ...($payment->provider === 'midtrans' ? ['pay' => 1] : [])]);
    }

    public function show(Payment $payment): Response
    {
        Gate::authorize('view', $payment);

        return response()->view('payments.show', [
            'payment' => $payment->load(['user', 'submissions.reviewer', 'subscription', 'companyRequest', 'productOrder']),
        ])->header('Cache-Control', 'no-store');
    }

    public function submitProof(SubmitPaymentProofRequest $request, Payment $payment): JsonResponse|RedirectResponse
    {
        $file = $request->file('proof');
        $path = Storage::disk('local')->putFile('payment-proofs', $file);
        if ($path === false) {
            throw new RuntimeException('Bukti pembayaran tidak dapat disimpan.');
        }

        try {
            DB::transaction(function () use ($request, $payment, $path, $file): void {
                $record = Payment::query()->lockForUpdate()->findOrFail($payment->id);
                Gate::authorize('submitProof', $record);
                $record->submissions()->create([
                    'payment_method' => $request->validated('payment_method'),
                    'payer_name' => $request->validated('payer_name'),
                    'transaction_reference' => $request->validated('transaction_reference'),
                    'proof_path' => $path,
                    'proof_mime' => $file->getMimeType(),
                    'status' => 'pending',
                ]);
                $record->update(['status' => 'pending']);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        $message = 'Bukti terkirim. Tunggu verifikasi admin sebelum pembayaran dinyatakan lunas.';

        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : to_route('payments.show', $payment)->with('success', $message);
    }

    public function proof(Payment $payment, PaymentSubmission $submission): StreamedResponse
    {
        Gate::authorize('view', $payment);
        abort_unless($submission->payment_id === $payment->id, 404);

        /** @var FilesystemAdapter $proofDisk */
        $proofDisk = Storage::disk('local');
        abort_unless($proofDisk->exists($submission->proof_path), 404);

        return $proofDisk->response($submission->proof_path, 'bukti-'.$payment->reference, [
            'Content-Type' => $submission->proof_mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }
}
