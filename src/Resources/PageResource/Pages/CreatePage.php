<?php

declare(strict_types=1);

namespace Ruvelo\FilamentWiki\Resources\PageResource\Pages;

use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Ruvelo\FilamentWiki\Resources\PageResource;
use Ruvelo\FilamentWiki\WikiPlugin;
use Ruvelo\Wiki\Exceptions\InvalidTitle;
use Ruvelo\Wiki\Exceptions\PageAlreadyExists;
use Ruvelo\Wiki\Models\Page;

class CreatePage extends CreateRecord
{
    protected static string $resource = PageResource::class;

    protected static bool $canCreateAnother = false;

    public function getTitle(): string
    {
        return __('filament-wiki::wiki.pages.create');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $title = trim((string) $data['title']);
        $body = str_replace("\r\n", "\n", (string) ($data['body'] ?? ''));
        $summary = trim((string) ($data['summary'] ?? ''));

        $space = isset($data['space_id'])
            ? PageResource::editableSpaces()->firstWhere('id', (int) $data['space_id'])
            : PageResource::defaultSpace();

        if ($space === null) {
            Notification::make()
                ->danger()
                ->title(__('filament-wiki::wiki.notifications.not_created'))
                ->body(__('filament-wiki::wiki.notifications.space_denied'))
                ->persistent()
                ->send();

            throw new Halt;
        }

        try {
            $page = Page::draft($title, $space);
            $page->commit($title, $body, $summary === '' ? __('filament-wiki::wiki.summary.created') : $summary, Filament::auth()->user());
        } catch (InvalidTitle|PageAlreadyExists|UniqueConstraintViolationException) {
            // Validation catches these first; this is someone else creating
            // the same page while the form was being saved.
            Notification::make()
                ->danger()
                ->title(__('filament-wiki::wiki.notifications.not_created'))
                ->body(__('filament-wiki::wiki.notifications.created_meanwhile'))
                ->persistent()
                ->send();

            throw new Halt;
        }

        return $page;
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return __('filament-wiki::wiki.notifications.created');
    }

    protected function getRedirectUrl(): string
    {
        /** @var Page $page */
        $page = $this->getRecord();

        return WikiPlugin::get()->hasReader()
            ? PageResource::getUrl('view', ['record' => $page])
            : PageResource::getUrl('edit', ['record' => $page]);
    }
}
