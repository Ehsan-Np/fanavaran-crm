@if ($paginator->hasPages())
<nav class="pagination" role="navigation" aria-label="صفحه‌بندی" style="display:flex;gap:6px;margin-top:14px;direction:rtl">
    @if ($paginator->onFirstPage())
        <span style="padding:6px 12px;border:1px solid var(--border,#e2e8f0);border-radius:5px;color:#a0aec0;font-size:13px">→ قبلی</span>
    @else
        <a href="{{ $paginator->previousPageUrl() }}" rel="prev" style="padding:6px 12px;border:1px solid var(--border,#e2e8f0);border-radius:5px;text-decoration:none;color:var(--navy,#1e3a5f);font-size:13px">→ قبلی</a>
    @endif

    @if ($paginator->hasMorePages())
        <a href="{{ $paginator->nextPageUrl() }}" rel="next" style="padding:6px 12px;border:1px solid var(--border,#e2e8f0);border-radius:5px;text-decoration:none;color:var(--navy,#1e3a5f);font-size:13px">بعدی ←</a>
    @else
        <span style="padding:6px 12px;border:1px solid var(--border,#e2e8f0);border-radius:5px;color:#a0aec0;font-size:13px">بعدی ←</span>
    @endif
</nav>
@endif
