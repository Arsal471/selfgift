<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_see_the_landing_page_and_members_go_to_today(): void
    {
        $this->get('/')->assertOk()->assertSee('For the you of tomorrow');
        $this->actingAs(User::factory()->create())->get('/')->assertRedirect(route('dashboard'));
    }

    #[TestWith(['404'])]
    #[TestWith(['419'])]
    #[TestWith(['429'])]
    #[TestWith(['500'])]
    #[TestWith(['503'])]
    public function test_error_pages_link_back_to_the_start(string $code): void
    {
        $this->view("errors.{$code}")->assertSee('Go to the start');
    }
}
