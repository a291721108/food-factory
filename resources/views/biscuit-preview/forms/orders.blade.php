@extends('biscuit-preview.layout')
@section('content')
    <div class="page-head">
        <div><h1>新增订单</h1>
            <p>按客户订单管理需求、交期、数量、销售价格及履约状态。</p></div>
        <div class="actions"><a class="btn secondary" href="{{ route('biscuit.preview.page', ['page'=>'orders']) }}">返回列表</a>
        </div>
    </div>
    <form class="business-form" method="post" enctype="multipart/form-data"
          action="{{ route('biscuit.preview.store', ['page'=>'orders']) }}" data-form="orders">@csrf
        <section class="section">
            <div class="section-h"><span class="section-index">1</span>
                <div><h2>订单信息</h2>
                    <p>订单统一录入，支持线上与线下渠道。</p></div>
            </div>
            <div class="section-content">
                <div class="fields"><label class="field "><span>客户名称 <i class=required>*</i></span><input
                            type="text" name="customer_name" required value=""></label><label
                        class="field "><span>订单渠道</span><select name="channel">
                            <option value="线上电商">线上电商</option>
                            <option value="线下客户">线下客户</option>
                            <option value="其他">其他</option>
                        </select></label><label class="field "><span>联系电话</span><input type="text"
                                                                                           name="customer_phone"
                                                                                           value=""></label><label
                        class="field "><span>下单日期 <i class=required>*</i></span><input type="date" name="ordered_at"
                                                                                           required value="2026-12-25"></label><label
                        class="field "><span>要求交付日期 <i class=required>*</i></span><input type="date"
                                                                                               name="due_date" required
                                                                                               value="2026-12-25"></label><label
                        class="field "><span>外部订单号</span><input type="text" name="external_order_no"
                                                                     value=""></label><label class="field full"><span>收货地址</span><input
                            type="text" name="customer_address" value=""></label></div>
            </div>
        </section>
        <section class="section">
            <div class="section-h"><span class="section-index">2</span>
                <div><h2>商品明细</h2>
                    <p>数量 × 单价自动计算，销售单位与规格保留快照。</p></div>
            </div>
            <div class="section-content">
                <div class="repeat-list" data-repeat="items">
                    <div class="entry-header entry-order">
                        <span>商品 / 销售规格</span><span>订购数量</span><span>单价（元）</span><span>金额（元）</span><span></span>
                    </div>
                    <div data-rows>{initial}</div>
                    <template>{make("__I__")}</template>
                    <button type="button" class="btn ghost sm" data-add>＋ 添加一行</button>
                </div>
                <div class="summary-strip"><span>订单合计</span><strong data-order-total>¥132.00</strong><span>预计净重 <b
                            data-order-weight>2,000 g</b></span></div>
            </div>
        </section>
        <section class="section">
            <div class="section-h"><span class="section-index">3</span>
                <div><h2>备注</h2>
                    <p></p></div>
            </div>
            <div class="section-content">
                <div class="fields"><label class="field full"><span>订单备注</span><textarea
                            name="remark"></textarea></label></div>
            </div>
        </section>
        <div class="form-footer"><span class="muted small">演示环境 · 提交不会写入真实库存或订单</span>
            <div class="actions"><a class="btn secondary"
                                    href="{{ route('biscuit.preview.page', ['page'=>'orders']) }}">取消</a>
                <button class="btn primary" type="submit">确认提交</button>
            </div>
        </div>
    </form>
@endsection
