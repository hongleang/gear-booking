<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerSearchTest extends TestCase
{
    use RefreshDatabase;

    public function testItSearchesByNameOrEmail(): void
    {
        $ada = Customer::factory()->create(['name' => 'Ada Lovelace', 'email' => 'ada@example.com']);
        $grace = Customer::factory()->create(['name' => 'Grace Hopper', 'email' => 'navy@example.com']);

        $user = User::factory()->staff()->create();

        $this->actingAs($user)
            ->getJson(route('customers.search', ['search' => 'lovelace']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ada->id)
            ->assertJsonPath('data.0.email', 'ada@example.com');

        $this->actingAs($user)
            ->getJson(route('customers.search', ['search' => 'navy@']))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $grace->id);
    }

    public function testAnEmptySearchReturnsTheFirstCustomersByName(): void
    {
        Customer::factory()->count(12)->create();

        $names = $this->actingAs(User::factory()->create())
            ->getJson(route('customers.search'))
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->json('data.*.name');

        $sorted = $names;
        sort($sorted);

        $this->assertSame($sorted, $names);
    }

    public function testWildcardsAreTreatedAsLiteralCharacters(): void
    {
        Customer::factory()->count(3)->create();

        $this->actingAs(User::factory()->create())
            ->getJson(route('customers.search', ['search' => '%']))
            ->assertJsonCount(0, 'data');
    }

    public function testSearchTermIsLimitedInLength(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson(route('customers.search', ['search' => str_repeat('a', 101)]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('search');
    }

    public function testGuestsCannotSearchCustomers(): void
    {
        $this->getJson(route('customers.search', ['search' => 'a']))->assertUnauthorized();
    }

    public function testUnverifiedUsersCannotSearchCustomers(): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->getJson(route('customers.search'))
            ->assertForbidden();
    }
}
