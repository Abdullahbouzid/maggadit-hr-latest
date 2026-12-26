<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-03-02 09:00:00'));
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function admin(): User
    {
        return User::where('email', 'admin@maggadit.ly')->firstOrFail();
    }

    public function test_default_locale_renders_arabic_rtl_layout(): void
    {
        $response = $this->actingAs($this->admin())->get('/admin');

        $response->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('لوحة التحكم');
    }

    public function test_admin_can_switch_to_english(): void
    {
        $this->actingAs($this->admin())
            ->get('/locale/en')
            ->assertRedirect();

        $response = $this->actingAs($this->admin())->get('/admin');

        $response->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Dashboard')
            ->assertSee('Employees')
            ->assertDontSee('لوحة التحكم');
    }

    public function test_admin_can_switch_back_to_arabic(): void
    {
        $this->actingAs($this->admin())->get('/locale/en');
        $this->actingAs($this->admin())->get('/locale/ar')->assertRedirect();

        $this->actingAs($this->admin())
            ->get('/admin')
            ->assertSee('dir="rtl"', false)
            ->assertSee('لوحة التحكم');
    }

    public function test_unsupported_locale_returns_not_found(): void
    {
        $this->actingAs($this->admin())->get('/locale/fr')->assertNotFound();
    }

    public function test_theme_cookie_is_applied_to_html_element(): void
    {
        $this->actingAs($this->admin())
            ->withUnencryptedCookie('theme', 'dark')
            ->get('/admin')
            ->assertOk()
            ->assertSee('data-theme="dark"', false);
    }

    public function test_theme_toggle_and_language_switcher_are_rendered(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin')
            ->assertSee('id="theme-toggle"', false)
            ->assertSee(route('locale.switch', 'en'), false);
    }

    public function test_every_translation_key_used_in_views_has_an_english_entry(): void
    {
        $dictionary = json_decode(File::get(lang_path('en.json')), true);

        $missing = [];
        foreach (File::allFiles(resource_path('views')) as $file) {
            preg_match_all("/__\('((?:[^'\\\\]|\\\\.)*)'\)/", $file->getContents(), $matches);
            foreach ($matches[1] as $key) {
                $key = str_replace("\\'", "'", $key);
                if (str_starts_with($key, 'ui.') || str_contains($key, ':')) {
                    continue;
                }
                if (! array_key_exists($key, $dictionary)) {
                    $missing[] = $key;
                }
            }
        }

        $this->assertSame([], array_values(array_unique($missing)), 'Missing English translations for: '.implode(', ', array_unique($missing)));
    }

    public function test_every_translation_key_used_in_php_has_an_english_entry(): void
    {
        $dictionary = json_decode(File::get(lang_path('en.json')), true);

        $missing = [];
        foreach (File::allFiles(app_path()) as $file) {
            preg_match_all("/__\('((?:[^'\\\\]|\\\\.)*)'/s", $file->getContents(), $matches);
            foreach ($matches[1] as $key) {
                $key = str_replace("\\'", "'", $key);
                if (! preg_match('/[\x{0600}-\x{06FF}]/u', $key)) {
                    continue;
                }
                if (! array_key_exists($key, $dictionary)) {
                    $missing[] = $key;
                }
            }
        }

        $this->assertSame([], array_values(array_unique($missing)), 'Missing English translations for: '.implode(', ', array_unique($missing)));
    }
}
