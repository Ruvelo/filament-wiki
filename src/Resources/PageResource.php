<?php

declare(strict_types=1);

namespace Ruvelo\FilamentWiki\Resources;

use BackedEnum;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Panel;
use Filament\Resources\Pages\Page as ResourcePage;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Ruvelo\FilamentWiki\Resources\PageResource\Pages\CreatePage;
use Ruvelo\FilamentWiki\Resources\PageResource\Pages\EditPage;
use Ruvelo\FilamentWiki\Resources\PageResource\Pages\ListPages;
use Ruvelo\FilamentWiki\Resources\PageResource\Pages\PageHistory;
use Ruvelo\FilamentWiki\Resources\PageResource\Pages\ReadPage;
use Ruvelo\FilamentWiki\Support\PanelLinks;
use Ruvelo\FilamentWiki\WikiPlugin;
use Ruvelo\Wiki\Access\Access;
use Ruvelo\Wiki\Models\Grant;
use Ruvelo\Wiki\Models\Page;
use Ruvelo\Wiki\Models\Revision;
use Ruvelo\Wiki\Models\Space;
use Ruvelo\Wiki\Support\Navigation;
use Ruvelo\Wiki\Wiki;
use UnitEnum;

/**
 * Wiki pages in the panel. Every save goes through the wiki's own
 * Page::draft() / commit(), so revisions, links and events stay right.
 */
