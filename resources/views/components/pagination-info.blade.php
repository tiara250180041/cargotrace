@props(['paginator'])
<div class="mt-4 flex flex-col items-center justify-between gap-3 text-sm text-slate-500 sm:flex-row">
    <span>Menampilkan {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} dari {{ $paginator->total() }}</span>
    <div>{{ $paginator->links() }}</div>
</div>
