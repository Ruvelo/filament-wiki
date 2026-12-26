<?php

declare(strict_types=1);

namespace Ruvelo\FilamentWiki\Tests\Feature;

use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Ruvelo\FilamentWiki\Resources\PageResource;
use Ruvelo\FilamentWiki\Resources\PageResource\Pages\CreatePage;
use Ruvelo\FilamentWiki\Resources\PageResource\Pages\EditPage;
use Ruvelo\FilamentWiki\Resources\PageResource\Pages\ListPages;
use Ruvelo\FilamentWiki\Tests\TestCase;
use Ruvelo\FilamentWiki\Widgets\RecentChanges;
use Ruvelo\FilamentWiki\Widgets\WantedPages;
use Ruvelo\Wiki\Models\Page;
use Ruvelo\Wiki\Models\Space;
use Ruvelo\Wiki\Wiki;

/**
 * The panel shows and changes only what the wiki's spaces, page visibility
 * and grants allow.
 */
class AccessTest extends TestCase
{
    private function privatePage(string $title = 'Salaries', string $body = 'Confidential. See [[Pay bands]].'): Page
    {
        $space = Space::query()->create(['name' => 'HR', 'slug' => 'hr', 'visibility' => Space::PRIVATE]);

        return Wiki::create($title, $body, space: $space);
    }

    public function test_private_pages_are_not_listed(): void
    {
        $this->signIn();
        $public = $this->page('Deploy guide');
        $private = $this->privatePage();

        Livewire::test(ListPages::class)
            ->assertCanSeeTableRecords([$public])
            ->assertCanNotSeeTableRecords([$private])
            ->assertDontSee('Salaries');
    }

    public function test_a_private_page_cannot_be_read_edited_or_its_history_opened(): void
    {
        $this->signIn();
        $private = $this->privatePage();

        $this->get(PageResource::getUrl('view', ['record' => $private]))->assertNotFound();
        $this->get(PageResource::getUrl('edit', ['record' => $private]))->assertNotFound();
        $this->get(PageResource::getUrl('history', ['record' => $private]))->assertNotFound();
    }

    public function test_a_view_grant_lets_someone_read_but_not_edit_or_delete(): void
    {
        $maya = $this->signIn();
        $private = $this->privatePage();
        Wiki::grant($private, 'view', $maya);

        $this->get(PageResource::getUrl('view', ['record' => $private]))->assertOk()->assertSee('Confidential.');
        $this->get(PageResource::getUrl('history', ['record' => $private]))->assertOk();
        $this->get(PageResource::getUrl('edit', ['record' => $private]))->assertForbidden();
        $this->assertFalse(PageResource::canDelete($private));
    }

    public function test_only_admins_delete_when_the_wiki_requires_it(): void
    {
        $maya = $this->signIn();
        $page = $this->page('Deploy guide');

        $this->assertTrue(PageResource::canDelete($page));

        config(['wiki.delete_requires_admin' => true]);
        $this->assertFalse(PageResource::canDelete($page));
        $this->assertTrue(PageResource::canEdit($page));

        Wiki::grant($page, 'admin', $maya);
        $this->assertTrue(PageResource::canDelete($page));
    }

    public function test_bulk_delete_skips_pages_the_user_may_not_edit(): void
    {
        $maya = $this->signIn();
        $public = $this->page('Deploy guide');
        $private = $this->privatePage();
        Wiki::grant($private, 'view', $maya);

        Livewire::test(ListPages::class)
            ->selectTableRecords([$public->getKey(), $private->getKey()])
            ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());

        $this->assertNull(Page::query()->find($public->getKey()));
        $this->assertNotNull(Page::query()->find($private->getKey()));
    }

    public function test_an_edit_grant_lets_someone_edit_a_private_page(): void
    {
        $maya = $this->signIn();
        $private = $this->privatePage();
        Wiki::grant($private, 'edit', $maya);

        Livewire::test(EditPage::class, ['record' => $private->slug])
            ->fillForm(['body' => 'Updated.'])
            ->call('save')
            ->assertNotified('Page saved');

        $this->assertSame('Updated.', $private->refresh()->body);
    }

    public function test_recent_changes_leave_out_private_pages(): void
    {
        $this->signIn();
        $this->page('Deploy guide');
        $this->privatePage();

        Livewire::test(RecentChanges::class)
            ->assertSee('Deploy guide')
            ->assertDontSee('Salaries');
    }

    public function test_wanted_pages_leave_out_links_from_private_pages(): void
    {
        $this->signIn();
        $this->page('Deploy guide', 'See [[Rollbacks]].');
        $this->privatePage();

        Livewire::test(WantedPages::class)
            ->assertSee('Rollbacks')
            ->assertDontSee('Pay bands');
    }

    public function test_backlinks_from_private_pages_are_hidden(): void
    {
        $this->signIn();
        $deploy = $this->page('Deploy guide');
        $this->privatePage('Salaries', 'See [[Deploy guide]].');

        $this->get(PageResource::getUrl('view', ['record' => $deploy]))
            ->assertOk()
            ->assertDontSee('What links here')
            ->assertDontSee('Salaries');
    }

    public function test_global_search_leaves_out_private_pages(): void
    {
        $this->signIn();
        $this->privatePage();

        $this->assertCount(0, PageResource::getGlobalSearchResults('Salaries'));
    }

    public function test_the_space_picker_puts_a_new_page_in_the_chosen_space(): void
    {
        $maya = $this->signIn();
        $hr = Space::query()->create(['name' => 'HR', 'slug' => 'hr', 'visibility' => Space::PRIVATE]);
        Wiki::grant($hr, 'edit', $maya);

        Livewire::test(CreatePage::class)
            ->assertFormFieldExists('space_id')
            ->assertFormSet(['space_id' => Space::default()->id])
            ->fillForm(['title' => 'Leave policy', 'space_id' => $hr->id])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame($hr->id, Wiki::find('Leave policy')?->space_id);
    }

    public function test_the_picker_is_hidden_with_a_single_space_and_pages_go_to_the_default(): void
    {
        $this->signIn();

        Livewire::test(CreatePage::class)
            ->assertFormFieldIsHidden('space_id')
            ->fillForm(['title' => 'Deploy guide'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(Space::default()->id, Wiki::find('Deploy guide')?->space_id);
    }

    public function test_a_space_the_user_may_not_write_in_is_refused(): void
    {
        $maya = $this->signIn();
        $hr = Space::query()->create(['name' => 'HR', 'slug' => 'hr', 'visibility' => Space::PRIVATE]);
        $ops = Space::query()->create(['name' => 'Ops', 'slug' => 'ops', 'visibility' => Space::PUBLIC]);

        Livewire::test(CreatePage::class)
            ->fillForm(['title' => 'Leave policy', 'space_id' => $hr->id])
            ->call('create')
            ->assertHasFormErrors(['space_id']);

        $this->assertNull(Wiki::find('Leave policy'));
        $this->assertNotNull($ops);
    }

    public function test_editing_can_move_a_page_to_another_space(): void
    {
        $this->signIn();
        $page = $this->page('Deploy guide');
        $ops = Space::query()->create(['name' => 'Ops', 'slug' => 'ops', 'visibility' => Space::MEMBERS]);

        Livewire::test(EditPage::class, ['record' => $page->slug])
            ->assertFormSet(['space_id' => $page->space_id])
            ->fillForm(['space_id' => $ops->id])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified('Page saved');

        $this->assertSame($ops->id, $page->refresh()->space_id);
        $this->assertSame(1, $page->revisions()->count());
    }
}
