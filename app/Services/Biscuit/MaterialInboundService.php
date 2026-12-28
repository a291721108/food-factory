<?php

namespace App\Services\Biscuit;

use App\Models\Biscuit\Material;
use App\Models\Biscuit\MaterialInbound;
use App\Models\Biscuit\SalesOrder;
use App\Models\Biscuit\StockBatch;
use App\Models\Biscuit\StockLog;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class MaterialInboundService
{
    public function create(array $data, ?int $operatorId): array
    {
        Decimal::ensureBcMath();
        $receiptNo = $data['receipt_no'];
        $posted = (int)($data['posted_stock'] ?? 1) === 1;
        if (!$posted && !empty($data['order_id'])) {
            throw ValidationException::withMessages(['order_id'=>'历史台账不关联当前待执行订单，避免影响订单状态。']);
        }
        $exists = fn() => MaterialInbound::where('receipt_no', $receiptNo)->exists();
        if ($exists()) {
            return [$receiptNo, false];
        }
        if (!empty($data['inbound_at']) && substr($data['inbound_at'], 0, 10) !== $data['inbound_date']) {
            throw ValidationException::withMessages(['inbound_at' => '到货时间必须与实际到货日期一致。']);
        }
        if ($data['inbound_date'] > now()->toDateString()) {
            throw ValidationException::withMessages(['inbound_date' => '实际到货日期不能晚于今天。']);
        }
        $total = Decimal::optional($data['receipt_total_cost'] ?? null, 2, 'receipt_total_cost');
        try {
            DB::transaction(function () use ($data, $receiptNo, $total, $operatorId, $posted) {
                if (!empty($data['order_id'])) {
                    $order = SalesOrder::whereKey((int)$data['order_id'])->lockForUpdate()->first();
                    if (!$order || !in_array((int)$order->status, [SalesOrder::PENDING, SalesOrder::PARTIAL], true)) {
                        throw ValidationException::withMessages(['order_id' => '所选订单不存在或已结束。']);
                    }
                }
                $ids = collect($data['materials'])->pluck('material_id')->map(fn($id) => (int)$id)->unique()->sort()->values();
                $materials = Material::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $i = 0;
                foreach ($data['materials'] as $key => $row) {
                    $i++;
                    $path = "materials.{$key}";
                    $material = $materials->get((int)$row['material_id']);
                    if (!$material || (int)$material->status !== Material::ENABLED) {
                        throw ValidationException::withMessages([$path . '.material_id' => '物料不存在或已停用。']);
                    }
                    $supplier = $row['supplier_name'] ?? $data['supplier_name'] ?? null;
                    if ($posted && (int)$data['source_type'] === MaterialInbound::SOURCE_PURCHASE && !$supplier) {
                        throw ValidationException::withMessages([$path.'.supplier_name'=>'采购入库须填写本行供应商，或填写默认供应商。']);
                    }
                    $input = Decimal::optional($row['input_qty'] ?? null, 3, $path.'.input_qty', true);
                    $unit = $row['input_unit'] ?? null;
                    if ($posted && ($input === null || !$unit || $unit === '未知')) {
                        throw ValidationException::withMessages([$path.'.input_qty'=>'正式入库必须核实数量及单位；无法核实时选择仅历史台账。']);
                    }
                    if (!$posted && $input === null && trim((string)($row['quantity_raw']??''))==='') {
                        throw ValidationException::withMessages([$path.'.quantity_raw'=>'历史台账请填写原数量或数量原文。']);
                    }
                    $actual = $posted ? $this->actualQty($material, $row, $input, $path) : null;
                    $required = Decimal::optional($row['required_qty'] ?? null, 3, $path . '.required_qty');
                    $extra = Decimal::optional($row['extra_qty'] ?? null, 3, $path . '.extra_qty', true);
                    if ($material->base_unit === 'pcs') {
                        foreach ([$actual, $required, $extra] as $value) {
                            if ($value !== null && !Decimal::whole($value)) {
                                throw ValidationException::withMessages([$path . '.actual_qty' => '包材按件计量，基础数量必须为整数。']);
                            }
                        }
                    }
                    $rowCost = Decimal::optional($row['total_cost'] ?? null, 2, $path . '.total_cost');
                    if ($total !== null && $rowCost !== null) {
                        throw ValidationException::withMessages([$path . '.total_cost' => '到货总金额和分项金额只能填写一种口径。']);
                    }
                    if ($posted) {
                        if (!isset($row['quality_status'])) throw ValidationException::withMessages([$path.'.quality_status'=>'正式入库必须选择库存质量状态。']);
                        $this->validateQuality($data, $row, $material, $path);
                    }

                    $inbound = MaterialInbound::create(Arr::only($row, [
                        'manufacturer_name','supplier_batch_no','batch_raw','manufactured_on',
                        'expires_on','shelf_life_text','quality_note','report_no','report_url','remark',
                        'material_name_raw','quantity_raw','stock_snapshot_text','stock_snapshot_on','report_text',
                    ]) + [
                        'inbound_no' => $receiptNo . '-' . str_pad((string)$i, 3, '0', STR_PAD_LEFT),
                        'receipt_no' => $receiptNo, 'order_id' => $data['order_id'] ?? null,
                        'material_id' => $material->id, 'supplier_name' => $supplier, 'posted_stock'=>$posted ? 1 : 0,
                        'inbound_date' => $data['inbound_date'],
                        'inbound_at' => !empty($data['inbound_at']) ? str_replace('T', ' ', $data['inbound_at']) . ':00' : null,
                        'source_type' => $data['source_type'], 'input_qty' => $input, 'input_unit' => $unit,
                        'required_qty' => $required, 'extra_qty' => $extra, 'actual_qty' => $actual,
                        'total_cost' => $rowCost, 'receipt_total_cost' => $i === 1 ? $total : null,
                        'status' => MaterialInbound::VALID, 'operator_id' => $operatorId,
                    ]);
                    if ($posted) $this->postStock($inbound, $material, (int)$row['quality_status'], $operatorId);
                }
            }, 3);
        } catch (QueryException $e) {
            // Each group starts with the same unique inbound_no (...-001).
            if ((int)($e->errorInfo[1] ?? 0) === 1062 && $exists()) {
                return [$receiptNo, false];
            }
            throw $e;
        }
        return [$receiptNo, true];
    }

    private function actualQty(Material $material, array $row, string $input, string $path): string
    {
        $unit = $row['input_unit'];
        $factors = ['g' => '1', 'kg' => '1000', '斤' => '500'];
        $given = Decimal::optional($row['actual_qty'] ?? null, 3, $path . '.actual_qty', true);
        if ($material->base_unit === 'g') {
            if (isset($factors[$unit])) {
                $actual = Decimal::check(bcmul($input, $factors[$unit], 3), 3, $path . '.actual_qty', true);
            } else {
                // A bag/container or L is not an authoritative conversion to grams.
                if ($given === null) {
                    throw ValidationException::withMessages([$path . '.actual_qty' => '请填写现场核实后的实际克重。']);
                }
                $actual = $given;
            }
        } elseif ($material->base_unit === 'pcs') {
            if (isset($factors[$unit]) || $unit === 'L') {
                throw ValidationException::withMessages([$path . '.input_unit' => '包材入库应按实际件数或实物包装单位记录。']);
            }
            if (in_array($unit,['pcs','个'],true)) {
                $actual = $input;
            } else {
                if ($given === null) {
                    throw ValidationException::withMessages([$path . '.actual_qty' => '请填写实点包材总件数。']);
                }
                $actual = $given;
            }
        } else {
            throw ValidationException::withMessages([$path . '.material_id' => '物料基础单位不是 g 或 pcs。']);
        }
        if ($given !== null && bccomp($given, $actual, 3) !== 0) {
            throw ValidationException::withMessages([$path . '.actual_qty' => '基础数量与原单位换算不一致。']);
        }
        return $actual;
    }

    private function validateQuality(array $data, array $row, Material $material, string $path): void
    {
        $manufactured = $row['manufactured_on'] ?? null;
        $expires = $row['expires_on'] ?? null;
        if ($manufactured && $manufactured > $data['inbound_date']) {
            throw ValidationException::withMessages([$path . '.manufactured_on' => '生产日期不能晚于实际到货日期。']);
        }
        if ($manufactured && $expires && $expires < $manufactured) {
            throw ValidationException::withMessages([$path . '.expires_on' => '到期日期不能早于生产日期。']);
        }
        if ((int)$row['quality_status'] !== StockBatch::AVAILABLE) {
            return;
        }
        if ($expires && $expires < now()->toDateString()) {
            throw ValidationException::withMessages([$path . '.expires_on' => '已过期物料不能设为可用。']);
        }
        // Conservative initial rule: food must have a verified expiry and known source to release.
        if ((int)$material->type === Material::FOOD) {
            if (!$expires) {
                throw ValidationException::withMessages([$path . '.expires_on' => '食品原料须核实到期日才能设为可用。']);
            }
            if ((int)$data['source_type'] === MaterialInbound::SOURCE_PURCHASE && empty($row['supplier_batch_no'])) {
                throw ValidationException::withMessages([$path . '.supplier_batch_no' => '采购食品须核实真实厂家/供应商批号才能设为可用。']);
            }
            if ((int)$data['source_type'] !== MaterialInbound::SOURCE_PURCHASE && empty($row['supplier_batch_no']) && empty($row['batch_raw'])) {
                throw ValidationException::withMessages([$path . '.batch_raw' => '请填可核实的内部来源或期初批次凭证。']);
            }
        }
    }

    private function postStock(MaterialInbound $inbound, Material $material, int $qualityStatus, ?int $operatorId): void
    {
        $stock = StockBatch::create([
            'lot_no' => ($material->type === Material::FOOD ? 'RM-' : 'PK-') . $inbound->inbound_no,
            'type' => $material->type === Material::FOOD ? StockBatch::RAW : StockBatch::PACKAGING,
            'source_type' => StockBatch::SOURCE_INBOUND, 'source_id' => $inbound->id,
            'material_id' => $material->id, 'produced_on' => $inbound->manufactured_on,
            'expires_on' => $inbound->expires_on, 'base_unit' => $material->base_unit,
            'in_qty' => $inbound->actual_qty, 'remain_qty' => $inbound->actual_qty,
            'quality_status' => $qualityStatus, 'status' => StockBatch::VALID,
            'stocked_date' => $inbound->inbound_date, 'stocked_at' => $inbound->inbound_at,
        ]);
        StockLog::create([
            'stock_id' => $stock->id, 'op_key' => 'INBOUND:' . $inbound->id . ':POST',
            'biz_type' => 'INBOUND', 'biz_id' => $inbound->id,
            'change_qty' => $inbound->actual_qty, 'before_qty' => '0.000', 'after_qty' => $inbound->actual_qty,
            'business_date' => $inbound->inbound_date, 'business_at' => $inbound->inbound_at,
            'operator_id' => $operatorId,
        ]);
    }

    public function reverse(string $receiptNo, string $reason, ?int $operatorId): bool
    {
        Decimal::ensureBcMath();
        return DB::transaction(function () use ($receiptNo, $reason, $operatorId) {
            $lines = MaterialInbound::where('receipt_no', $receiptNo)->orderBy('id')->lockForUpdate()->get();
            abort_if($lines->isEmpty(), 404);
            if ($lines->every(fn($line) => (int)$line->status === MaterialInbound::REVERSED)) {
                return false;
            }
            if ($lines->contains(fn($line) => (int)$line->status !== MaterialInbound::VALID)) {
                throw ValidationException::withMessages(['reason' => '单据包含不同状态的明细，请人工核查。']);
            }
            if ($lines->every(fn($line)=>(int)$line->posted_stock===0)) {
                if (StockBatch::where('source_type',StockBatch::SOURCE_INBOUND)->whereIn('source_id',$lines->pluck('id'))->exists()) {
                    throw ValidationException::withMessages(['reason'=>'历史台账存在异常库存关联，请人工核查。']);
                }
                foreach ($lines as $line) $line->update(['status'=>MaterialInbound::REVERSED,'void_reason'=>$reason]);
                return true;
            }
            if ($lines->contains(fn($line)=>(int)$line->posted_stock!==1)) {
                throw ValidationException::withMessages(['reason'=>'单据登记方式混合，禁止直接冲销。']);
            }
            $stocks = StockBatch::where('source_type', StockBatch::SOURCE_INBOUND)
                ->whereIn('source_id', $lines->pluck('id'))->orderBy('id')->lockForUpdate()->get()->groupBy('source_id');
            foreach ($lines as $line) {
                $matched = $stocks->get($line->id);
                if (!$matched || $matched->count() !== 1) {
                    throw ValidationException::withMessages(['reason' => '库存来源关系不完整，禁止冲销。']);
                }
                $stock = $matched->first();
                $logs = StockLog::where('stock_id', $stock->id)->lockForUpdate()->get();
                if ((int)$stock->status !== StockBatch::VALID || bccomp($stock->remain_qty, $stock->in_qty, 3) !== 0
                    || $logs->count() !== 1 || $logs->first()->op_key !== 'INBOUND:' . $line->id . ':POST'
                    || $logs->first()->biz_type !== 'INBOUND' || (int)$logs->first()->biz_id !== (int)$line->id
                    || bccomp($logs->first()->before_qty, '0', 3) !== 0
                    || bccomp($logs->first()->change_qty, $stock->in_qty, 3) !== 0
                    || bccomp($logs->first()->after_qty, $stock->in_qty, 3) !== 0
                    || bccomp($line->actual_qty, $stock->in_qty, 3) !== 0
                    || StockBatch::where('source_type', StockBatch::SOURCE_TRANSFER)->where('source_id', $stock->id)->exists()) {
                    throw ValidationException::withMessages(['reason' => '库存已有变动或关联数据异常，不能直接冲销。']);
                }
                foreach (['production_input', 'shipment_item'] as $table) {
                    if (Schema::hasTable($table) && DB::table($table)->where('stock_id', $stock->id)->exists()) {
                        throw ValidationException::withMessages(['reason' => '该库存已被后续业务引用，不能直接冲销。']);
                    }
                }
            }
            foreach ($lines as $line) {
                $stock = $stocks->get($line->id)->first();
                StockLog::create([
                    'stock_id' => $stock->id, 'op_key' => 'INBOUND:' . $line->id . ':REVERSE',
                    'biz_type' => 'REVERSE', 'biz_id' => $line->id,
                    'change_qty' => bcsub('0', $stock->remain_qty, 3),
                    'before_qty' => $stock->remain_qty, 'after_qty' => '0.000',
                    'business_date' => now()->toDateString(), 'business_at' => now(),
                    'operator_id' => $operatorId, 'remark' => $reason,
                ]);
                $stock->update(['remain_qty' => '0.000', 'status' => StockBatch::REVERSED, 'quality_status' => StockBatch::UNAVAILABLE]);
                $line->update(['status' => MaterialInbound::REVERSED,'void_reason'=>$reason]);
            }
            return true;
        }, 3);
    }
}
