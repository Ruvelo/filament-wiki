<?php

declare(strict_types=1);

namespace Ruvelo\FilamentWiki\Resources\PageResource\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRelatedRecords;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Ruvelo\FilamentWiki\Resources\PageResource;
use Ruvelo\FilamentWiki\WikiPlugin;
use Ruvelo\Wiki\Models\Grant;
use Ruvelo\Wiki\Models\Page;
use Ruvelo\Wiki\Models\Revision;
use Ruvelo\Wiki\Support\Diff;
use Ruvelo\Wiki\Wiki;

/**
 * Every saved version of a page, what changed in each, and a way back.
 */
class PageHistory extends ManageRelatedRecords
{
    protected static string $resource = PageResource::class;

    protected static string $relationship = 'revisions';

    public static function getNavigationLabel(): string
    {
        return __('filament-wiki::wiki.pages.history_nav');
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        // The history shows every version's text: only for pages the user
        // may read.
        return $record instanceof Page
            && PageResource::canViewAny()
            && Wiki::can(Filament::auth()->user(), Grant::VIEW, $record);
    }

    public function getTitle(): string
    {
        return __('filament-wiki::wiki.pages.history', ['title' => $this->page()->title]);
    }

    public function getBreadcrumb(): string
    {
        return __('filament-wiki::wiki.pages.history_nav');
    }

    public function table(Table $table): Table
    {
        $current = $this->page()->currentRevisionId();

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('author'))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label(__('filament-wiki::wiki.history.revision'))
                    ->formatStateUsing(fn (int|string $state): string => '#'.$state)
                    ->badge()
                    ->color(fn (Revision $record): string => $record->id === $current ? 'primary' : 'gray')
                    ->description(fn (Revision $record): ?string => $record->id === $current ? (string) __('filament-wiki::wiki.history.current') : null),
                TextColumn::make('created_at')
                    ->label(__('filament-wiki::wiki.history.saved'))
                    ->since()
                    ->dateTimeTooltip(),
                TextColumn::make('author')
                    ->label(__('filament-wiki::wiki.table.by'))
                    ->state(fn (Revision $record): ?string => $record->authorName())
                    ->placeholder(__('filament-wiki::wiki.table.unknown')),
                TextColumn::make('summary')
                    ->label(__('filament-wiki::wiki.history.summary'))
                    ->placeholder(__('filament-wiki::wiki.history.no_summary'))
                    ->wrap(),
            ])
            ->recordActions([
                $this->changesAction(),
                $this->restoreAction($current),
            ])
            ->emptyStateHeading(__('filament-wiki::wiki.history.empty'));
    }

    protected function changesAction(): Action
    {
        return Action::make('changes')
            ->label(__('filament-wiki::wiki.actions.view_changes'))
            ->icon(Heroicon::OutlinedDocumentMagnifyingGlass)
            ->color('gray')
            ->modalHeading(fn (Revision $record): string => __('filament-wiki::wiki.history.revision_heading', ['id' => $record->id]))
            ->modalDescription(fn (Revision $record): string => trim(($record->authorName() ?? __('filament-wiki::wiki.history.someone')).', '.$record->created_at->toDayDateTimeString().($record->summary ? ' · '.$record->summary : '')))
            ->modalContent(fn (Revision $record): View => $this->diffView($record))
            ->modalWidth(Width::FourExtraLarge)
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('filament-wiki::wiki.actions.close'));
    }

    protected function restoreAction(?int $current): Action
    {
        return Action::make('restore')
            ->label(__('filament-wiki::wiki.actions.restore'))
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->requiresConfirmation()
            ->modalHeading(fn (Revision $record): string => __('filament-wiki::wiki.actions.restore_heading', ['id' => $record->id]))
            ->modalDescription(__('filament-wiki::wiki.actions.restore_description'))
            ->modalSubmitActionLabel(__('filament-wiki::wiki.actions.restore_submit'))
            ->visible(fn (Revision $record): bool => $record->id !== $current && PageResource::canEdit($this->page()))
            ->action(function (Revision $record): void {
                // Same as the wiki's own restore: a new revision with the old content.
                $this->page()->commit($record->title, $record->body, __('filament-wiki::wiki.summary.restored', ['id' => $record->id]), Filament::auth()->user());

                Notification::make()->success()->title(__('filament-wiki::wiki.notifications.restored', ['id' => $record->id]))->send();

                $this->redirect(WikiPlugin::get()->hasReader()
                    ? PageResource::getUrl('view', ['record' => $this->page()])
                    : PageResource::getUrl('history', ['record' => $this->page()]));
            });
    }

    protected function diffView(Revision $revision): View
    {
        $previous = $revision->previous();
        $ops = Diff::lines($previous->body ?? '', $revision->body);

        return view('filament-wiki::diff', [
            'revision' => $revision,
            'previous' => $previous,
            'diff' => Diff::collapse($ops),
            'stats' => Diff::stats($ops),
        ]);
    }

    private function page(): Page
    {
        /** @var Page */
        return $this->getOwnerRecord();
    }
}
