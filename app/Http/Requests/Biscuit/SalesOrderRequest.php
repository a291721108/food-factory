<?php

namespace App\Http\Requests\Biscuit;

use Illuminate\Foundation\Http\FormRequest;

class SalesOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Access controlled by the route's middleware and project permissions.
    }

    public function rules(): array
    {
        return [
            'order_no' => [$this->isMethod('post') ? 'required' : 'nullable', 'regex:/^SO-\d{8}-[A-Z0-9]{16}$/D'],
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'customer_address' => ['nullable', 'string', 'max:500'],
            'channel' => ['nullable', 'string', 'max:40'],
            'external_order_no' => ['nullable', 'string', 'max:100'],
            'ordered_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'remark' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.id' => ['nullable', 'integer', 'min:1', 'distinct'],
            'items.*.product_id' => ['required', 'integer', 'min:1'],
            'items.*.sale_unit' => ['required', 'string', 'max:12'],
            'items.*.quantity' => ['required', 'regex:/^\d+(?:\.\d{1,3})?$/D'],
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_name' => '客户名称', 'ordered_at' => '下单时间',
            'due_date' => '交期', 'items' => '商品明细',
            'items.*.product_id' => '商品', 'items.*.sale_unit' => '销售单位',
            'items.*.quantity' => '数量',
        ];
    }
}