class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getModelLabel(): string
    {
        return __('filament-wiki::wiki.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament-wiki::wiki.models');
    }

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;

    public static function getSlug(?Panel $panel = null): string
    {
        $panel ??= filament()->getCurrentOrDefaultPanel();

        return $panel !== null && $panel->hasPlugin(WikiPlugin::ID)
            ? self::pluginFor($panel)->getSlug()
            : WikiPlugin::make()->getSlug();
    }

    public static function getBreadcrumb(): string
    {
        return WikiPlugin::get()->getNavigationLabel();
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return WikiPlugin::get()->getNavigationGroup();
    }

    public static function getNavigationLabel(): string
    {
        return WikiPlugin::get()->getNavigationLabel();
    }

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return WikiPlugin::get()->getNavigationIcon();
    }

    public static function getNavigationSort(): ?int
    {
        return WikiPlugin::get()->getNavigationSort();
    }

    /**
     * Anyone who can use the panel can open the wiki, and sees the pages the
     * wiki lets them see (spaces, page visibility and grants). `view` is the
     * reader page, so it follows reader(). Writing needs the plugin's
     * canEdit() check (the `wiki-edit` gate by default) and, for a page,
     * the wiki's own `edit` permission on it. Model policies for wiki pages
     * are not consulted.
     */
    public static function getAuthorizationResponse(string|UnitEnum $action, ?Model $record = null): Response
    {
        $ability = match (true) {
            $action instanceof BackedEnum => (string) $action->value,
            $action instanceof UnitEnum => $action->name,
            default => $action,
        };

        $user = Filament::auth()->user();
        $page = $record instanceof Page ? $record : null;

        return match ($ability) {
            'viewAny' => Response::allow(),
            'view' => match (true) {
                ! WikiPlugin::get()->hasReader() => Response::deny(__('filament-wiki::wiki.denied.reader_off')),
                $page !== null && ! Wiki::can($user, Grant::VIEW, $page) => Response::denyAsNotFound(),
                default => Response::allow(),
            },
            'create', 'update', 'delete', 'deleteAny' => match (true) {
                ! WikiPlugin::get()->userCanEdit($user) => Response::deny(__('filament-wiki::wiki.denied.editors_only')),
                $page !== null && ! Wiki::can($user, Grant::EDIT, $page) => Response::deny(__('filament-wiki::wiki.denied.page')),
                // The wiki's `delete_requires_admin` option: only admins delete.
                $ability === 'delete' && $page !== null && ! Wiki::canDelete($user, $page) => Response::deny(__('filament-wiki::wiki.denied.delete')),
                default => Response::allow(),
            },
            default => Response::deny(),
        };
    }

    /**
     * @return Builder<Page>
     */
    public static function getEloquentQuery(): Builder
    {
        $page = new Page;
        $links = Page::linksTable();

        $backlinks = $page->getConnection()->table($links)
            ->selectRaw('count(distinct page_id)')
            ->whereColumn("{$links}.target_slug", $page->qualifyColumn('slug'))
            ->when(Navigation::sidebarSlug(), fn ($query, string $sidebar) => $query->whereNotIn(
                'page_id',
                Page::query()->select('id')->where('slug', $sidebar)->toBase(),
            ));

        // Only pages the panel user may read, as on the wiki itself: lists,
        // the reader, the editor and global search all start here.
        $visible = Page::query()->visibleTo(Filament::auth()->user())->select($page->qualifyColumn('id'))->toBase();

        /** @var Builder<Page> */
        return parent::getEloquentQuery()
            ->whereIn($page->qualifyColumn('id'), $visible)
            ->select($page->qualifyColumn('*'))
            ->selectSub($backlinks, 'backlinks_count')
            ->withCount('revisions')
            ->with('latestRevision.author');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TextInput::make('title')
                    ->label(__('filament-wiki::wiki.form.title'))
                    ->required()
                    ->maxLength(255)
                    ->autofocus(fn (string $operation): bool => $operation === 'create')
                    ->default(fn (): string => is_string($title = request()->query('title')) ? $title : '')
                    ->rules([fn (string $operation): Closure => self::titleRule($operation)]),
                Select::make('space_id')
                    ->label(__('filament-wiki::wiki.form.space'))
                    ->options(fn (?Page $record): array => self::spaceOptions($record))
                    ->default(fn (): ?int => self::defaultSpace()?->id)
                    ->selectablePlaceholder(false)
                    ->required()
                    // One space to choose from is no choice: pages go there.
                    ->visible(fn (?Page $record): bool => count(self::spaceOptions($record)) > 1),
                Grid::make(['default' => 1, 'lg' => 2])
                    ->schema([
                        MarkdownEditor::make('body')
                            ->label(__('filament-wiki::wiki.form.text'))
                            ->helperText(new HtmlString(__('filament-wiki::wiki.form.text_help')))
                            ->toolbarButtons([
                                ['bold', 'italic', 'strike', 'link'],
                                ['heading'],
                                ['blockquote', 'codeBlock', 'bulletList', 'orderedList'],
                                ['table'],
                                ['undo', 'redo'],
                            ])
                            ->minHeight('24rem')
                            ->live(debounce: 600),
                        Section::make(__('filament-wiki::wiki.form.preview'))
                            ->compact()
                            ->extraAttributes(['class' => 'fi-wiki-preview'])
                            ->schema([
                                Html::make(fn (Get $get): HtmlString => self::prose((string) $get('body'), __('filament-wiki::wiki.form.nothing_to_preview'))),
                            ]),
                    ]),
                TextInput::make('summary')
                    ->label(__('filament-wiki::wiki.form.summary'))
                    ->maxLength(255)
                    ->placeholder(fn (string $operation): string => $operation === 'create' ? __('filament-wiki::wiki.form.summary_placeholder_create') : __('filament-wiki::wiki.form.summary_placeholder_edit'))
                    ->helperText(__('filament-wiki::wiki.form.summary_help')),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label(__('filament-wiki::wiki.table.title'))
                    ->weight('medium')
                    ->searchable(['title', 'body'])
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label(__('filament-wiki::wiki.table.last_edited'))
                    ->since()
                    ->dateTimeTooltip()
                    ->sortable(),
                TextColumn::make('author')
                    ->label(__('filament-wiki::wiki.table.by'))
                    ->state(fn (Page $record): ?string => self::latestRevision($record)?->authorName())
                    ->placeholder(__('filament-wiki::wiki.table.unknown')),
                TextColumn::make('revisions_count')
                    ->label(__('filament-wiki::wiki.table.revisions'))
                    ->numeric()
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy('revisions_count', $direction === 'desc' ? 'desc' : 'asc')),
                TextColumn::make('backlinks_count')
                    ->label(__('filament-wiki::wiki.table.backlinks'))
                    ->numeric()
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy('backlinks_count', $direction === 'desc' ? 'desc' : 'asc')),
            ])
            ->defaultSort('updated_at', 'desc')
            ->recordUrl(fn (Page $record): ?string => match (true) {
                WikiPlugin::get()->hasReader() => static::getUrl('view', ['record' => $record]),
                static::canEdit($record) => static::getUrl('edit', ['record' => $record]),
                default => null,
            })
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    // One by one, so the wiki's PageDeleted event fires for each.
                    DeleteBulkAction::make()->fetchSelectedRecords()
                        ->authorizeIndividualRecords(fn (Page $record): Response => static::getAuthorizationResponse('delete', $record)),
                ]),
            ])
            ->emptyStateHeading(__('filament-wiki::wiki.table.empty_heading'))
            ->emptyStateDescription(__('filament-wiki::wiki.table.empty_description'));
    }

    public static function getPages(): array
    {
        // Slugs never contain "_", so "/_/new" can't collide with a page.
        // The reader's route always exists; reader(false) denies access to it.
        return [
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/_/new'),
            'view' => ReadPage::route('/{record}'),
            'edit' => EditPage::route('/{record}/edit'),
            'history' => PageHistory::route('/{record}/history'),
        ];
    }

    public static function getRecordSubNavigation(ResourcePage $page): array
    {
        return $page->generateNavigationItems([
            ReadPage::class,
            EditPage::class,
            PageHistory::class,
        ]);
    }

    /**
     * @return array<string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return ['title'];
    }

    /**
     * Markdown to HTML with the wiki's renderer, links pointing into the panel.
     */
    public static function render(string $markdown): string
    {
        return PanelLinks::rewrite(
            Wiki::render($markdown),
            fn (string $slug): ?string => self::pageUrl($slug),
            fn (string $title): ?string => static::canCreate() ? static::getUrl('create', ['title' => $title]) : null,
        );
    }

    /**
     * Rendered Markdown in Filament's prose styles.
     */
    public static function prose(string $markdown, ?string $empty = null): HtmlString
    {
        $empty ??= __('filament-wiki::wiki.table.page_empty');

        $html = trim($markdown) === ''
            ? '<p class="fi-wiki-empty">'.e($empty).'</p>'
            : static::render($markdown);

        return new HtmlString('<div class="fi-prose fi-wiki-prose">'.$html.'</div>');
    }

    /**
     * Where a page opens in the panel: the reader, else the editor.
     */
    public static function pageUrl(string $slug): ?string
    {
        if (WikiPlugin::get()->hasReader()) {
            return static::getUrl('view', ['record' => $slug]);
        }

        return static::canCreate() ? static::getUrl('edit', ['record' => $slug]) : null;
    }

    public static function latestRevision(Page $page): ?Revision
    {
        $revision = $page->getRelationValue('latestRevision');

        return $revision instanceof Revision ? $revision : null;
    }

    /**
     * Spaces the panel user may add pages to, by name.
     *
     * @return Collection<int, Space>
     */
    public static function editableSpaces(): Collection
    {
        return app(Access::class)->editableSpaces(Filament::auth()->user());
    }

    /**
     * Where a new page goes when no space is picked: the wiki's default
     * space if the user may write there, else the first one they may.
     */
    public static function defaultSpace(): ?Space
    {
        $spaces = self::editableSpaces();

        return $spaces->firstWhere('id', Space::default()->id) ?? $spaces->first();
    }

    /**
     * The space picker's choices, plus the page's own space when the user
     * may edit the page but not add pages there (so saving keeps it).
     *
     * @return array<int, string>
     */
    public static function spaceOptions(?Page $page = null): array
    {
        $options = [];
        $editable = self::editableSpaces();

        if ($page?->space !== null && ! $editable->contains('id', $page->space->id)) {
            $options[$page->space->id] = self::spaceLabel($page->space);
        }

        foreach ($editable as $space) {
            $options[$space->id] = self::spaceLabel($space);
        }

        return $options;
    }

    private static function spaceLabel(Space $space): string
    {
        return $space->visibility === Space::PUBLIC
            ? $space->name
            : __('filament-wiki::wiki.form.space_option', ['name' => $space->name, 'visibility' => __('filament-wiki::wiki.visibility.'.$space->visibility)]);
    }

    private static function titleRule(string $operation): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($operation): void {
            $slug = Page::slugFor(trim((string) $value));

            if ($slug === '') {
                $fail(__('filament-wiki::wiki.form.title_needs_letter'));
            } elseif ($operation === 'create' && Page::query()->where('slug', $slug)->exists()) {
                // Renaming keeps a page's slug, so only new pages can clash.
                $fail(__('filament-wiki::wiki.form.title_taken'));
            }
        };
    }

    private static function pluginFor(Panel $panel): WikiPlugin
    {
        $plugin = $panel->getPlugin(WikiPlugin::ID);

        return $plugin instanceof WikiPlugin ? $plugin : WikiPlugin::make();
    }
}
