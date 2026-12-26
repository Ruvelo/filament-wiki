<?php

declare(strict_types=1);

namespace Ruvelo\FilamentWiki\Resources\PageResource\Pages;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Ruvelo\FilamentWiki\Resources\PageResource;
use Ruvelo\FilamentWiki\WikiPlugin;
use Ruvelo\Wiki\Exceptions\EditConflict;
use Ruvelo\Wiki\Models\Page;
use Ruvelo\Wiki\Models\Space;

/**
 * @property-read Page $record
 */
class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    public static function getNavigationLabel(): string
    {
        return __('filament-wiki::wiki.pages.edit_nav');
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    /**
     * The revision this editor started from. Saving fails, rather than
     * overwriting, if someone else has saved since.
     */
    #[Locked]
    public ?int $baseRevision = null;

    public function getTitle(): string
    {
        return __('filament-wiki::wiki.pages.edit', ['title' => $this->page()->title]);
    }

    protected function afterFill(): void
    {
        $this->baseRevision = $this->page()->currentRevisionId();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Page $record */
        $title = trim((string) $data['title']);
        $body = str_replace("\r\n", "\n", (string) ($data['body'] ?? ''));
        $summary = trim((string) ($data['summary'] ?? ''));

        $moved = $this->move($record, isset($data['space_id']) ? (int) $data['space_id'] : null);

        if ($record->isUnchanged($title, $body)) {
            if ($moved !== null) {
                return $record;
            }

            Notification::make()->title(__('filament-wiki::wiki.notifications.no_changes'))->info()->send();

            throw new Halt;
        }

        try {
            $record->commit($title, $body, $summary === '' ? null : $summary, Filament::auth()->user(), $this->baseRevision);
        } catch (EditConflict) {
            // The form keeps the editor's text, so nothing is lost.
            Notification::make()
                ->danger()
                ->title(__('filament-wiki::wiki.notifications.conflict_title'))
                ->body(__('filament-wiki::wiki.notifications.conflict_body'))
                ->persistent()
                ->send();

            throw new Halt;
        }

        $this->baseRevision = $record->currentRevisionId();
        $this->data['summary'] = null;

        return $record;
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return __('filament-wiki::wiki.notifications.saved');
    }

    protected function getRedirectUrl(): ?string
    {
        return WikiPlugin::get()->hasReader()
            ? PageResource::getUrl('view', ['record' => $this->page()])
            : null;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->label(__('filament-wiki::wiki.actions.delete_page'))
                ->modalHeading(fn (): string => __('filament-wiki::wiki.actions.delete_heading', ['title' => $this->page()->title]))
                ->modalDescription(__('filament-wiki::wiki.actions.delete_description'))
                ->modalSubmitActionLabel(__('filament-wiki::wiki.actions.delete_page'))
                ->successNotificationTitle(__('filament-wiki::wiki.notifications.deleted')),
        ];
    }

    /**
     * Move the page to another space the user may add pages to. Only a
     * different space counts as a move, so someone allowed to edit just
     * this page can still save it where it is.
     */
    private function move(Page $page, ?int $spaceId): ?Space
    {
        if ($spaceId === null || $spaceId === $page->space_id) {
            return null;
        }

        $space = PageResource::editableSpaces()->firstWhere('id', $spaceId);

        if ($space === null) {
            Notification::make()->danger()->title(__('filament-wiki::wiki.notifications.space_denied'))->send();

            throw new Halt;
        }

        $page->space()->associate($space)->save();

        return $space;
    }

    private function page(): Page
    {
        /** @var Page */
        return $this->getRecord();
    }
}
