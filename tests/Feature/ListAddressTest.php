<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ListAddressTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, string, string|null}>
     */
    public static function malformedFilters(): array
    {
        return [
            'clients search' => ['clients.index', 'search', ''],
            'projects search' => ['projects.index', 'search', ''],
            'projects status' => ['projects.index', 'status', null],
            'invoices search' => ['invoices.index', 'search', ''],
            'invoices status' => ['invoices.index', 'status', null],
        ];
    }

    #[DataProvider('malformedFilters')]
    public function test_a_filter_sent_as_a_list_is_ignored(string $route, string $filter, ?string $expected): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route($route, [$filter => ['paid']]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where("filters.{$filter}", $expected));
    }
}
