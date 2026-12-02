<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CompanyPolicy
{
    /**
     * Determine whether the user may view the company.
     *
     * A refusal answers "not found" so one user cannot discover another user's companies.
     */
    public function view(User $user, Company $company): Response
    {
        return $company->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
