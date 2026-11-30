<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ActivateSubscription;
use App\Actions\MidtransGateway;
use App\Actions\RecordCompanyActivity;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreateInvoiceRequest;
use App\Models\Payment;
use App\Models\PaymentSetting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function __construct(private ActivateSubscription $activateSubscription, private RecordCompanyActivity $audit) {}

    public function index(Request $request): Response
    {
        Gate::authorize('manage', Payment::class);
        $filters = $request->validate(['status' => ['nullable', 'in:unpaid,pending,approved,rejected,failed,expired,cancelled,refunded,disputed']]);
        $payments = Payment::query()->with(['user', 'submissions.reviewer', 'companyRequest', 'productOrder'])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest('id')->paginate(10)->withQueryString();

        return response()->view('admin.payments.index', compact('payments'))->header('Cache-Control', 'no-store');
    }

    public function store(CreateInvoiceRequest $request, MidtransGateway $gateway): JsonResponse|RedirectResponse
    {
        $instructions = PaymentSetting::instructions();
        $provider = $request->validated('provider') ?? 'manual';
        if ($provider === 'midtrans' && ! $gateway->available()) {
            throw ValidationException::withMessages(['provider' => 'Midtrans belum dikonfigurasi.']);
        }
        if ($provider === 'manual' && $instructions === []) {
            throw ValidationException::withMessages(['payment_method' => 'Super admin perlu mengatur rekening/QRIS terlebih dahulu.']);
        }
        DB::transaction(function () use ($request, $gateway, $provider, $instructions): void {
            $admin = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            Gate::forUser($admin)->authorize('manage', Payment::class);
            $user = User::query()->where('email', $request->validated('email'))
                ->where('role', 'user')->where('status', 'approved')->lockForUpdate()->first();
            if ($user === null) {
                throw ValidationException::withMessages(['email' => 'Pilih email user yang sudah disetujui.']);
            }
            if ($user->account_type === 'business' && (blank($request->validated('notes')) || blank($user->company_name))) {
                throw ValidationException::withMessages(['notes' => 'Tagihan perusahaan harus memiliki nama perusahaan dan rincian/referensi kesepakatan.']);
            }
            $payment = Payment::create([
                'reference' => 'SK-'.Str::ulid(), 'user_id' => $user->id,
                'created_by' => $admin->id, 'created_by_name' => $admin->name,
                'created_by_email' => $admin->email, 'created_by_role' => $admin->role,
                'company_name' => $user->account_type === 'business' ? $user->company_name : null,
                'service_name' => $request->validated('service_name'), 'amount' => $request->integer('amount'),
                'notes' => $request->validated('notes'), 'instructions' => $instructions, 'status' => 'unpaid',
                'provider' => $provider, 'duration_months' => $request->validated('duration_months') ?? 1,
                'midtrans_environment' => $provider === 'midtrans' ? $gateway->environment() : null,
            ]);
            if ($user->account_type === 'business') {
                $this->audit->handle($admin, $user, 'invoice_created', payment: $payment, details: [
                    'amount' => $payment->amount, 'service_name' => $payment->service_name,
                    'duration_months' => $payment->duration_months, 'provider' => $payment->provider,
                    'agreement_reference' => $payment->notes,
                ]);
            }
        });

        return $this->respond($request, 'Tagihan berhasil dibuat dan tersedia di akun user.');
    }

    public function approve(Request $request, Payment $payment): JsonResponse|RedirectResponse
    {
        return $this->review($request, $payment, 'approved');
    }

    public function reject(Request $request, Payment $payment): JsonResponse|RedirectResponse
    {
        return $this->review($request, $payment, 'rejected');
    }

    private function review(Request $request, Payment $payment, string $decision): JsonResponse|RedirectResponse
    {
        Gate::authorize('review', $payment);
        $validated = $request->validate([
            'submission_id' => ['required', 'integer'],
            'rejection_reason' => [$decision === 'rejected' ? 'required' : 'nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $payment, $decision, $validated): void {
            $record = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $admin = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            Gate::forUser($admin)->authorize('review', $record);
            $submission = $record->submissions()->lockForUpdate()->first();
            if ($record->status !== 'pending' || $submission === null || $submission->id !== (int) $validated['submission_id'] || $submission->status !== 'pending') {
                throw ValidationException::withMessages(['status' => 'Bukti sudah ditinjau atau berubah. Perbarui daftar sebelum melanjutkan.']);
            }
            if ($decision === 'approved' && ! Storage::disk('local')->exists($submission->proof_path)) {
                throw ValidationException::withMessages(['proof' => 'File bukti tidak tersedia. Jangan menyetujui sebelum bukti dapat diperiksa.']);
            }
            $submission->update([
                'status' => $decision,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'rejection_reason' => $decision === 'rejected' ? $validated['rejection_reason'] : null,
            ]);
            $record->update(['status' => $decision, 'approved_at' => $decision === 'approved' ? now() : null]);
            if ($decision === 'approved') {
                $this->activateSubscription->handle($record);
            }
            if ($record->company_name !== null || $record->user->account_type === 'business') {
                $this->audit->handle($admin, $record->user, 'payment_'.$decision, $record->companyRequest, payment: $record, details: [
                    'amount' => $record->amount, 'submission_id' => $submission->id,
                    'reason' => $decision === 'rejected' ? $validated['rejection_reason'] : null,
                ]);
            }
        });

        return $this->respond($request, $decision === 'approved' ? 'Pembayaran berhasil disetujui.' : 'Bukti ditolak. User dapat mengirim bukti baru.');
    }

    private function respond(Request $request, string $message): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : to_route('admin.payments.index')->with('success', $message);
    }
}
