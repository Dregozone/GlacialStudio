<?php

namespace App\Http\Controllers;

use App\Enums\PageEventName;
use App\Models\ContactMessage;
use App\Models\PageEvent;
use App\Services\TurnstileVerifier;
use App\Support\ContactInputSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FormController extends Controller
{
    public function submit(Request $request, TurnstileVerifier $turnstileVerifier, ContactInputSanitizer $contactInputSanitizer): RedirectResponse
    {
        $request->merge($contactInputSanitizer->sanitize(
            $request->input('name'),
            $request->input('email'),
            $request->input('message'),
        ));

        $request->merge($contactInputSanitizer->sanitizeQualifiers(
            $request->input('project_type'),
            $request->input('budget'),
            $request->input('timeline'),
            $request->input('referral_source'),
        ));

        if (! $turnstileVerifier->verify($request->input('cf-turnstile-response'), 'contact', $request->ip())) {
            return back()
                ->withInput($request->only(ContactInputSanitizer::FIELDS))
                ->withErrors(['cfTurnstileResponse' => 'Security check failed. Please try again.']);
        }

        $validated = $request->validate(ContactInputSanitizer::rules());

        ContactMessage::query()->create($validated);

        PageEvent::record($request, PageEventName::FormSubmit, 'contact', '/');

        return redirect()->route('home')->with('success', 'Message sent successfully!');
    }
}
