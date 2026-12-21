<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Filament\Pages\Appearance;
use App\Models\Setting;
use App\Models\User;
use App\Support\Theme\Theme;
use App\Support\Theme\ThemeOptions;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class AppearanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingSeeder::class);
        Theme::flush();
    }

    private function admin(UserRole $role = UserRole::Admin): User
    {
        $user = User::factory()->create(['name' => 'Selam']);
        $user->forceFill(['role' => $role, 'is_active' => true])->save();

        return $user;
    }

    public function test_admin_can_open_the_editor(): void
    {
        $this->actingAs($this->admin())
            ->get(Appearance::getUrl())
            ->assertOk()
            ->assertSee('Start from a preset')
            ->assertSee('Type specimen')
            ->assertSee('Live on the website')
            ->assertSee('theme-preview=1', escape: false);
    }

    public function test_staff_cannot_change_the_appearance(): void
    {
        $this->actingAs($this->admin(UserRole::Staff))
            ->get(Appearance::getUrl())
            ->assertForbidden();
    }

    public function test_preset_then_publish_restyles_the_site_and_is_kept_in_history(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(Appearance::class)
            ->call('applyPreset', 'executive-blue')
            ->assertSet('data.brand', '#2563EB')
            ->assertSet('data.headingFont', 'manrope')
            ->assertSet('data.preset', 'executive-blue')
            ->callAction('publish')
            ->assertHasNoErrors();

        $this->assertSame('#2563EB', Setting::get(Theme::SETTING_KEY)['brand']);
        $this->assertCount(1, Theme::history());
        $this->assertSame('Selam', Theme::history()[0]['by']);

        auth()->logout();
        Theme::flush();
        $this->get('/')->assertOk()
            ->assertSee('--color-brand-600:#2563EB', escape: false)
            ->assertSee('<meta name="theme-color" content="#2563EB">', escape: false);
    }

    public function test_every_preset_passes_the_readability_checks(): void
    {
        foreach (array_keys(ThemeOptions::presets()) as $id) {
            $this->assertSame([], Theme::warnings(ThemeOptions::presetLook($id)), "Preset {$id} has readability warnings.");
        }
    }

    public function test_logo_presets_use_the_logo_colours(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(Appearance::class)
            ->call('applyPreset', 'logo-blue')
            ->assertSet('data.brand', '#0A5173')
            ->call('applyPreset', 'logo-orange')
            ->assertSet('data.brand', '#F06815')
            ->assertSet('data.preset', 'logo-orange');
    }

    public function test_typography_settings_become_css_variables(): void
    {
        $css = Theme::css(['headingScale' => 'dramatic', 'bodyLeading' => 'airy', 'headingFont' => 'fraunces']);

        $this->assertStringContainsString('--text-4xl:2.52rem', $css);
        $this->assertStringContainsString('--text-base--line-height:1.7', $css);
        $this->assertStringContainsString('--leading-relaxed:1.85', $css);
        $this->assertStringContainsString("--font-heading:'Fraunces Variable'", $css);

        // The original look prints no overrides at all.
        $this->assertStringNotContainsString('--text-', Theme::css([]));
    }

    public function test_only_whitelisted_values_are_ever_printed(): void
    {
        $theme = Theme::sanitize([
            'brand' => '#fff;}body{display:none',
            'headingFont' => "inter'; }",
            'headingScale' => 'huge',
            'adminBrand' => 'no',
        ]);

        $this->assertSame('#E31E24', $theme['brand']);
        $this->assertSame('plus-jakarta-sans', $theme['headingFont']);
        $this->assertSame('standard', $theme['headingScale']);
        $this->assertFalse($theme['adminBrand']);
    }

    public function test_changing_a_colour_marks_the_look_as_custom_and_can_be_discarded(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(Appearance::class)
            ->set('data.brand', '#0F766E')
            ->assertSet('data.preset', 'custom')
            ->assertDispatched('theme-preview')
            ->callAction('discard')
            ->assertSet('data.brand', '#E31E24');

        $this->assertNull(Setting::get(Theme::SETTING_KEY));
    }

    public function test_the_draft_is_previewed_only_by_the_admin(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        Livewire::test(Appearance::class)->call('applyPreset', 'emerald-drive');

        Theme::flush();
        $this->get('/?theme-preview=1')->assertSee('--color-brand-600:#047857', escape: false);

        auth()->logout();
        Theme::flush();
        $this->get('/?theme-preview=1')->assertDontSee('#047857', escape: false);
    }

    public function test_an_earlier_version_can_be_loaded_back(): void
    {
        $this->actingAs($this->admin());
        Theme::publish(['brand' => '#7C3AED', 'preset' => 'custom'], 'Selam');
        Theme::publish(['brand' => '#2563EB', 'preset' => 'custom'], 'Selam');

        Livewire::test(Appearance::class)
            ->assertSet('data.brand', '#2563EB')
            ->callAction('history', data: ['version' => 1])
            ->assertHasNoActionErrors()
            ->assertSet('data.brand', '#7C3AED');

        // Loading only changes the editor; the site keeps the live version until publishing.
        $this->assertSame('#2563EB', Setting::get(Theme::SETTING_KEY)['brand']);
    }

    public function test_history_keeps_only_the_latest_versions(): void
    {
        foreach (range(1, Theme::HISTORY_SIZE + 3) as $i) {
            Theme::publish(['brand' => sprintf('#%06X', $i)]);
        }

        $this->assertCount(Theme::HISTORY_SIZE, Theme::history());
        $this->assertSame(sprintf('#%06X', Theme::HISTORY_SIZE + 3), Theme::history()[0]['theme']['brand']);
    }

    public function test_a_theme_can_be_exported_and_imported(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(Appearance::class)
            ->call('applyPreset', 'luxury')
            ->callAction('export')
            ->assertFileDownloaded('bittech-theme-'.now()->format('Y-m-d').'.json');

        $file = UploadedFile::fake()->createWithContent('theme.json', json_encode([
            'bittech-theme' => 1, 'brand' => '#A16207', 'headingFont' => 'playfair-display', 'headingScale' => 'dramatic',
        ]));

        Livewire::test(Appearance::class)
            ->callAction('import', data: ['file' => $file])
            ->assertHasNoActionErrors()
            ->assertSet('data.brand', '#A16207')
            ->assertSet('data.headingFont', 'playfair-display')
            ->assertSet('data.headingScale', 'dramatic');
    }

    public function test_a_file_that_is_not_a_theme_is_refused(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(Appearance::class)
            ->callAction('import', data: ['file' => UploadedFile::fake()->createWithContent('other.json', '{"brand":"#000000"}')])
            ->assertNotified('Not a theme file')
            ->assertSet('data.brand', '#E31E24');
    }

    // Two tests, one request each: Filament keeps the panel colours for the rest of the process.
    public function test_the_admin_panel_can_follow_the_brand_colour(): void
    {
        Theme::publish(['brand' => '#2563EB', 'adminBrand' => true]);

        $this->actingAs($this->admin())->get('/admin')->assertOk()
            ->assertSee(\Filament\Support\Colors\Color::hex('#2563EB')[600], escape: false);
    }

    public function test_the_admin_panel_can_keep_its_own_colour(): void
    {
        Theme::publish(['brand' => '#2563EB', 'adminBrand' => false]);

        $this->actingAs($this->admin())->get('/admin')->assertOk()
            ->assertDontSee(\Filament\Support\Colors\Color::hex('#2563EB')[600], escape: false);
    }

    public function test_picking_the_slideshow_applies_its_full_screen_look(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(Appearance::class)
            ->call('setField', 'heroStyle', 'slideshow')
            ->assertSet('data.heroStyle', 'slideshow')
            ->assertSet('data.heroHeight', 'full')
            ->assertSet('data.heroHeader', 'over')
            ->assertSet('data.heroFigures', true)
            ->call('setField', 'heroStyle', 'split')
            ->assertSet('data.heroHeader', 'solid');
    }

    public function test_the_header_floats_over_the_slideshow_on_the_homepage_only(): void
    {
        Theme::publish(['heroStyle' => 'slideshow', 'heroHeight' => 'full', 'heroHeader' => 'over', 'heroFigures' => true]);

        $this->get('/')->assertOk()
            ->assertSee('site-header sticky top-0 z-50 is-over', escape: false)
            ->assertSee('min-height: 100svh', escape: false)
            ->assertSee('Steps from discovery to long-term support');

        Theme::flush();
        $this->get('/about')->assertOk()->assertDontSee('is-over -mb-[76px]', escape: false);
    }

    public function test_layouts_without_a_photo_keep_the_white_header(): void
    {
        $this->assertFalse(Theme::headerOverHero(['heroStyle' => 'classic', 'heroHeader' => 'over']));
        $this->assertTrue(Theme::headerOverHero(['heroStyle' => 'centered', 'heroHeader' => 'over']));
        $this->assertSame('calc(640px + 76px)', Theme::heroMinHeight(['heroStyle' => 'centered', 'heroHeader' => 'over']));
    }

    public function test_own_key_figures_replace_the_defaults_and_are_cleaned(): void
    {
        $theme = Theme::sanitize(['heroFigureList' => [
            ['value' => '<b>500+</b>', 'label' => 'Airport pickups a year'],
            ['value' => '', 'label' => 'Dropped: no figure'],
            ['value' => '1', 'label' => 'a'], ['value' => '2', 'label' => 'b'], ['value' => '3', 'label' => 'c'], ['value' => '4', 'label' => 'd'],
        ]]);

        $this->assertCount(4, $theme['heroFigureList']);
        $this->assertSame(['value' => '500+', 'label' => 'Airport pickups a year'], Theme::figures($theme)[0]);
    }

    public function test_photo_layouts_use_a_car_photo_of_their_own(): void
    {
        Theme::publish(['heroStyle' => 'slideshow']);

        // The opening slide loads first and in the size the screen needs; the others wait for the page.
        $this->get('/')->assertOk()
            ->assertSee('src="'.asset('images/slides/addis-sunset-crane.jpg').'"', escape: false)
            ->assertSee('data-src="'.asset('images/slides/cement-plant-night.jpg').'"', escape: false)
            ->assertSee('fetchpriority="low"', escape: false);

        foreach (ThemeOptions::HERO_PHOTOS as $name => $photo) {
            foreach ($photo['widths'] as $width) {
                $this->assertFileExists(public_path("images/hero/{$name}-{$width}.webp"));
            }
        }

        Theme::publish(['heroStyle' => 'centered']);
        $this->get('/')->assertOk()->assertSee('images/hero/drive-1920.webp', escape: false);

        // Only stored uploads are accepted as the background.
        $this->assertNull(Theme::sanitize(['heroPhoto' => '../.env'])['heroPhoto']);
        $this->assertSame('site/hero/drive.jpg', Theme::sanitize(['heroPhoto' => ['x' => 'site/hero/drive.jpg']])['heroPhoto']);
        $this->assertStringEndsWith('images/hero/drive-1920.webp', Theme::heroPhotoUrl(['heroPhoto' => 'site/hero/missing.jpg']));
    }
}
