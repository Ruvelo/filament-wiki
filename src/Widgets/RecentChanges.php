<?php

declare(strict_types=1);

namespace Ruvelo\FilamentWiki\Widgets;

use Filament\Facades\Filament;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Ruvelo\FilamentWiki\Resources\PageResource;
use Ruvelo\Wiki\Models\Page;
use Ruvelo\Wiki\Models\Revision;

/**
 * The latest saves across the wiki, newest first.
 */
class RecentChanges extends TableWidget
{
    protected static ?int $sort = 21;

    protected int|string|array $columnSpan = 'full';

    public int $limit = 8;

    public static function canView(): bool
    {
        return PageResource::canViewAny();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('filament-wiki::wiki.widgets.recent'))
            // Only saves to pages the user may see: a private page's title
            // stays private.
            ->query(fn (): Builder => Revision::query()
                ->whereIn('page_id', Page::query()->visibleTo(Filament::auth()->user())->select('id')->toBase())
                ->with(['page:id,title,slug', 'author'])
                ->select(['id', 'page_id', 'title', 'summary', 'user_id', 'created_at'])
                ->orderByDesc('id')
                ->limit($this->limit))
            ->paginated(false)
            ->columns([
                TextColumn::make('page.title')
                    ->label(__('filament-wiki::wiki.widgets.page'))
                    ->weight('medium')
                    ->description(fn (Revision $record): ?string => $record->summary),
                TextColumn::make('author')
                    ->label(__('filament-wiki::wiki.widgets.by'))
                    ->state(fn (Revision $record): ?string => $record->authorName())
                    ->placeholder(__('filament-wiki::wiki.widgets.unknown')),
                TextColumn::make('created_at')
                    ->label(__('filament-wiki::wiki.widgets.when'))
                    ->since()
                    ->dateTimeTooltip(),
            ])
            ->recordUrl(fn (Revision $record): ?string => $record->page === null ? null : PageResource::pageUrl($record->page->slug))
            ->emptyStateHeading(__('filament-wiki::wiki.widgets.recent_empty_heading'))
            ->emptyStateDescription(__('filament-wiki::wiki.widgets.recent_empty_description'));
    }
}
