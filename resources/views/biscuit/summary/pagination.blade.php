@if($pager->hasPages())
<div class="pagination"><span>共 {{ $pager->total() }} 条 · 第 {{ $pager->currentPage() }} / {{ $pager->lastPage() }} 页</span><div class="actions">
    @if($pager->previousPageUrl())
    <a class="btn" href="{{ $pager->previousPageUrl() }}">上一页</a>
    @endif
    @if($pager->nextPageUrl())
    <a class="btn" href="{{ $pager->nextPageUrl() }}">下一页</a>
    @endif
</div></div>
@endif
