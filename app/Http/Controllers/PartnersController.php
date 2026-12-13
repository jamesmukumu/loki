<?php

namespace App\Http\Controllers;

use App\AuditLogger;
use App\Http\Requests\StorePartnerRequest;
use App\Http\Requests\UpdatePartnerRequest;
use App\Models\partners;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Throwable;

class PartnersController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:draft,published'],
        ]);
        $query = partners::query()->with('user:id,name');
        if ($search = trim($filters['search'] ?? '')) {
            $query->where(function (Builder $query) use ($search): void {
                $query->whereLike('name', '%'.$search.'%')->orWhereLike('website_link', '%'.$search.'%');
            });
        }
        if ($status = $filters['status'] ?? null) {
            $query->where('published', $status === 'published');
        }

        return Inertia::render('Partners/Index', [
            'partners' => $query->latest()->orderByDesc('id')->paginate(10)->withQueryString()
                ->through(fn (partners $partner): array => [
                    ...$partner->toArray(),
                    'image_url' => Storage::disk('public')->url($partner->image_path),
                ]),
            'filters' => $filters,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Partners/Create');
    }

    public function edit(partners $partner): Response
    {
        return Inertia::render('Partners/Create', [
            'partner' => [...$partner->toArray(), 'image_url' => Storage::disk('public')->url($partner->image_path)],
        ]);
    }

    public function store(StorePartnerRequest $request): RedirectResponse
    {
        $partner = new partners;
        $partner->user()->associate($request->user());
        $this->savePartner($request, $partner);
        Log::info('Partner created.', ['partner_id' => $partner->id, 'user_id' => $request->user()->id]);
        AuditLogger::saved('partner.saved', $partner);

        return to_route('partners.index')->with('success', 'Partner created as a draft.');
    }

    public function update(UpdatePartnerRequest $request, partners $partner): RedirectResponse
    {
        $this->savePartner($request, $partner);
        Log::info('Partner updated.', ['partner_id' => $partner->id, 'user_id' => $request->user()->id]);
        AuditLogger::saved('partner.saved', $partner);

        return to_route('partners.index')->with('success', 'Partner updated successfully.');
    }

    public function publication(Request $request, partners $partner): RedirectResponse
    {
        $validated = $request->validate(['published' => ['required', 'boolean']]);
        $partner->published = $validated['published'];
        $partner->saveOrFail();
        Log::info('Partner publication updated.', ['partner_id' => $partner->id, 'user_id' => $request->user()->id, 'published' => $partner->published]);
        AuditLogger::saved('partner.publication', $partner);

        return back()->with('success', $partner->published ? 'Partner published successfully.' : 'Partner unpublished successfully.');
    }

    public function destroy(Request $request, partners $partner): RedirectResponse
    {
        $partner->deleteOrFail();
        $this->removeImage($partner->image_path, $partner->id);
        Log::info('Partner deleted.', ['partner_id' => $partner->id, 'user_id' => $request->user()->id]);
        AuditLogger::event('partner.deleted', ['resource_id' => $partner->id, 'resource_type' => 'partners', 'outcome' => 'deleted']);

        return to_route('partners.index')->with('success', 'Partner deleted successfully.');
    }

    private function savePartner(StorePartnerRequest $request, partners $partner): void
    {
        $path = null;
        $previousPath = $partner->image_path;
        try {
            if ($request->hasFile('image')) {
                $path = $request->file('image')->store('partners', 'public');
                if ($path === false) {
                    AuditLogger::event('upload.failed', ['resource_type' => 'partners', 'outcome' => 'storage_failed'], 'error');
                    throw new RuntimeException('The partner logo could not be saved.');
                }
                $partner->image_path = $path;
            }
            $partner->fill($request->safe()->only(['name', 'slug', 'website_link', 'contact_email', 'contact_phone']));
            $partner->saveOrFail();
        } catch (Throwable $exception) {
            if (is_string($path)) {
                $this->removeImage($path, $partner->id);
            }
            throw $exception;
        }
        if (is_string($path) && is_string($previousPath) && $path !== $previousPath) {
            $this->removeImage($previousPath, $partner->id);
        }
    }

    private function removeImage(string $path, ?int $partnerId): void
    {
        try {
            if (! Storage::disk('public')->delete($path)) {
                throw new RuntimeException('The partner logo could not be removed.');
            }
        } catch (Throwable $exception) {
            Log::error('Partner logo cleanup failed.', ['partner_id' => $partnerId, 'exception' => $exception]);
            AuditLogger::event('upload.cleanup_failed', ['resource_id' => $partnerId, 'resource_type' => 'partners', ...AuditLogger::exceptionContext($exception)], 'error');
        }
    }
}
