<?php

namespace App\Http\Controllers;

use App\AuditLogger;
use App\Http\Requests\StoreServiceRequest;
use App\Http\Requests\UpdateServiceRequest;
use App\Models\services;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Throwable;

class ServicesController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:draft,published'],
        ]);
        $query = services::query()->with('user:id,name');
        if ($search = trim($filters['search'] ?? '')) {
            $query->where(function (Builder $query) use ($search): void {
                $query->whereLike('name', '%'.$search.'%')->orWhereLike('description', '%'.$search.'%');
            });
        }
        if ($status = $filters['status'] ?? null) {
            $query->where('is_published', $status === 'published');
        }

        return Inertia::render('Services/Index', [
            'services' => $query->latest()->orderByDesc('id')->paginate(10)->withQueryString(),
            'filters' => $filters,
        ]);
    }

    public function edit(services $service): Response
    {
        return Inertia::render('Services/Create', [
            'service' => [...$service->toArray(), 'image_url' => Storage::disk('public')->url($service->image_path)],
        ]);
    }

    public function update(UpdateServiceRequest $request, services $service): RedirectResponse
    {
        $path = null;
        $previousPath = $service->image_path;
        try {
            if ($request->hasFile('image')) {
                $path = $request->file('image')->store('services', 'public');
                if ($path === false) {
                    AuditLogger::event('upload.failed', ['resource_type' => 'services', 'outcome' => 'storage_failed'], 'error');
                    throw new RuntimeException('The service image could not be saved.');
                }
                $service->image_path = $path;
            }
            $service->fill($request->safe()->only(['name', 'service_slug', 'description', 'is_published']));
            $service->saveOrFail();
        } catch (Throwable $exception) {
            Log::error('Service update failed.', ['service_id' => $service->id, 'user_id' => $request->user()->id, 'exception' => $exception]);
            if (is_string($path)) {
                $this->removeImage($path, $service->id);
            }
            throw $exception;
        }
        if (is_string($path) && $previousPath !== $path) {
            $this->removeImage($previousPath, $service->id);
        }
        Log::info('Service updated.', ['service_id' => $service->id, 'user_id' => $request->user()->id]);
        AuditLogger::saved('service.saved', $service);

        return to_route('services.index')->with('success', 'Service updated successfully.');
    }

    public function destroy(Request $request, services $service): RedirectResponse
    {
        try {
            $service->deleteOrFail();
        } catch (Throwable $exception) {
            Log::error('Service deletion failed.', ['service_id' => $service->id, 'user_id' => $request->user()->id, 'exception' => $exception]);
            throw $exception;
        }
        $this->removeImage($service->image_path, $service->id);
        Log::info('Service deleted.', ['service_id' => $service->id, 'user_id' => $request->user()->id]);
        AuditLogger::event('service.deleted', ['resource_id' => $service->id, 'resource_type' => 'services', 'outcome' => 'deleted']);

        return to_route('services.index')->with('success', 'Service deleted successfully.');
    }

    public function publication(Request $request, services $service): RedirectResponse
    {
        $validated = $request->validate(['is_published' => ['required', 'boolean']]);

        Log::info('Service publication payload received.', [
            'service_id' => $service->id, 'user_id' => $request->user()->id, 'payload' => $validated,
        ]);

        try {
            $service->is_published = $request->boolean('is_published');
            $service->saveOrFail();
        } catch (Throwable $exception) {
            Log::error('Service publication failed.', ['service_id' => $service->id, 'user_id' => $request->user()->id, 'exception' => $exception]);
            throw $exception;
        }

        Log::info('Service publication updated.', [
            'service_id' => $service->id, 'user_id' => $request->user()->id, 'is_published' => $service->is_published,
        ]);
        AuditLogger::saved('service.publication', $service);

        return back()->with('success', $service->is_published ? 'Service published successfully.' : 'Service unpublished successfully.');
    }

    private function removeImage(string $path, int $serviceId): void
    {
        try {
            if (! Storage::disk('public')->delete($path)) {
                throw new RuntimeException('The service image could not be removed.');
            }
        } catch (Throwable $exception) {
            Log::error('Service image cleanup failed.', ['service_id' => $serviceId, 'image_path' => $path, 'exception' => $exception]);
            AuditLogger::event('upload.cleanup_failed', ['resource_id' => $serviceId, 'resource_type' => 'services', ...AuditLogger::exceptionContext($exception)], 'error');
        }
    }

    public function create(): Response
    {
        return Inertia::render('Services/Create');
    }

    public function store(StoreServiceRequest $request): JsonResponse|RedirectResponse
    {
        $path = null;

        try {
            $path = $request->file('image')->store('services', 'public');

            if ($path === false) {
                AuditLogger::event('upload.failed', ['resource_type' => 'services', 'outcome' => 'storage_failed'], 'error');
                throw new RuntimeException('The service image could not be saved.');
            }

            $service = new services($request->safe()->only(['name', 'service_slug', 'description', 'is_published']));
            $service->image_path = $path;
            $service->user()->associate($request->user());
            $service->saveOrFail();
        } catch (Throwable $exception) {
            Log::error('Service creation failed.', [
                'user_id' => $request->user()->id,
                'exception' => $exception,
            ]);

            if (is_string($path)) {
                try {
                    if (! Storage::disk('public')->delete($path)) {
                        throw new RuntimeException('The service image could not be removed.');
                    }
                } catch (Throwable $cleanupException) {
                    Log::error('Service image cleanup failed.', [
                        'user_id' => $request->user()->id,
                        'image_path' => $path,
                        'exception' => $cleanupException,
                    ]);
                    AuditLogger::event('upload.cleanup_failed', ['resource_type' => 'services', ...AuditLogger::exceptionContext($cleanupException)], 'error');
                }
            }

            throw $exception;
        }

        Log::info('Service created.', ['service_id' => $service->id, 'user_id' => $request->user()->id]);
        AuditLogger::saved('service.saved', $service);

        if ($request->header('X-Inertia') || ! $request->expectsJson()) {
            return to_route('services.create')->with('success', 'Service created successfully.');
        }

        return response()->json(['data' => $service], 201);
    }
}
