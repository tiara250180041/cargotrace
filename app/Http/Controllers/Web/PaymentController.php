<?php

namespace App\Http\Controllers\Web;

use App\Enums\ShipmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Payment;
use App\Models\Shipment;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    public function create(Request $request): View
    {
        $shipments = Shipment::visibleTo($request->user())
            ->where('current_status', '!=', ShipmentStatus::CANCELLED->value)
            ->orderByDesc('id')->limit(300)->get(['id', 'shipment_number', 'weight_kg', 'cargo_type']);

        return view('payments.create', [
            'shipments' => $shipments,
            'banks' => Payment::BANKS,
            'selected' => (int) $request->query('shipment', 0),
        ]);
    }

    public function store(StorePaymentRequest $request): RedirectResponse
    {
        $shipment = Shipment::findOrFail($request->validated('shipment_id'));
        Gate::authorize('view', $shipment);

        $payment = $this->payments->create($request->user(), $shipment, $request->validated());
        $msg = match ($payment->status) {
            'SUCCESS' => 'Pembayaran berhasil.',
            'FAILED' => 'Pembayaran gagal: '.$payment->failure_reason,
            default => 'Transaksi dibuat. Selesaikan pembayaran sebelum batas waktu.',
        };

        $redirect = redirect()->route('payments.show', $payment);

        return $payment->status === 'FAILED' ? $redirect->withErrors(['payment' => $msg]) : $redirect->with('status', $msg);
    }

    public function index(Request $request): View
    {
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:SUCCESS,PENDING,FAILED'],
            'method' => ['nullable', 'in:CARD,BANK_TRANSFER,QRIS'],
        ]);

        $payments = Payment::visibleTo($request->user())->with('shipment.origin', 'shipment.destination', 'user')
            ->when($f['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($f['method'] ?? null, fn ($q, $v) => $q->where('method', $v))
            ->when($f['q'] ?? null, function ($q, $v) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $v).'%';
                $q->where(fn ($w) => $w->where('transaction_code', 'like', $like)
                    ->orWhereHas('shipment', fn ($s) => $s->where('shipment_number', 'like', $like)));
            })
            ->orderByDesc('id')->paginate(15)->withQueryString();

        return view('payments.index', ['payments' => $payments, 'filters' => $f]);
    }

    public function show(Request $request, Payment $payment): View
    {
        abort_unless($this->canSee($request, $payment), 403);

        return view('payments.show', ['payment' => $payment->load('shipment.origin', 'shipment.destination', 'user')]);
    }

    public function confirm(Request $request, Payment $payment): RedirectResponse
    {
        abort_unless($this->canSee($request, $payment), 403);
        $payment = $this->payments->confirm($payment, $request->user());

        return $payment->status === 'SUCCESS'
            ? back()->with('status', 'Pembayaran berhasil dikonfirmasi.')
            : back()->withErrors(['payment' => 'Pembayaran tidak bisa dikonfirmasi: '.($payment->failure_reason ?? 'status sudah final.')]);
    }

    private function canSee(Request $request, Payment $payment): bool
    {
        $u = $request->user();

        return $u->isStaff() || $payment->user_id === $u->id;
    }
}
