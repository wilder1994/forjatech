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
            <p class="pager-info">
                {{ __('Showing') }}
                <strong>{{ $paginator->firstItem() }}</strong>
                {{ __('to') }}
                <strong>{{ $paginator->lastItem() }}</strong>
                {{ __('of') }}
                <strong>{{ $paginator->total() }}</strong>
                {{ __('results') }}
            </p>
            <div class="pager-pages">
                @if ($paginator->onFirstPage())
                    <span class="pager-btn is-disabled" aria-disabled="true">{{ __('pagination.previous') }}</span>
                @else
                    <button type="button" class="pager-btn" wire:click="previousPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled">{{ __('pagination.previous') }}</button>
                @endif

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="pager-btn is-disabled">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span class="pager-btn is-active" aria-current="page">{{ $page }}</span>
                            @else
                                <button type="button" class="pager-btn" wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" aria-label="{{ __('Go to page :page', ['page' => $page]) }}">{{ $page }}</button>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                @if ($paginator->hasMorePages())
                    <button type="button" class="pager-btn" wire:click="nextPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled">{{ __('pagination.next') }}</button>
                @else
                    <span class="pager-btn is-disabled" aria-disabled="true">{{ __('pagination.next') }}</span>
                @endif
            </div>
        </nav>
    @endif
</div>
