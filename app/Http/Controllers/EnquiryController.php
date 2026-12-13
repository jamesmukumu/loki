<?php

namespace App\Http\Controllers;

use App\AuditLogger;
use App\Http\Requests\StoreEnquiryRequest;
use App\Jobs\SendEnquiryConfirmation;
use App\Models\enquiries;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

class EnquiryController extends Controller
{
    public function store(StoreEnquiryRequest $request): RedirectResponse
    {
        $enquiry = DB::transaction(function () use ($request): enquiries {
            $enquiry = new enquiries($request->validated());
            $enquiry->user()->associate($request->user());
            $enquiry->save();

            Queue::connection('database')->push(new SendEnquiryConfirmation($enquiry));

            return $enquiry;
        });

        AuditLogger::saved('enquiry.created', $enquiry);

        return redirect('/#contact')->with('enquiryReference', $enquiry->ref);
    }
}
