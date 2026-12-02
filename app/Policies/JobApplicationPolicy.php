<?php

namespace App\Policies;

use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class JobApplicationPolicy
{
    /**
     * Determine whether the user may view the application.
     *
     * A refusal answers "not found" so one user cannot discover another user's applications.
     */
    public function view(User $user, JobApplication $application): Response
    {
        return $this->owns($user, $application);
    }

    /**
     * Determine whether the user may update the application.
     */
    public function update(User $user, JobApplication $application): Response
    {
        return $this->owns($user, $application);
    }

    /**
     * Determine whether the user may delete the application.
     */
    public function delete(User $user, JobApplication $application): Response
    {
        return $this->owns($user, $application);
    }

    /**
     * Determine whether the user owns the application.
     */
    private function owns(User $user, JobApplication $application): Response
    {
        return $application->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
