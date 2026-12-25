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
    public function test_error_pages_speak_the_language_of_the_app(string $code): void
    {
        app()->setLocale('ur_Latn');

        $this->view("errors.{$code}")->assertSee('Shuru ke safhe par jayein');
    }

    public function test_every_text_on_the_pages_is_translated(): void
    {
        $translated = json_decode((string) file_get_contents(lang_path('ur_Latn.json')), true);
        $used = [];

        foreach ([app_path(), resource_path('views')] as $folder) {
            foreach (app('files')->allFiles($folder) as $file) {
                preg_match_all("/__\('((?:[^'\\\\]|\\\\.)*)'/", $file->getContents(), $found);
                array_push($used, ...array_map(stripslashes(...), $found[1]));
            }
        }

        $this->assertNotEmpty($used);
        $this->assertSame([], array_values(array_diff(array_unique($used), array_keys($translated))));
    }
}
