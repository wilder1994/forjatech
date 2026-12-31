@php
if (! isset($scrollTo)) {
    $scrollTo = 'body';
}

$scrollIntoViewJsSnippet = ($scrollTo !== false)
    ? <<<JS
       (\$el.closest('{$scrollTo}') || document.querySelector('{$scrollTo}')).scrollIntoView()
    JS
    : '';
@endphp

<div>
    @if ($paginator->hasPages())
        <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="pager">
            <div class="pager-pages">
                @if ($paginator->onFirstPage())
                    <span class="pager-btn is-disabled" aria-disabled="true">{{ __('pagination.previous') }}</span>
                @else
                    <button type="button" class="pager-btn" wire:click="previousPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled">{{ __('pagination.previous') }}</button>
                @endif

                @if ($paginator->hasMorePages())
                    <button type="button" class="pager-btn" wire:click="nextPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled">{{ __('pagination.next') }}</button>
                @else
                    <span class="pager-btn is-disabled" aria-disabled="true">{{ __('pagination.next') }}</span>
                @endif
            </div>
        </nav>
    @endif
</div>
