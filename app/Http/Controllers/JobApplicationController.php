<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Http\Requests\JobApplicationRequest;
use App\Http\Requests\StoreJobApplicationRequest;
use App\Models\Company;
use App\Models\JobApplication;
use App\Services\JobApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class JobApplicationController extends Controller
{
    public function __construct(private JobApplicationService $applications) {}

    public function index(Request $request): View
    {
        $applications = $request->user()->jobApplications()
            ->with('company')
            ->latest()
            ->get();

        return view('applications.index', ['applications' => $applications]);
    }

    public function create(): View
    {
        return view('applications.create', [
            'application' => new JobApplication(['status' => ApplicationStatus::Wishlist]),
            'companies' => Company::orderBy('name')->get(),
            'statuses' => ApplicationStatus::cases(),
        ]);
    }

    public function store(StoreJobApplicationRequest $request): RedirectResponse
    {
        $application = $this->applications->create($request->user(), $request->validated());

        return redirect()
            ->route('applications.show', $application)
            ->with('status', 'Application added.');
    }

    public function show(JobApplication $application): View
    {
        Gate::authorize('view', $application);

        return view('applications.show', ['application' => $application]);
    }

    public function edit(JobApplication $application): View
    {
        Gate::authorize('update', $application);

        return view('applications.edit', [
            'application' => $application,
            'companies' => Company::orderBy('name')->get(),
            'statuses' => ApplicationStatus::cases(),
        ]);
    }

    public function update(JobApplicationRequest $request, JobApplication $application): RedirectResponse
    {
        Gate::authorize('update', $application);

        $this->applications->update($application, $request->validated());

        return redirect()
            ->route('applications.show', $application)
            ->with('status', 'Application updated.');
    }

    public function destroy(JobApplication $application): RedirectResponse
    {
        Gate::authorize('delete', $application);

        $this->applications->delete($application);

        return redirect()
            ->route('applications.index')
            ->with('status', 'Application deleted.');
    }
}