<?php

namespace App\Http\Controllers\Admin\Operations;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderPayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminOrderPaymentController extends Controller
{
    public function store(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'integer', 'min:1', 'max:100000000000'],
            'payment_method' => ['required', 'string', Rule::in(array_keys(OrderPayment::paymentMethodLabels()))],
            'payment_type' => ['required', 'string', Rule::in(array_keys(OrderPayment::paymentTypeLabels()))],
            'reference_note' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'payment_date.required' => 'Tanggal pembayaran wajib diisi.',
            'amount.required' => 'Nominal pembayaran wajib diisi.',
            'amount.min' => 'Nominal pembayaran minimal Rp 1.',
            'payment_method.required' => 'Metode pembayaran wajib dipilih.',
            'payment_type.required' => 'Jenis pembayaran wajib dipilih.',
        ]);

        $payment = OrderPayment::recordForOrder($order, $validated, $request->user());

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', "Pembayaran {$payment->payment_number} sebesar " . Order::formatCurrency($payment->amount) . ' berhasil dicatat.');
    }
}