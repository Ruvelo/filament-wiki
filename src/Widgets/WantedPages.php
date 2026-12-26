<?php

declare(strict_types=1);

namespace Ruvelo\FilamentWiki\Widgets;

use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Ruvelo\FilamentWiki\Resources\PageResource;
use Ruvelo\FilamentWiki\Support\WantedPages as Wanted;

/**
 * Pages people link to that don't exist yet: the red links, most wanted first.
 */
class WantedPages extends TableWidget
{
    protected static ?int $sort = 20;

    public int $limit = 5;

    public static function canView(): bool
    {
        return PageResource::canViewAny();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('filament-wiki::wiki.widgets.wanted'))
            ->description(__('filament-wiki::wiki.widgets.wanted_description'))
            ->records(fn (): array => Wanted::top($this->limit))
            ->paginated(false)
            ->columns([
                TextColumn::make('title')
                    ->label(__('filament-wiki::wiki.widgets.page'))
                    ->weight('medium')
                    ->color('danger'),
                TextColumn::make('links')
                    ->label(__('filament-wiki::wiki.widgets.linked_from'))
                    ->formatStateUsing(fn (int $state): string => trans_choice('filament-wiki::wiki.widgets.linked_from_count', $state)),
            ])
            ->recordActions([
                Action::make('write')
                    ->label(__('filament-wiki::wiki.actions.write_it'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->url(fn (array $record): string => PageResource::getUrl('create', ['title' => $record['title']]))
                    ->visible(fn (): bool => PageResource::canCreate()),
            ])
            ->emptyStateHeading(__('filament-wiki::wiki.widgets.wanted_empty_heading'))
            ->emptyStateDescription(__('filament-wiki::wiki.widgets.wanted_empty_description'));
    }
}
