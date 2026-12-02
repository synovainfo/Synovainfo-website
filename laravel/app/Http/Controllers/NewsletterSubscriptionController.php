<?php

namespace App\Http\Controllers;

use App\Models\Subscriber;
use App\Support\FormGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NewsletterSubscriptionController extends Controller
{
    private const THANKS = 'Thank you for subscribing to Synova Infotech updates.';

    /**
     * Public newsletter opt-in. Rate limited by 'throttle:forms'.
     */
    public function store(Request $request): RedirectResponse
    {
        if (FormGuard::isBot($request)) {
            return back()->with('newsletter_success', self::THANKS);
        }

        $validated = $request->validate([
            'newsletter_email' => ['required', 'email:rfc', 'max:255'],
        ]);

        Subscriber::updateOrCreate(
            ['email' => strtolower(trim($validated['newsletter_email']))],
            [
                'status' => 'subscribed',
                'source' => 'footer_newsletter',
                'subscribed_at' => now(),
                'unsubscribed_at' => null,
            ]
        );

        return back()->with('newsletter_success', self::THANKS);
    }
}
