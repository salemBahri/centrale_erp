<?php

namespace Tests\Feature\Core;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['rabt.error_pages' => true]);

        Route::middleware('web')->group(function () {
            Route::get('/_test/forbidden', fn () => abort(403));
            Route::get('/_test/unavailable', fn () => abort(503));
            Route::get('/_test/boom', fn () => throw new RuntimeException('boom'));
            Route::get('/_test/expired', fn () => throw new TokenMismatchException('expired'));
        });
    }

    public function test_an_unknown_page_shows_the_friendly_404(): void
    {
        $this->get('/no-such-page')
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 404));
    }

    public function test_the_404_also_works_for_a_signed_in_user(): void
    {
        $this->actingAs(User::factory()->create())->get('/no-such-page')
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 404));
    }

    public function test_a_forbidden_page_shows_the_friendly_403(): void
    {
        $this->get('/_test/forbidden')
            ->assertForbidden()
            ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 403));
    }

    public function test_a_server_error_shows_the_friendly_500(): void
    {
        $this->get('/_test/boom')
            ->assertStatus(500)
            ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 500));
    }

    public function test_an_unavailable_service_shows_the_friendly_503(): void
    {
        $this->get('/_test/unavailable')
            ->assertStatus(503)
            ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 503));
    }

    public function test_an_error_inside_a_route_keeps_the_language_and_shared_props(): void
    {
        $this->post('/locale', ['locale' => 'ar']);

        $this->get('/_test/forbidden')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Error')
                ->where('locale', 'ar')
                ->where('direction', 'rtl'));
    }

    public function test_an_expired_session_goes_back_with_a_message(): void
    {
        $this->get('/_test/expired')
            ->assertRedirect()
            ->assertSessionHas('error', __('The page expired, please try again.'));
    }

    public function test_when_switched_off_the_framework_output_is_kept(): void
    {
        config(['rabt.error_pages' => false]);

        $response = $this->get('/no-such-page')->assertNotFound();

        $this->assertStringNotContainsString('data-page', $response->getContent());
    }
}
