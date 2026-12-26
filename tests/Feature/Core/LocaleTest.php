<?php

namespace Tests\Feature\Core;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_the_default_language_comes_from_the_configuration(): void
    {
        $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('locale', config('app.locale')));
    }

    public function test_a_guest_can_switch_to_arabic_and_the_page_turns_right_to_left(): void
    {
        $this->post('/locale', ['locale' => 'ar'])->assertRedirect();

        $this->get('/login')
            ->assertInertia(fn (Assert $page) => $page->where('locale', 'ar')->where('direction', 'rtl'))
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false);
    }

    public function test_french_and_english_are_left_to_right(): void
    {
        foreach (['fr', 'en'] as $locale) {
            $this->post('/locale', ['locale' => $locale]);

            $this->get('/login')
                ->assertInertia(fn (Assert $page) => $page->where('locale', $locale)->where('direction', 'ltr'))
                ->assertSee('dir="ltr"', false);
        }
    }

    public function test_an_unsupported_language_is_refused(): void
    {
        $this->from('/login')->post('/locale', ['locale' => 'de'])->assertSessionHasErrors('locale');
        $this->from('/login')->post('/locale', [])->assertSessionHasErrors('locale');

        $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('locale', config('app.locale')));
    }

    public function test_a_signed_in_user_keeps_the_language_for_next_time(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/locale', ['locale' => 'fr'])->assertRedirect();
        $this->assertSame('fr', $user->fresh()->locale);

        $this->flushSession();

        $this->actingAs($user->fresh())->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page->where('locale', 'fr'));
    }

    public function test_the_language_chosen_in_this_session_wins_over_the_saved_one(): void
    {
        $user = User::factory()->create(['locale' => 'fr']);

        $this->actingAs($user)->withSession(['locale' => 'ar'])->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page->where('locale', 'ar')->where('direction', 'rtl'));
    }

    public function test_changing_the_language_leaves_no_audit_trace(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/locale', ['locale' => 'ar']);

        $this->assertSame(0, AuditLog::where('event', 'updated')->count());
    }

    public function test_a_stored_language_that_is_no_longer_supported_falls_back_to_the_default(): void
    {
        $user = User::factory()->create(['locale' => 'de']);

        $this->actingAs($user)->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page->where('locale', config('app.locale')));
    }

    public function test_shared_props_expose_a_minimal_user_the_languages_and_flash_messages(): void
    {
        $user = User::factory()->create(['name' => 'Amel']);

        $this->actingAs($user)->withSession(['success' => 'Saved'])->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.user.id', $user->id)
                ->where('auth.user.name', 'Amel')
                ->has('auth.user.email')
                ->missing('auth.user.password')
                ->missing('auth.user.remember_token')
                ->where('auth.permissions', fn ($permissions) => collect($permissions)->sort()->values()->all() === ['items.view', 'units.view', 'warehouses.view'])
                ->has('locales', 3)
                ->has('locales.0', fn (Assert $l) => $l->where('code', 'ar')->where('name', 'العربية')->where('dir', 'rtl'))
                ->where('displayTimezone', 'Africa/Tunis')
                ->where('flash.success', 'Saved')
                ->where('flash.error', null));
    }

    public function test_a_guest_has_no_user_in_the_shared_props(): void
    {
        $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('auth.user', null));
    }

    public function test_the_login_error_is_translated(): void
    {
        $this->post('/locale', ['locale' => 'fr']);
        $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong-password'])
            ->assertSessionHasErrors(['email' => 'Ces identifiants ne correspondent pas à nos enregistrements.']);

        $this->post('/locale', ['locale' => 'ar']);
        $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong-password'])
            ->assertSessionHasErrors(['email' => 'بيانات الاعتماد هذه لا تتطابق مع سجلاتنا.']);
    }

    public function test_the_json_translations_are_loaded_by_laravel(): void
    {
        app()->setLocale('fr');
        $this->assertSame('Tableau de bord', __('Dashboard'));

        app()->setLocale('ar');
        $this->assertSame('لوحة التحكم', __('Dashboard'));

        app()->setLocale('en');
        $this->assertSame('Dashboard', __('Dashboard'));
    }
}
