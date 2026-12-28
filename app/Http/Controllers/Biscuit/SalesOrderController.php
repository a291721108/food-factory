<?php

namespace App\Http\Controllers\Biscuit;

use App\Http\Controllers\Controller;
use App\Http\Requests\Biscuit\SalesOrderRequest;
use App\Models\Biscuit\Product;
use App\Models\Biscuit\SalesOrder;
use App\Services\Biscuit\DocumentNumber;
use App\Services\Biscuit\ProductPricing;
use App\Services\Biscuit\SalesOrderService;
use Illuminate\Http\Request;

class SalesOrderController extends Controller
{
    public function __construct(private SalesOrderService $service)
    {
    }

    public function index(Request $request)
    {
        $query = SalesOrder::query()->with(['items.product']);
        $search = trim((string)$request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('order_no', 'like', '%' . $search . '%')
                    ->orWhere('customer_name', 'like', '%' . $search . '%')
                    ->orWhere('external_order_no', 'like', '%' . $search . '%');
            });
        }
        if (array_key_exists((int)$request->query('status'), SalesOrder::STATUS_LABELS)) {
            $query->where('status', (int)$request->query('status'));
        }
        return view('biscuit.orders.index', [
            'page' => 'orders', 'title' => '客户订单', 'orders' => $query->orderByDesc('id')->paginate(20)->withQueryString(),
            'statuses' => SalesOrder::STATUS_LABELS,
        ]);
    }

    public function create()
    {
        return $this->form(null);
    }

    public function store(SalesOrderRequest $request)
    {
        [$order, $created] = $this->service->create($request->validated(), $this->operator($request));
        return redirect()->route('biscuit.orders.show', $order->id)
            ->with('biscuit_message', $created ? '订单保存成功。' : '该订单编号已提交，未重复创建。');
    }

    public function show(int $order)
    {
        $order = SalesOrder::with(['items.product','inbounds.material'])->findOrFail($order);
        return view('biscuit.orders.show', [
            'page' => 'orders', 'title' => '订单详情', 'order' => $order,
            'editable' => $this->service->editable($order), 'statuses' => SalesOrder::STATUS_LABELS,
        ]);
    }

    public function edit(int $order)
    {
        $order = SalesOrder::with('items.product')->findOrFail($order);
        abort_unless($this->service->editable($order), 409, '订单已有后续业务或已结束，不能直接修改。');
        return $this->form($order);
    }

    public function update(SalesOrderRequest $request, int $order)
    {
        $saved = $this->service->update($order, $request->validated());
        return redirect()->route('biscuit.orders.show', $saved->id)->with('biscuit_message', '订单更新成功。');
    }

    public function cancel(int $order)
    {
        $saved = $this->service->cancel($order);
        return redirect()->route('biscuit.orders.show', $saved->id)->with('biscuit_message', '订单已经取消，历史记录保留。');
    }

    private function form(?SalesOrder $order)
    {
        $ids = $order ? $order->items->pluck('product_id')->all() : [];
        $products = Product::where(fn($q) => $q->where('status', 1)->orWhereIn('id', $ids))->orderBy('id')->get();
        $catalog = $products->mapWithKeys(fn($p) => [(string)$p->id => ['name' => $p->name . ' / ' . $p->pack_name,
            'active' => (int)$p->status === 1, 'units' => ProductPricing::units($p)]])->all();
        $rows = $order ? $order->items->map(fn($item) => [
            'id' => $item->id, 'product_id' => $item->product_id, 'sale_unit' => $item->sale_unit,
            'quantity' => $item->quantity, 'unit_price' => $item->unit_price, 'unit_weight_g' => $item->unit_weight_g,
            'sale_unit_pieces' => $item->sale_unit_pieces,
        ])->all() : [['product_id' => '', 'sale_unit' => '', 'quantity' => '1']];
        $snapshots = $order ? $order->items->mapWithKeys(fn($item) => [(string)$item->id => [
            'product_id' => $item->product_id, 'sale_unit' => $item->sale_unit, 'unit_price' => $item->unit_price,
            'sale_unit_weight_g' => $item->unit_weight_g, 'sale_unit_pieces' => $item->sale_unit_pieces,
        ]])->all() : [];
        return view('biscuit.orders.form', [
            'page' => 'orders', 'title' => $order ? '修改订单' : '新增订单', 'order' => $order,
            'products' => $products, 'catalog' => $catalog, 'rows' => $rows, 'snapshots' => $snapshots,
            'number' => $order ? $order->order_no : DocumentNumber::make('SO'),
        ]);
    }

    private function operator(Request $request): ?int
    {
        return $request->user() ? (int)$request->user()->getAuthIdentifier() : null;
    }
}
