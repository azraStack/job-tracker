<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListJobApplicationsRequest;
use App\Http\Requests\JobApplicationRequest;
use App\Http\Resources\JobApplicationResource;
use App\Models\JobApplication;
use App\Services\JobApplicationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class JobApplicationController extends Controller
{
    public function __construct(private JobApplicationService $applications) {}

    /**
     * GET /api/v1/applications: your applications, newest first, one page at a time.
     */
    public function index(ListJobApplicationsRequest $request): AnonymousResourceCollection
    {
        $applications = $request->user()->jobApplications()
            ->with('company')
            ->when($request->validated('status'), fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate($request->perPage())
            ->withQueryString();

        return JobApplicationResource::collection($applications);
    }

    /**
     * POST /api/v1/applications
     */
    public function store(JobApplicationRequest $request): JsonResponse
    {
        $application = $this->applications->create($request->user(), $request->validated());
        $application->load('company');

        return JobApplicationResource::make($application)
            ->response()
            ->setStatusCode(201);
    }

    /**
     * GET /api/v1/applications/{application}
     */
    public function show(JobApplication $application): JobApplicationResource
    {
        Gate::authorize('view', $application);

        $application->load('company');

        return JobApplicationResource::make($application);
    }

    /**
     * PUT or PATCH /api/v1/applications/{application}
     */
    public function update(JobApplicationRequest $request, JobApplication $application): JobApplicationResource
    {
        Gate::authorize('update', $application);

        $this->applications->update($application, $request->validated());
        $application->load('company');

        return JobApplicationResource::make($application);
    }

    /**
     * DELETE /api/v1/applications/{application}
     */
    public function destroy(JobApplication $application): Response
    {
        Gate::authorize('delete', $application);

        $this->applications->delete($application);

        return response()->noContent();
    }
}