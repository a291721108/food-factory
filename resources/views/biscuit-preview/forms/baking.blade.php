@extends('biscuit-preview.layout')
@section('content')
    <div class="page-head">
        <div><h1>新增烘烤记录</h1>
            <p>记录烘烤两温区温度及设备频率。</p></div>
        <div class="actions"><a class="btn secondary" href="{{ route('biscuit.preview.page', ['page'=>'baking']) }}">返回列表</a>
        </div>
    </div>
    <form class="business-form" method="post" enctype="multipart/form-data"
          action="{{ route('biscuit.preview.store', ['page'=>'baking']) }}" data-form="baking">@csrf
        <section class="section">
            <div class="section-h"><span class="section-index">1</span>
                <div><h2>烘烤记录</h2>
                    <p>记录烘烤两温区温度及设备频率。</p></div>
            </div>
            <div class="section-content">
                <div class="fields"><label class="field "><span>记录日期 <i class=required>*</i></span><input
                            type="date" name="record_date" required value="2026-12-25"></label><label
                        class="field "><span>关联生产（选填）</span><select name="production_id">
                            <option value="不关联">不关联</option>
                            <option value="PR-20261225-001">PR-20261225-001</option>
                        </select></label><label class="field "><span>滚印模具 Hz</span><input type="number"
                                                                                              name="roller_mold_hz"
                                                                                              value="" min="0"
                                                                                              step="any"></label><label
                        class="field "><span>滚印输送 Hz</span><input type="number" name="roller_conveyor_hz" value=""
                                                                      min="0" step="any"></label><label
                        class="field "><span>下炉输送 Hz</span><input type="number" name="oven_conveyor_hz" value=""
                                                                      min="0" step="any"></label><label
                        class="field "><span>一温区上火 ℃</span><input type="number" name="zone1_upper_c" value=""
                                                                       min="0" step="any"></label><label class="field "><span>一温区下火 ℃</span><input
                            type="number" name="zone1_lower_c" value="" min="0" step="any"></label><label
                        class="field "><span>二温区上火 ℃</span><input type="number" name="zone2_upper_c" value=""
                                                                       min="0" step="any"></label><label class="field "><span>二温区下火 ℃</span><input
                            type="number" name="zone2_lower_c" value="" min="0" step="any"></label><label
                        class="field full"><span>备注</span><textarea name="remark"></textarea></label></div>
            </div>
        </section>
        <div class="form-footer"><span class="muted small">演示环境 · 提交不会写入真实库存或订单</span>
            <div class="actions"><a class="btn secondary"
                                    href="{{ route('biscuit.preview.page', ['page'=>'baking']) }}">取消</a>
                <button class="btn primary" type="submit">确认提交</button>
            </div>
        </div>
    </form>
@endsection
