<?php

namespace App\Http\Controllers\Biscuit;

use App\Http\Controllers\Controller;
use App\Models\Biscuit\MaterialInbound;
use App\Models\Biscuit\SalesOrder;
use App\Models\Biscuit\StockBatch;

class DashboardController extends Controller
{
    public function index()
    {
        $today = now()->toDateString();
        $stock = StockBatch::query()->where('status', StockBatch::VALID)
            ->whereIn('type', [StockBatch::RAW, StockBatch::PACKAGING])
            ->where('remain_qty', '>', 0);

        $metrics = [
            'pendingOrders' => SalesOrder::whereIn('status', [SalesOrder::PENDING, SalesOrder::PARTIAL])->count(),
            'todayReceipts' => MaterialInbound::where('posted_stock',1)->where('inbound_date', $today)
                ->where('status', MaterialInbound::VALID)->distinct()->count('receipt_no'),
            'availableLots' => (clone $stock)->where('quality_status', StockBatch::AVAILABLE)
                ->where(fn($q) => $q->whereNull('expires_on')->orWhere('expires_on', '>=', $today))->count(),
            'pendingLots' => (clone $stock)->where('quality_status', StockBatch::PENDING_QUALITY)->count(),
        ];

        return view('biscuit.dashboard', [
            'page' => 'dashboard',
            'title' => '工作台',
            'metrics' => $metrics,
            'recentOrders' => SalesOrder::query()->orderByDesc('id')->limit(6)->get(),
            'recentInbound' => MaterialInbound::query()->where('posted_stock',1)->with(['material','stock'])->orderByDesc('id')->limit(6)->get(),
            'statuses' => SalesOrder::STATUS_LABELS,
        ]);
    }
}
