@if ($paginator->hasPages())
<nav class="pagination" role="navigation" aria-label="صفحه‌بندی" style="display:flex;gap:6px;margin-top:14px;flex-wrap:wrap;align-items:center;direction:rtl">
    {{-- دکمه صفحه قبل --}}
    @if ($paginator->onFirstPage())
        <span style="padding:6px 12px;border:1px solid var(--border,#e2e8f0);border-radius:5px;color:#a0aec0;font-size:13px">→ قبلی</span>
    @else
        <a href="{{ $paginator->previousPageUrl() }}" rel="prev" style="padding:6px 12px;border:1px solid var(--border,#e2e8f0);border-radius:5px;text-decoration:none;color:var(--navy,#1e3a5f);font-size:13px">→ قبلی</a>
    @endif

    {{-- شماره صفحات --}}
    @foreach ($elements as $element)
        @if (is_string($element))
            <span style="padding:6px 10px;color:#a0aec0;font-size:13px">{{ $element }}</span>
        @endif
        @if (is_array($element))
            @foreach ($element as $page => $url)
                @if ($page == $paginator->currentPage())
                    <span aria-current="page" style="padding:6px 12px;border:1px solid var(--navy,#1e3a5f);background:var(--navy,#1e3a5f);color:#fff;border-radius:5px;font-size:13px;font-weight:700">{{ $page }}</span>
                @else
                    <a href="{{ $url }}" style="padding:6px 12px;border:1px solid var(--border,#e2e8f0);border-radius:5px;text-decoration:none;color:var(--navy,#1e3a5f);font-size:13px">{{ $page }}</a>
                @endif
            @endforeach
        @endif
    @endforeach

    {{-- دکمه صفحه بعد --}}
    @if ($paginator->hasMorePages())
        <a href="{{ $paginator->nextPageUrl() }}" rel="next" style="padding:6px 12px;border:1px solid var(--border,#e2e8f0);border-radius:5px;text-decoration:none;color:var(--navy,#1e3a5f);font-size:13px">بعدی ←</a>
    @else
        <span style="padding:6px 12px;border:1px solid var(--border,#e2e8f0);border-radius:5px;color:#a0aec0;font-size:13px">بعدی ←</span>
    @endif

    {{-- شمارنده نتایج --}}
    <span style="margin-right:auto;font-size:12px;color:var(--muted,#718096)">
        نمایش
        @if ($paginator->firstItem())
            {{ $paginator->firstItem() }} تا {{ $paginator->lastItem() }}
        @else
            {{ $paginator->count() }}
        @endif
        از {{ $paginator->total() }} مورد
    </span>
</nav>
@endif
