<?php

namespace App\Services\Biscuit;

use App\Models\Biscuit\MaterialInbound;
use App\Models\Biscuit\Product;
use App\Models\Biscuit\SalesOrder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class SalesOrderService
{
    public function create(array $data, ?int $operatorId): array
    {
        $number = $data['order_no'];
        if ($existing = SalesOrder::where('order_no', $number)->first()) {
            return [$existing, false];
        }
        $this->checkDates($data);
        try {
            return DB::transaction(function () use ($data, $number, $operatorId) {
                $order = SalesOrder::create($this->header($data) + [
                    'order_no' => $number, 'total_amount' => '0.00',
                    'status' => SalesOrder::PENDING, 'operator_id' => $operatorId,
                ]);
                $this->writeItems($order, $data['items'], true);
                return [$order, true];
            }, 3);
        } catch (QueryException $e) {
            // Duplicate click/retry with exactly the same document number.
            if ((int)($e->errorInfo[1] ?? 0) === 1062 && ($existing = SalesOrder::where('order_no', $number)->first())) {
                return [$existing, false];
            }
            throw $e;
        }
    }

    public function update(int $id, array $data): SalesOrder
    {
        $this->checkDates($data);
        return DB::transaction(function () use ($id, $data) {
            $order = SalesOrder::whereKey($id)->lockForUpdate()->firstOrFail();
            $this->assertEditable($order);
            $order->fill($this->header($data))->save();
            $this->writeItems($order, $data['items'], false);
            return $order;
        }, 3);
    }

    public function cancel(int $id): SalesOrder
    {
        return DB::transaction(function () use ($id) {
            $order = SalesOrder::whereKey($id)->lockForUpdate()->firstOrFail();
            if ((int)$order->status === SalesOrder::CANCELLED) {
                return $order;
            }
            $this->assertEditable($order);
            $order->status = SalesOrder::CANCELLED;
            $order->save();
            return $order;
        }, 3);
    }

    public function editable(SalesOrder $order): bool
    {
        if ((int)$order->status !== SalesOrder::PENDING) {
            return false;
        }
        // Once business documents link the order, editing lines would break its history.
        if (MaterialInbound::where('order_id', $order->id)->exists()) {
            return false;
        }
        // Later-phase tables may not yet be created in the database.
        foreach (['production_batch', 'shipment', 'invoice_record'] as $table) {
            if (Schema::hasTable($table) && DB::table($table)->where('order_id', $order->id)->exists()) {
                return false;
            }
        }
        return true;
    }

    private function assertEditable(SalesOrder $order): void
    {
        if (!$this->editable($order)) {
            throw ValidationException::withMessages(['order_no' => '订单已有后续业务或不是待发货状态，不能直接修改/取消。']);
        }
    }

    private function checkDates(array $data): void
    {
        if (!empty($data['due_date']) && $data['due_date'] < substr($data['ordered_at'], 0, 10)) {
            throw ValidationException::withMessages(['due_date' => '交期不能早于下单日期。']);
        }
    }

    private function header(array $data): array
    {
        $header = Arr::only($data, ['customer_name','customer_phone','customer_address','channel','external_order_no','due_date','remark']);
        foreach (['customer_phone','customer_address','channel','external_order_no','due_date','remark'] as $column) {
            $header[$column] = $header[$column] ?? null;
        }
        $header['ordered_at'] = str_replace('T', ' ', $data['ordered_at']) . ':00';
        return $header;
    }

    private function writeItems(SalesOrder $order, array $rows, bool $creating): void
    {
        Decimal::ensureBcMath();
        $previous = $order->items()->lockForUpdate()->get()->keyBy('id');
        $productIds = collect($rows)->pluck('product_id')->map(fn($id) => (int)$id)->unique()->sort()->values();
        $products = Product::whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $kept = [];
        $total = '0.00';
        foreach ($rows as $key => $row) {
            $prefix = "items.{$key}";
            $old = null;
            if (!empty($row['id'])) {
                $old = $previous->get((int)$row['id']);
                if ($creating || !$old) {
                    throw ValidationException::withMessages([$prefix . '.id' => '订单明细不属于当前订单。']);
                }
            }
            $product = $products->get((int)$row['product_id']);
            if (!$product) {
                throw ValidationException::withMessages([$prefix . '.product_id' => '商品不存在。']);
            }
            $quantity = Decimal::number((string)$row['quantity'], 3, $prefix . '.quantity', true);
            if ($old && (int)$old->product_id === (int)$product->id && $old->sale_unit === $row['sale_unit']) {
                // Historical price is not silently replaced by today's catalog price.
                $quote = [
                    'sale_unit' => $old->sale_unit, 'sale_unit_pieces' => $old->sale_unit_pieces,
                    'unit_price' => $old->unit_price, 'unit_weight_g' => $old->unit_weight_g,
                ];
            } else {
                $quote = ProductPricing::quote($product, $row['sale_unit'], $prefix . '.sale_unit');
            }
            if ((int)$quote['sale_unit_pieces'] > 0 && !Decimal::whole($quantity)) {
                throw ValidationException::withMessages([$prefix . '.quantity' => '按包装件/盒/箱购买时，数量必须是整数。']);
            }
            $amount = Decimal::amount($quantity, $quote['unit_price'], $prefix . '.quantity');
            $total = Decimal::check(bcadd($total, $amount, 2), 2, 'items');
            $values = $quote + ['product_id' => $product->id, 'quantity' => $quantity, 'amount' => $amount];
            if ($old) {
                $old->fill($values)->save();
                $kept[] = $old->id;
            } else {
                $kept[] = $order->items()->create($values)->id;
            }
        }
        $order->items()->whereNotIn('id', $kept)->delete();
        $order->total_amount = $total;
        $order->save();
    }
}
