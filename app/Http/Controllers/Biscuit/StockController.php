<?php

namespace App\Http\Controllers\Biscuit;

use App\Http\Controllers\Controller;
use App\Models\Biscuit\StockBatch;
use App\Models\Biscuit\StockLog;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function index(Request $request)
    {
        $q = StockBatch::query()->with(['material','product']);
        $search = trim((string)$request->query('q', ''));
        if ($search !== '') {
            $q->where(fn($b) => $b->where('lot_no', 'like', '%' . $search . '%')
                ->orWhereHas('material', fn($m) => $m->where('name', 'like', '%' . $search . '%'))
                ->orWhereHas('product', fn($p) => $p->where('name', 'like', '%' . $search . '%')));
        }
        if (in_array((int)$request->query('type'), [1,2,3,4], true)) {
            $q->where('type', (int)$request->query('type'));
        }
        return view('biscuit.stock.index', [
            'page' => 'stock', 'title' => '库存管理', 'stocks' => $q->orderByDesc('id')->paginate(25)->withQueryString(),
        ]);
    }

    public function logs(Request $request)
    {
        $q = StockLog::query()->with('stock.material');
        if ($request->query('stock_id')) {
            $q->where('stock_id', (int)$request->query('stock_id'));
        }
        $search = trim((string)$request->query('q', ''));
        if ($search !== '') {
            $q->where(fn($l) => $l->where('op_key', 'like', '%' . $search . '%')
                ->orWhereHas('stock', fn($b) => $b->where('lot_no', 'like', '%' . $search . '%')));
        }
        return view('biscuit.stock.logs', [
            'page' => 'stock-log', 'title' => '库存流水', 'logs' => $q->orderByDesc('id')->paginate(30)->withQueryString(),
        ]);
    }
}
