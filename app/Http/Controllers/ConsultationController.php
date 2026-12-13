<?php

namespace App\Http\Controllers;

use App\AuditLogger;
use App\EnquiryService;
use App\Http\Requests\ConsultationIndexRequest;
use App\Http\Requests\UpdateConsultationStatusRequest;
use App\Models\enquiries;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ConsultationController extends Controller
{
    public function index(ConsultationIndexRequest $request): Response
    {
        $filters = $request->safe()->only(['search', 'status', 'service']);
        $query = enquiries::query()->select(['id', 'ref', 'name', 'email', 'service_needed', 'is_resolved', 'created_at']);

        if ($search = trim($filters['search'] ?? '')) {
            $query->where(function (Builder $query) use ($search): void {
                $query->whereLike('name', '%'.$search.'%')
                    ->orWhereLike('email', '%'.$search.'%')
                    ->orWhereRaw('CAST(ref AS TEXT) LIKE ?', ['%'.$search.'%']);
            });
        }

        if ($status = $filters['status'] ?? null) {
            $query->where('is_resolved', $status === 'resolved');
        }

        if ($service = $filters['service'] ?? null) {
            $query->where('service_needed', $service);
        }

        return Inertia::render('Consultations/Index', [
            'consultations' => $query->latest()->orderByDesc('id')->paginate(10)->withQueryString(),
            'filters' => $filters,
            'services' => EnquiryService::options(),
        ]);
    }

    public function show(enquiries $enquiry): Response
    {
        return Inertia::render('Consultations/Show', ['consultation' => $enquiry]);
    }

    public function update(UpdateConsultationStatusRequest $request, enquiries $enquiry): RedirectResponse
    {
        $enquiry->is_resolved = $request->boolean('is_resolved');
        $enquiry->save();
        AuditLogger::saved('consultation.updated', $enquiry);

        return back()->with('success', $enquiry->is_resolved ? 'Enquiry marked as resolved.' : 'Enquiry reopened.');
    }
}
