<?php

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('only lists the companies of the signed in user', function () {
    $user = User::factory()->create();
    Company::factory()->for($user)->create(['name' => 'Acme Sdn Bhd']);
    Company::factory()->create(['name' => 'Globex Sdn Bhd']);

    $this->actingAs($user)
        ->get(route('companies.index'))
        ->assertOk()
        ->assertSee('Acme Sdn Bhd')
        ->assertDontSee('Globex Sdn Bhd');
});

it('creates a company owned by the signed in user', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('companies.store'), [
            'name' => 'Acme Sdn Bhd',
            'website' => 'https://acme.test',
        ])
        ->assertRedirect();

    expect(Company::firstWhere('name', 'Acme Sdn Bhd')->user_id)->toBe($user->id);
});

it('rejects a duplicate company name for the same user', function () {
    $user = User::factory()->create();
    Company::factory()->for($user)->create(['name' => 'Acme Sdn Bhd']);

    $this->actingAs($user)
        ->post(route('companies.store'), ['name' => 'Acme Sdn Bhd'])
        ->assertSessionHasErrors('name');
});

it('allows the same company name for a different user', function () {
    Company::factory()->create(['name' => 'Acme Sdn Bhd']);
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('companies.store'), ['name' => 'Acme Sdn Bhd'])
        ->assertRedirect();

    expect(Company::where('name', 'Acme Sdn Bhd')->count())->toBe(2);
});

it('does not show another users company', function () {
    $company = Company::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('companies.show', $company))
        ->assertNotFound();
});
