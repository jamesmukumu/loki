<?php

namespace App\Http\Controllers;

use App\AuditLogger;
use App\Http\Requests\SaveContactRequest;
use App\Models\contacts;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ContactsController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Contacts/Edit', [
            'contact' => contacts::query()->first()?->only(contacts::PUBLIC_FIELDS),
            'socialIcons' => contacts::SOCIAL_ICONS,
        ]);
    }

    public function store(SaveContactRequest $request): RedirectResponse
    {
        try {
            $contact = new contacts($request->validated());
            $contact->singleton_key = 1;
            $contact->user_id = $request->user()->id;
            $contact->saveOrFail();
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'contact' => 'Contact details already exist. Reload this page to edit them.',
            ]);
        }

        Log::info('contact.created contact_id='.$contact->getKey());
        AuditLogger::saved('contact.saved', $contact);

        return to_route('contacts.index')->with('success', 'Contact details created successfully.');
    }

    public function update(SaveContactRequest $request): RedirectResponse
    {
        $contact = contacts::query()->where('singleton_key', 1)->firstOrFail();
        $contact->fill($request->validated());

        if ($contact->isDirty() && $contact->saveOrFail()) {
            Log::info('contact.updated contact_id='.$contact->getKey());
        }
        AuditLogger::saved('contact.saved', $contact);

        return to_route('contacts.index')->with('success', 'Contact details updated successfully.');
    }
}
