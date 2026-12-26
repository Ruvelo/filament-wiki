<?php

declare(strict_types=1);

namespace Ruvelo\FilamentWiki\Tests\Unit;

use Illuminate\Support\Facades\Vite;
use Ruvelo\FilamentWiki\Resources\PageResource;
use Ruvelo\FilamentWiki\Tests\TestCase;

class TranslationsAndCspTest extends TestCase
{
    public function test_the_panel_strings_come_from_the_translation_files(): void
    {
        $this->assertSame('Wiki', $this->plugin()->getNavigationLabel());
        $this->assertSame('page', PageResource::getModelLabel());

        app('translator')->addLines(['wiki.navigation' => 'Handbuch', 'wiki.model' => 'Seite'], 'de', 'filament-wiki');
        app()->setLocale('de');

        $this->assertSame('Handbuch', $this->plugin()->getNavigationLabel());
        $this->assertSame('Seite', PageResource::getModelLabel());
    }

    public function test_a_custom_navigation_label_still_wins(): void
    {
        $this->assertSame('Handbook', $this->plugin()->navigationLabel('Handbook')->getNavigationLabel());
    }

    public function test_the_inline_styles_carry_the_csp_nonce_when_there_is_one(): void
    {
        $this->assertStringNotContainsString('nonce=', view('filament-wiki::styles')->render());

        Vite::useCspNonce('n0nce');

        $this->assertStringContainsString('nonce="n0nce"', view('filament-wiki::styles')->render());
    }
}
