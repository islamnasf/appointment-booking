@if ($paginator->hasPages())
    <nav class="pagination" role="navigation" aria-label="Pagination">
        <button type="button" wire:click="previousPage" @if ($paginator->onFirstPage()) disabled @endif>Previous</button>

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="muted small" style="align-self:center;">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    <button type="button"
                            wire:click="gotoPage({{ $page }})"
                            class="{{ $page == $paginator->currentPage() ? 'is-active' : '' }}">
                        {{ $page }}
                    </button>
                @endforeach
            @endif
        @endforeach

        <button type="button" wire:click="nextPage" @if (! $paginator->hasMorePages()) disabled @endif>Next</button>
    </nav>
@endif
