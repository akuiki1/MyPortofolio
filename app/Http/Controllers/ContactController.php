<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Mail\ContactMessageMail;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('Public/Contact', [
            'seo' => Seo::make(
                title: __('portfolio.contact.meta_title'),
                description: __('portfolio.contact.meta_description'),
                canonical: route('contact.show'),
            ),
            'recaptcha_site_key' => config('portfolio.contact.recaptcha.enabled')
                ? config('services.recaptcha.site_key')
                : null,
        ]);
    }

    public function store(ContactRequest $request): RedirectResponse
    {
        Mail::to(config('portfolio.contact.recipient'))
            ->send(new ContactMessageMail(
                senderName: $request->validated('name'),
                senderEmail: $request->validated('email'),
                messageSubject: $request->validated('subject'),
                body: $request->validated('message'),
                ip: (string) $request->ip(),
            ));

        return back()->with('success', __('portfolio.contact.sent'));
    }
}
