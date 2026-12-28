<div class="list-foot">
    <span>共 {{ $paginator->total() }} 条 · 第 {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }} 页</span>
    <div class="actions">
        @if($paginator->previousPageUrl())<a class="btn secondary sm" href="{{ $paginator->previousPageUrl() }}">上一页</a>@endif
        @if($paginator->nextPageUrl())<a class="btn secondary sm" href="{{ $paginator->nextPageUrl() }}">下一页</a>@endif
    </div>
</div>
