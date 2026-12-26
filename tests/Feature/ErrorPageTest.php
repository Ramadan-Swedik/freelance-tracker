<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_wrong_address_shows_the_error_page(): void
    {
        $this->get('/no-such-page')
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page->component('error')->where('status', 404));
    }

    public function test_another_freelancers_client_shows_the_error_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('clients.edit', Client::factory()->create()))
            ->assertForbidden()
            ->assertInertia(fn (Assert $page) => $page->component('error')->where('status', 403));
    }

    public function test_a_server_error_shows_the_error_page_only_when_not_developing(): void
    {
        Route::get('/broken', fn () => throw new RuntimeException('Broken'));

        config(['app.debug' => false]);
        $this->get('/broken')
            ->assertInternalServerError()
            ->assertInertia(fn (Assert $page) => $page->component('error')->where('status', 500));

        config(['app.debug' => true]);
        $this->withHeader('X-Inertia', 'true')
            ->get('/broken')
            ->assertInternalServerError()
            ->assertHeaderMissing('X-Inertia');
    }

    public function test_a_failed_save_does_not_replace_the_form(): void
    {
        $this->actingAs(User::factory()->create())
            ->withHeader('X-Inertia', 'true')
            ->delete('/clients/99999')
            ->assertNotFound()
            ->assertHeaderMissing('X-Inertia');
    }

    public function test_a_json_request_still_gets_json(): void
    {
        $this->getJson('/no-such-page')->assertNotFound()->assertJsonStructure(['message']);
    }
}
