<nav class="ledger-tabs" aria-label="日常管理分类">
@foreach($types as $key=>$label)
<a class="btn {{ $key===$type?'primary':'secondary' }}" href="{{ route('biscuit.daily.index',['type'=>$key]) }}">{{ $label }}</a>
@endforeach
</nav>
