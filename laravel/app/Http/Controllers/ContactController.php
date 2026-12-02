<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Support\FormGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactController extends Controller
{
    private const THANKS = 'Thank you for contacting us. We will get back to you shortly.';

    public function index(): View
    {
        return view('contact.index');
    }

    /**
     * Rate limited by 'throttle:forms' (see routes/web.php).
     */
    public function submit(Request $request): RedirectResponse
    {
        if (FormGuard::isBot($request)) {
            // Pretend success so bots learn nothing.
            return redirect()->back()->with('success', self::THANKS);
        }

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name'  => ['required', 'string', 'max:100'],
            'email'      => ['required', 'email:rfc', 'max:255'],
            'phone'      => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s.]{6,30}$/'],
            'company'    => ['nullable', 'string', 'max:150'],
            'subject'    => ['required', 'string', 'max:200'],
            'message'    => ['required', 'string', 'min:5', 'max:5000'],
        ]);

        // The contacts table stores a single `name` and has no subject column,
        // so fold the subject into the message to avoid losing it.
        $message = FormGuard::plain($validated['subject'])."\n\n".FormGuard::plain($validated['message']);

        Contact::create([
            'name'       => FormGuard::plain(trim($validated['first_name'].' '.$validated['last_name'])),
            'company'    => FormGuard::plain($validated['company'] ?? null),
            'email'      => $validated['email'],
            'phone'      => $validated['phone'] ?? null,
            'message'    => trim($message),
            'source'     => 'contact_form',
            'ip_address' => $request->ip(),
            'browser'    => mb_substr((string) $request->userAgent(), 0, 255),
        ]);

        return redirect()->back()->with('success', self::THANKS);
    }
}
