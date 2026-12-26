<?php

declare(strict_types=1);

// Every string the panel shows. Publish with
// `php artisan vendor:publish --tag=filament-wiki-lang` and copy en/ to your
// locale to translate it.

return [
    'navigation' => 'Wiki',
    'model' => 'page',
    'models' => 'pages',

    'pages' => [
        'create' => 'New page',
        'edit' => 'Edit “:title”',
        'edit_nav' => 'Edit',
        'read_nav' => 'Read',
        'history' => 'History of “:title”',
        'history_nav' => 'History',
        'last_edited' => 'Last edited :when',
        'last_edited_by' => 'Last edited :when by :author',
        'on_this_page' => 'On this page',
        'what_links_here' => 'What links here',
    ],

    'actions' => [
        'new_page' => 'New page',
        'open_wiki' => 'Open the wiki',
        'open_on_wiki' => 'Open on the wiki',
        'delete_page' => 'Delete page',
        'delete_heading' => 'Delete “:title”?',
        'delete_description' => 'The page and its whole history are deleted. Links to it turn red.',
        'view_changes' => 'View changes',
        'close' => 'Close',
        'restore' => 'Restore',
        'restore_heading' => 'Restore revision #:id?',
        'restore_description' => 'This saves the page as it was in that revision. The history keeps every version, so you can undo it.',
        'restore_submit' => 'Restore this version',
        'write_it' => 'Write it',
    ],

    'form' => [
        'title' => 'Title',
        'space' => 'Space',
        'space_option' => ':name (:visibility)',
        'text' => 'Text',
        'text_help' => 'Link to other pages with <code>[[Page title]]</code>. Add <code>[TOC]</code> for a table of contents.',
        'preview' => 'Preview',
        'nothing_to_preview' => 'Nothing to preview yet.',
        'summary' => 'Edit summary',
        'summary_placeholder_create' => 'Created page',
        'summary_placeholder_edit' => 'What did you change?',
        'summary_help' => 'Shown in the page history.',
        'title_needs_letter' => 'A page title needs at least one letter or number.',
        'title_taken' => 'A page with this title already exists.',
    ],

    'visibility' => [
        'public' => 'public',
        'members' => 'members',
        'private' => 'private',
    ],

    'table' => [
        'title' => 'Title',
        'last_edited' => 'Last edited',
        'by' => 'By',
        'unknown' => 'Unknown',
        'revisions' => 'Revisions',
        'backlinks' => 'Backlinks',
        'empty_heading' => 'The wiki is empty',
        'empty_description' => 'Write the first page.',
        'page_empty' => 'This page is empty.',
    ],

    'history' => [
        'revision' => 'Revision',
        'current' => 'Current',
        'saved' => 'Saved',
        'summary' => 'Summary',
        'no_summary' => 'No summary',
        'empty' => 'No revisions yet',
        'revision_heading' => 'Revision #:id',
        'someone' => 'Someone',
        'changes_since' => 'Changes since #:id',
        'first_version' => 'First version',
        'renamed' => 'Renamed from “:from” to “:to”.',
        'text_unchanged' => 'The text didn’t change.',
        'line_changes' => 'Line changes',
        'unchanged_lines' => '{0} ⋯ :count unchanged lines|{1} ⋯ :count unchanged line|[2,*] ⋯ :count unchanged lines',
        'added' => 'Added',
        'removed' => 'Removed',
        'unchanged' => 'Unchanged',
    ],

    'summary' => [
        'created' => 'Created page',
        'restored' => 'Restored revision #:id',
    ],

    'notifications' => [
        'created' => 'Page created',
        'saved' => 'Page saved',
        'deleted' => 'Page deleted',
        'no_changes' => 'No changes to save',
        'not_created' => 'The page wasn’t created',
        'created_meanwhile' => 'A page with this title was created a moment ago. Change the title, or edit that page instead.',
        'space_denied' => 'You can’t add pages to that space.',
        'conflict_title' => 'Someone else edited this page',
        'conflict_body' => 'They saved while you were working on it, so your changes weren’t saved. Copy your text, reload the page, and apply your changes again.',
        'restored' => 'Restored revision #:id',
    ],

    'denied' => [
        'reader_off' => 'The reader is turned off.',
        'editors_only' => 'Only editors can change the wiki.',
        'page' => 'You can’t change this page.',
        'delete' => 'Only wiki admins can delete this page.',
    ],

    'widgets' => [
        'recent' => 'Recent changes',
        'page' => 'Page',
        'by' => 'By',
        'when' => 'When',
        'unknown' => 'Unknown',
        'recent_empty_heading' => 'No changes yet',
        'recent_empty_description' => 'Edits to the wiki show up here.',
        'wanted' => 'Wanted pages',
        'wanted_description' => 'Linked to, but not written yet.',
        'linked_from' => 'Linked from',
        'linked_from_count' => '{0} :count pages|{1} :count page|[2,*] :count pages',
        'wanted_empty_heading' => 'No red links',
        'wanted_empty_description' => 'Every link goes to a page that exists.',
    ],
];
