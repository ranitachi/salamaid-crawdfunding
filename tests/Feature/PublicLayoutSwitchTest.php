<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicLayoutSwitchTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_use_the_redesigned_shell_by_default(): void
    {
        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee('ps-tabbar', false)
            ->assertSee('ph-home', false)
            ->assertDontSee('public-bottom-nav', false);
    }

    public function test_legacy_layout_is_reachable_and_sticks_for_the_session(): void
    {
        $this->get(route('public.home', ['ui' => 'lama']))
            ->assertOk()
            ->assertSee('public-bottom-nav', false)
            ->assertSee('public-home__search', false)
            ->assertDontSee('ps-tabbar', false);

        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee('public-bottom-nav', false);

        $this->get(route('public.home', ['ui' => 'baru']))
            ->assertOk()
            ->assertSee('ps-tabbar', false)
            ->assertDontSee('public-bottom-nav', false);
    }

    public function test_redesigned_shell_keeps_links_that_left_the_tab_bar_reachable(): void
    {
        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee(route('public.organizations.index'), false)
            ->assertSee(route('public.partner'), false)
            ->assertSee(route('public.terms'), false)
            ->assertSee(route('public.partner.register'), false);
    }
}
