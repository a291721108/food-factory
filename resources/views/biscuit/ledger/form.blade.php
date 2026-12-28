@extends('biscuit.layout')
@section('title',($record?'修改':'新增').$title)
@section('content')
@php
$catalog=\App\Services\Biscuit\LedgerCatalog::class;
$action=$record?route('biscuit.ledger.'.$key.'.update',$record->id):route('biscuit.ledger.'.$key.'.store');
@endphp
<div class="page-head"><div><a class="back" href="{{ route('biscuit.ledger.'.$key.'.index') }}">← 返回列表</a><h1>{{ $record?'修改':'新增' }}{{ $title }}</h1></div></div>
<form method="post" action="{{ $action }}" enctype="multipart/form-data" data-ledger-form>
    @csrf
    @if($record) @method('PUT') @else <input type="hidden" name="entry_key" value="{{ old('entry_key',$entryKey) }}"> @endif
    <section class="panel form-panel">
        <h2>记录信息</h2>
        <div class="form-grid">
        @foreach($config['fields'] as $f)
            @php
            $name=$f['name'];
            $required=str_starts_with($f['rules'],'required');
            $v=old($name,$record?$catalog::value($record,$name):($f['default']??null));
            $v=is_scalar($v)?$v:null;
            if ($f['type']==='number') $v=\App\Support\Biscuit\NumberDisplay::input($v);
            @endphp
            <div @class(['field','span-all'=>in_array($f['type'],['textarea','file'],true)])>
                <label for="{{ $name }}">{{ $f['label'] }} @if($required)<span class="required">*</span>@endif</label>
                @if($f['type']==='textarea')
                    <textarea id="{{ $name }}" name="{{ $name }}" rows="3" @required($required)>{{ $v }}</textarea>
                @elseif($f['type']==='select')
                    <select id="{{ $name }}" name="{{ $name }}" @required($required)>
                    @foreach($f['options'] as $option=>$label)
                        <option value="{{ $option }}" @selected((string)$v===(string)$option)>{{ $label }}</option>
                    @endforeach
                    </select>
                @elseif($f['type']==='file')
                    <input id="{{ $name }}" name="{{ $name }}" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp">
                    @if($record?->attachment_path)<small><a target="_blank" rel="noopener" href="{{ route('biscuit.ledger.'.$key.'.attachment',$record->id) }}">查看当前附件</a>；不选择文件则保留原附件。</small>@endif
                @else
                    <input id="{{ $name }}" name="{{ $name }}" type="{{ $f['type'] }}" value="{{ $v }}" @required($required) @if(isset($f['step'])) step="{{ $f['step'] }}" @endif>
                @endif
                @if(isset($f['hint']))<small class="muted">{{ $f['hint'] }}</small>@endif
                @error($name)<small class="field-error">{{ $message }}</small>@enderror
            </div>
        @endforeach
        </div>
    </section>

    @if($key==='baking')
        @php
            $rows=old('zones',$catalog::zones($record));
            $rows=is_array($rows)&&count($rows)?$rows:[[]];
        @endphp
        <section class="panel form-panel" data-repeater="zones">
            <div class="ledger-section-head"><h2>温区温度（℃）</h2><button type="button" class="btn" data-add>添加温区</button></div>
            <p class="muted">按实际温区填写，未测量可留空。支持最多20个温区。</p>
            <div data-rows>
            @foreach($rows as $i=>$z)
                @include('biscuit.ledger.zone',['i'=>$i,'z'=>is_array($z)?$z:[]])
            @endforeach
            </div>
            <template data-template>@include('biscuit.ledger.zone',['i'=>'__INDEX__','z'=>[]])</template>
        </section>
    @endif

    @if($key==='energy')
        @php
        $initial=$record?array_intersect_key($record->getAttributes(),array_flip(['meter_no','start_reading','end_reading','reading_unit','start_at','end_at','comparable'])):[['comparable'=>0]];
        if($record) {
            $initial['start_at']=$catalog::value($record,'start_at');
            $initial['end_at']=$catalog::value($record,'end_at');
            $initial['comparable']=$initial['comparable']??0;
            $initial=[$initial];
        }
        $rows=old('meters',$initial);
        $rows=is_array($rows)&&count($rows)?$rows:[[]];
        @endphp
        <section class="panel form-panel" data-repeater="meters" data-locked="{{ $record?'1':'0' }}">
            <div class="ledger-section-head"><h2>电表读数</h2>@unless($record)<button type="button" class="btn" data-add>添加读数项</button>@endunless</div>
            <p class="muted">同一日期可录多项读数。只有确认两次读数可比较且完成读数不小于开始读数时，才计算表显差值。不自动换算或相加为实际用电量。</p>
            <div data-rows>
                @foreach($rows as $i=>$m)
                    @include('biscuit.ledger.meter',['i'=>$i,'m'=>is_array($m)?$m:[],'locked'=>(bool)$record])
                @endforeach
            </div>
            <template data-template>@include('biscuit.ledger.meter',['i'=>'__INDEX__','m'=>[],'locked'=>false])</template>
        </section>
    @endif
    <div class="form-actions"><a class="btn" href="{{ route('biscuit.ledger.'.$key.'.index') }}">取消</a><button type="submit" class="btn primary">保存记录</button></div>
</form>
@endsection
