<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Models\JobApplication;
use App\Models\User;

class JobApplicationService
{
    /**
     * Create an application owned by this user.
     *
     * @param  array<string, mixed>  $data  The validated fields.
     */
    public function create(User $user, array $data): JobApplication
    {
        $application = new JobApplication($data);

        // user_id is not fillable: the owner is set through the relationship, never from the input.
        $application->user()->associate($user);

        $this->fillAppliedOn($application);
        $application->save();

        return $application;
    }

    /**
     * Update an application with new values.
     *
     * @param  array<string, mixed>  $data  The validated fields.
     */
    public function update(JobApplication $application, array $data): JobApplication
    {
        $application->fill($data);

        $this->fillAppliedOn($application);
        $application->save();

        return $application;
    }

    /**
     * Delete an application.
     */
    public function delete(JobApplication $application): void
    {
        $application->delete();
    }

    /**
     * The business rule: an application that has left the wishlist was sent on some day. If nobody
     * said which day, it is today.
     */
    private function fillAppliedOn(JobApplication $application): void
    {
        if ($application->status !== ApplicationStatus::Wishlist && $application->applied_on === null) {
            $application->applied_on = today();
        }
    }
}