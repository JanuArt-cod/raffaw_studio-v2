<?php

namespace App\Http\Controllers\Admin\Operations;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderPayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class AdminOrderPaymentController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $search = trim((string) $request->query('search', ''));
        $method = trim((string) $request->query('payment_method', 'semua'));
        $type = trim((string) $request->query('payment_type', 'semua'));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));

        $paymentsQuery = OrderPayment::query()
            ->with([
                'order:id,order_number,customer_id,customer_name_snapshot,customer_organization_snapshot,service_name_snapshot,status,payment_status,total_amount,paid_amount',
                'order.customer:id,customer_code,name,organization_name',
                'recorder:id,name',
            ])
            ->orderByDesc('payment_date')
            ->orderByDesc('id');

        if ($search !== '') {
            $paymentsQuery->where(function ($query) use ($search): void {
                $like = '%' . $search . '%';
                $query
                    ->where('payment_number', 'like', $like)
                    ->orWhere('reference_note', 'like', $like)
                    ->orWhereHas('order', function ($orderQuery) use ($like): void {
                        $orderQuery
                            ->where('order_number', 'like', $like)
                            ->orWhere('customer_name_snapshot', 'like', $like)
                            ->orWhere('customer_organization_snapshot', 'like', $like)
                            ->orWhere('service_name_snapshot', 'like', $like);
                    });
            });
        }

        if ($method !== '' && $method !== 'semua' && array_key_exists($method, OrderPayment::paymentMethodLabels())) {
            $paymentsQuery->where('payment_method', $method);
        } else {
            $method = 'semua';
        }

        if ($type !== '' && $type !== 'semua' && array_key_exists($type, OrderPayment::paymentTypeLabels())) {
            $paymentsQuery->where('payment_type', $type);
        } else {
            $type = 'semua';
        }

        if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) === 1) {
            $paymentsQuery->whereDate('payment_date', '>=', $dateFrom);
        } else {
            $dateFrom = '';
        }

        if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo) === 1) {
            $paymentsQuery->whereDate('payment_date', '<=', $dateTo);
        } else {
            $dateTo = '';
        }

        $paymentsPaginator = $paymentsQuery
            ->paginate(15)
            ->withQueryString()
            ->through(function (OrderPayment $payment): array {
                $order = $payment->order;
                $customerName = $order?->customer?->name
                    ?? $order?->customer_name_snapshot
                    ?? 'Pelanggan';
                $organizationName = $order?->customer?->organization_name
                    ?? $order?->customer_organization_snapshot;

                return [
                    'id' => $payment->id,
                    'payment_number' => $payment->payment_number,
                    'payment_date' => $payment->payment_date?->toDateString(),
                    'formatted_date' => $payment->payment_date?->translatedFormat('d M Y') ?? '-',
                    'amount' => (int) $payment->amount,
                    'formatted_amount' => Order::formatCurrency($payment->amount),
                    'payment_method' => $payment->payment_method,
                    'payment_method_label' => $payment->payment_method_label,
                    'payment_type' => $payment->payment_type,
                    'payment_type_label' => $payment->payment_type_label,
                    'reference_note' => $payment->reference_note,
                    'notes' => $payment->notes,
                    'recorder_name' => $payment->recorder?->name ?? 'Sistem',
                    'order' => $order ? [
                        'id' => $order->id,
                        'order_number' => $order->order_number,
                        'customer_name' => $customerName,
                        'organization_name' => $organizationName,
                        'service_name' => $order->service_name_snapshot,
                        'payment_status' => $order->payment_status,
                        'payment_status_label' => $order->payment_status_label,
                    ] : null,
                ];
            });

        $validPaymentsScope = OrderPayment::query()->whereHas('order', function ($query): void {
            $query->where('status', '!=', Order::STATUS_DIBATALKAN);
        });

        $totalCollected = (int) (clone $validPaymentsScope)->sum('amount');
        $totalTransactions = (int) (clone $validPaymentsScope)->count();

        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();
        $collectedThisMonth = (int) (clone $validPaymentsScope)
            ->whereBetween('payment_date', [$monthStart, $monthEnd])
            ->sum('amount');

        $outstandingOrderModels = Order::query()
            ->with([
                'customer:id,customer_code,name,organization_name,whatsapp',
                'service:id,code,name',
            ])
            ->where('status', '!=', Order::STATUS_DIBATALKAN)
            ->whereColumn('total_amount', '>', 'paid_amount')
            ->orderByDesc('created_at')
            ->get();

        $totalOutstanding = 0;
        $outstandingOrders = $outstandingOrderModels->map(function (Order $order) use (&$totalOutstanding): array {
            $totalAmount = (int) $order->total_amount;
            $paidAmount = (int) $order->paid_amount;
            $remainingAmount = max(0, $totalAmount - $paidAmount);
            $totalOutstanding += $remainingAmount;

            $progressPercent = $totalAmount > 0
                ? min(100, (int) round(($paidAmount / $totalAmount) * 100))
                : 0;

            return [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'customer_name' => $order->customer?->name ?? $order->customer_name_snapshot ?? 'Pelanggan',
                'organization_name' => $order->customer?->organization_name ?? $order->customer_organization_snapshot,
                'whatsapp' => $order->customer?->whatsapp ?? $order->customer_whatsapp_snapshot,
                'service_name' => $order->service?->name ?? $order->service_name_snapshot,
                'status' => $order->status,
                'status_label' => $order->status_label,
                'payment_status' => $order->payment_status,
                'payment_status_label' => $order->payment_status_label,
                'total_amount' => $totalAmount,
                'formatted_total' => Order::formatCurrency($totalAmount),
                'paid_amount' => $paidAmount,
                'formatted_paid' => Order::formatCurrency($paidAmount),
                'remaining_amount' => $remainingAmount,
                'formatted_remaining' => Order::formatCurrency($remainingAmount),
                'progress_percent' => $progressPercent,
            ];
        })->values()->all();

        $paidOrdersCount = (int) Order::query()
            ->where('status', '!=', Order::STATUS_DIBATALKAN)
            ->where('payment_status', Order::PAYMENT_LUNAS)
            ->count();

        return Inertia::render('admin/Payments/Index', [
            'payments' => $paymentsPaginator,
            'outstandingOrders' => $outstandingOrders,
            'summary' => [
                'total_collected' => $totalCollected,
                'formatted_total_collected' => Order::formatCurrency($totalCollected),
                'total_transactions' => $totalTransactions,
                'collected_this_month' => $collectedThisMonth,
                'formatted_collected_this_month' => Order::formatCurrency($collectedThisMonth),
                'month_label' => now()->translatedFormat('M Y'),
                'total_outstanding' => $totalOutstanding,
                'formatted_total_outstanding' => Order::formatCurrency($totalOutstanding),
                'outstanding_count' => count($outstandingOrders),
                'paid_orders_count' => $paidOrdersCount,
            ],
            'filters' => [
                'search' => $search,
                'payment_method' => $method,
                'payment_type' => $type,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
            'paymentMethodOptions' => $this->paymentMethodOptions(),
            'paymentTypeOptions' => $this->paymentTypeOptions(),
            'canRecordPayment' => $request->user()?->hasPermission('orders', 'update') ?? false,
        ]);
    }

    public function store(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', 'string', Rule::in(array_keys(OrderPayment::paymentMethodLabels()))],
            'payment_type' => ['required', 'string', Rule::in(array_keys(OrderPayment::paymentTypeLabels()))],
            'reference_note' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'payment_date.required' => 'Tanggal pembayaran wajib diisi.',
            'payment_date.date' => 'Format tanggal pembayaran tidak valid.',
            'amount.required' => 'Nominal pembayaran wajib diisi.',
            'amount.integer' => 'Nominal pembayaran harus berupa angka bulat Rupiah.',
            'amount.min' => 'Nominal pembayaran minimal Rp 1.',
            'payment_method.required' => 'Metode pembayaran wajib dipilih.',
            'payment_method.in' => 'Metode pembayaran tidak valid.',
            'payment_type.required' => 'Jenis pembayaran wajib dipilih.',
            'payment_type.in' => 'Jenis pembayaran tidak valid.',
        ]);

        $payment = OrderPayment::recordForOrder($order, $validated, $request->user());
        $message = "Pembayaran {$payment->payment_number} sebesar " . Order::formatCurrency($payment->amount) . ' berhasil dicatat.';

        $referer = (string) $request->headers->get('referer', '');
        if (str_contains($referer, '/admin/payments')) {
            return back()->with('success', $message);
        }

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', $message);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function paymentMethodOptions(): array
    {
        $options = [];
        foreach (OrderPayment::paymentMethodLabels() as $value => $label) {
            $options[] = [
                'value' => $value,
                'label' => $label,
            ];
        }

        return $options;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function paymentTypeOptions(): array
    {
        $options = [];
        foreach (OrderPayment::paymentTypeLabels() as $value => $label) {
            $options[] = [
                'value' => $value,
                'label' => $label,
            ];
        }

        return $options;
    }
}