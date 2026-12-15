<?php

namespace App\Http\Controllers\Admin\System;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\OrderStage;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class AdminDashboardController extends Controller
{
    public function index(): Response
    {
        $totalInquiries = Inquiry::query()->count();
        $newInquiries = Inquiry::query()
            ->where('status', Inquiry::STATUS_BARU)
            ->count();

        $activeOrders = Order::query()
            ->whereIn('status', [
                Order::STATUS_BARU,
                Order::STATUS_DIKONFIRMASI,
                Order::STATUS_DIPROSES,
            ])
            ->count();

        $completedOrders = Order::query()
            ->where('status', Order::STATUS_SELESAI)
            ->count();

        $unpaidOrdersQuery = Order::query()
            ->where('status', '!=', Order::STATUS_DIBATALKAN)
            ->where('payment_status', '!=', Order::PAYMENT_LUNAS)
            ->whereColumn('total_amount', '>', 'paid_amount');

        $outstandingOrdersCount = (clone $unpaidOrdersQuery)->count();
        $outstandingAmount = (int) (clone $unpaidOrdersQuery)
            ->selectRaw('COALESCE(SUM(total_amount - paid_amount), 0) as total_remaining')
            ->value('total_remaining');

        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        $monthlyPaymentsQuery = OrderPayment::query()
            ->whereBetween('payment_date', [$monthStart, $monthEnd]);

        $monthlyPaymentsCount = (clone $monthlyPaymentsQuery)->count();
        $monthlyRevenue = (int) (clone $monthlyPaymentsQuery)->sum('amount');

        $recentInquiries = Inquiry::query()
            ->latest('created_at')
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(function (Inquiry $inquiry): array {
                return [
                    'id' => $inquiry->id,
                    'reference_number' => $inquiry->reference_number,
                    'customer_name' => $inquiry->submitted_name,
                    'organization_name' => $inquiry->submitted_organization_name ?: 'Perorangan',
                    'service_name' => $inquiry->service_name_snapshot,
                    'status' => $inquiry->status,
                    'status_label' => $inquiry->status_label,
                    'date_label' => $this->formatDateShort($inquiry->created_at),
                    'timestamp_label' => $this->formatRelativeWib($inquiry->created_at),
                ];
            })
            ->values()
            ->all();

        $recentOrders = Order::query()
            ->with('stages')
            ->where('status', '!=', Order::STATUS_DIBATALKAN)
            ->orderByRaw("CASE WHEN status IN ('baru', 'dikonfirmasi', 'diproses') THEN 0 ELSE 1 END")
            ->latest('updated_at')
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(function (Order $order): array {
                $totalStages = $order->stages->count();
                $completedStages = $order->stages
                    ->where('status', OrderStage::STATUS_COMPLETED)
                    ->count();

                $currentStage = $order->stages
                    ->firstWhere('status', OrderStage::STATUS_IN_PROGRESS)
                    ?? $order->stages->firstWhere('status', OrderStage::STATUS_PENDING);

                if ($totalStages === 0) {
                    $stageSummary = $order->status_label;
                    $progressPercent = $order->status === Order::STATUS_SELESAI ? 100 : 0;
                } elseif ($completedStages >= $totalStages || $order->status === Order::STATUS_SELESAI) {
                    $stageSummary = "Tahap {$totalStages}/{$totalStages}: Selesai";
                    $progressPercent = 100;
                } else {
                    $stepNumber = min($totalStages, $completedStages + 1);
                    $stageName = $currentStage?->name ?? 'Dalam Proses';
                    $stageSummary = "Tahap {$stepNumber}/{$totalStages}: {$stageName}";
                    $progressPercent = (int) round(($completedStages / $totalStages) * 100);
                }

                return [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'customer_name' => $order->customer_organization_snapshot ?: $order->customer_name_snapshot,
                    'service_name' => $order->service_name_snapshot,
                    'status' => $order->status,
                    'status_label' => $order->status_label,
                    'stage_summary' => $stageSummary,
                    'progress_percent' => $progressPercent,
                    'total_formatted' => Order::formatCurrency($order->total_amount),
                    'payment_status' => $order->payment_status,
                    'payment_status_label' => $order->payment_status_label,
                ];
            })
            ->values()
            ->all();

        return Inertia::render('admin/Dashboard', [
            'metrics' => [
                'total_inquiries' => $totalInquiries,
                'new_inquiries' => $newInquiries,
                'active_orders' => $activeOrders,
                'completed_orders' => $completedOrders,
                'outstanding_orders_count' => $outstandingOrdersCount,
                'outstanding_amount' => $outstandingAmount,
                'outstanding_amount_formatted' => Order::formatCurrency($outstandingAmount),
                'monthly_revenue' => $monthlyRevenue,
                'monthly_revenue_formatted' => Order::formatCurrency($monthlyRevenue),
                'monthly_revenue_compact' => $this->formatCompactCurrency($monthlyRevenue),
                'monthly_payments_count' => $monthlyPaymentsCount,
                'monthly_period_short' => $this->formatMonthShort(now()),
                'monthly_period_label' => $this->formatMonthYear(now()),
            ],
            'recentInquiries' => $recentInquiries,
            'recentOrders' => $recentOrders,
        ]);
    }

    private function formatCompactCurrency(int $amount): string
    {
        if ($amount >= 1_000_000) {
            $millions = $amount / 1_000_000;
            $formatted = fmod($millions, 1.0) === 0.0
                ? number_format($millions, 0, ',', '.')
                : rtrim(rtrim(number_format($millions, 1, ',', '.'), '0'), ',');

            return "Rp {$formatted} Jt";
        }

        if ($amount >= 1_000) {
            $thousands = (int) round($amount / 1_000);

            return 'Rp ' . number_format($thousands, 0, ',', '.') . ' Rb';
        }

        return Order::formatCurrency($amount);
    }

    private function formatMonthShort(Carbon $date): string
    {
        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        return $months[$date->month] ?? $date->format('M');
    }

    private function formatMonthYear(Carbon $date): string
    {
        return $this->formatMonthShort($date) . ' ' . $date->year;
    }

    private function formatDateShort(?Carbon $date): string
    {
        if ($date === null) {
            return '—';
        }

        $local = $date->copy()->timezone('Asia/Jakarta');

        return $local->format('d') . ' ' . $this->formatMonthShort($local) . ' ' . $local->year;
    }

    private function formatRelativeWib(?Carbon $date): string
    {
        if ($date === null) {
            return '—';
        }

        $local = $date->copy()->timezone('Asia/Jakarta');
        $today = now('Asia/Jakarta');

        if ($local->isSameDay($today)) {
            return 'Hari ini, ' . $local->format('H:i') . ' WIB';
        }

        if ($local->isSameDay($today->copy()->subDay())) {
            return 'Kemarin, ' . $local->format('H:i') . ' WIB';
        }

        return $this->formatDateShort($local) . ', ' . $local->format('H:i') . ' WIB';
    }
}