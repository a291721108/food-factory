@php
$e=$batch->photo_groups[$photoKey]??[];
@endphp
<div class="prod-photos">
@if(!empty($e['measured_time']))<small>实际记录时间：{{ $e['measured_time'] }}</small>@endif
@if(!empty($e['paths']))
@foreach($e['paths'] as $i=>$path)
<a href="{{ route('biscuit.production.photo',[$batch->id,$photoKey,$i]) }}" target="_blank" rel="noopener"><img loading="lazy" src="{{ route('biscuit.production.photo',[$batch->id,$photoKey,$i]) }}" alt="称重或工作照片 {{ $i+1 }}"></a>
@endforeach
@else <small class="muted">无照片{{ !empty($e['missing_reason'])?'：'.$e['missing_reason']:'' }}</small> @endif
</div>
