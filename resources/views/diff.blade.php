{{-- The changes a revision made, line by line. $diff comes from Ruvelo\Wiki\Support\Diff::collapse(). --}}
<div class="fi-wiki-changes">
    <p class="fi-wiki-changes-head">
        <span>{{ $previous ? __('filament-wiki::wiki.history.changes_since', ['id' => $previous->id]) : __('filament-wiki::wiki.history.first_version') }}</span>
        <span class="fi-wiki-add">+{{ $stats['added'] }}</span>
        <span class="fi-wiki-del">−{{ $stats['removed'] }}</span>
    </p>

    @if ($previous && $previous->title !== $revision->title)
        <p>{{ __('filament-wiki::wiki.history.renamed', ['from' => $previous->title, 'to' => $revision->title]) }}</p>
    @endif

    @if ($stats['added'] + $stats['removed'] === 0)
        <p class="fi-wiki-muted">{{ __('filament-wiki::wiki.history.text_unchanged') }}</p>
    @else
        <div class="fi-wiki-diff" role="table" aria-label="{{ __('filament-wiki::wiki.history.line_changes') }}">
            @foreach ($diff as [$op, $line])
                @if ($op === '…')
                    <div role="row" class="fi-wiki-diff-skip">{{ trans_choice('filament-wiki::wiki.history.unchanged_lines', $line) }}</div>
                @else
                    <div role="row" class="{{ ['+' => 'fi-wiki-diff-add', '-' => 'fi-wiki-diff-del', ' ' => 'fi-wiki-diff-eq'][$op] }}"><span aria-label="{{ ['+' => __('filament-wiki::wiki.history.added'), '-' => __('filament-wiki::wiki.history.removed'), ' ' => __('filament-wiki::wiki.history.unchanged')][$op] }}">{{ $op }}</span> {{ $line }}</div>
                @endif
            @endforeach
        </div>
    @endif
</div>
