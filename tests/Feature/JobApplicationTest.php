<?php

use App\Enums\ApplicationStatus;
use App\Models\Company;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows a job application with its company', function () {
    $application = JobApplication::factory()->create();

    $this->actingAs($application->user)
        ->get(route('applications.show', $application))
        ->assertOk()
        ->assertSee($application->role_title)
        ->assertSee($application->company->name);
});

it('counts the job applications belonging to a company', function () {
    $company = Company::factory()->create();
    JobApplication::factory()->count(2)->for($company)->create();

    expect($company->jobApplications()->count())->toBe(2);
});

it('redirects guests to the login page', function () {
    $this->get(route('applications.index'))->assertRedirect(route('login'));
});

it('only lists the applications of the signed in user', function () {
    $user = User::factory()->create();
    JobApplication::factory()->forUser($user)->create(['role_title' => 'Backend Developer']);
    JobApplication::factory()->create(['role_title' => 'Data Engineer']);

    $this->actingAs($user)
        ->get(route('applications.index'))
        ->assertOk()
        ->assertSee('Backend Developer')
        ->assertDontSee('Data Engineer');
});

it('creates an application owned by the signed in user', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();

    $this->actingAs($user)
        ->post(route('applications.store'), [
            'company_id' => $company->id,
            'role_title' => 'Backend Developer',
            'status' => ApplicationStatus::Applied->value,
        ])
        ->assertRedirect();

    $application = JobApplication::firstWhere('role_title', 'Backend Developer');

    expect($application)->not->toBeNull()
        ->and($application->user_id)->toBe($user->id);
});

it('rejects a company that belongs to another user', function () {
    $user = User::factory()->create();
    $company = Company::factory()->create();

    $this->actingAs($user)
        ->post(route('applications.store'), [
            'company_id' => $company->id,
            'role_title' => 'Backend Developer',
            'status' => ApplicationStatus::Wishlist->value,
        ])
        ->assertSessionHasErrors('company_id');

    expect(JobApplication::count())->toBe(0);
});

it('does not show another users application', function () {
    $application = JobApplication::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('applications.show', $application))
        ->assertNotFound();
});

it('does not let a user update another users application', function () {
    $application = JobApplication::factory()->create();

    $this->actingAs(User::factory()->create())
        ->put(route('applications.update', $application), [
            'company_id' => $application->company_id,
            'role_title' => 'Hijacked role',
            'status' => ApplicationStatus::Applied->value,
        ])
        ->assertNotFound();

    expect($application->fresh()->role_title)->not->toBe('Hijacked role');
});

it('does not let a user delete another users application', function () {
    $application = JobApplication::factory()->create();

    $this->actingAs(User::factory()->create())
        ->delete(route('applications.destroy', $application))
        ->assertNotFound();

    expect($application->fresh())->not->toBeNull();
});
