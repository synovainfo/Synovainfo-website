<?php

namespace App\Http\Controllers;

use App\Models\Career;
use App\Models\CareerApplication;
use App\Support\FormGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CareerController extends Controller
{
    public function index(): View
    {
        $careers = Career::whereIn('status', [1, '1', true])
            ->orderBy('created_at', 'desc')
            ->get();

        return view('careers.index', compact('careers'));
    }

    public function show(string $slug): View
    {
        $career = Career::where('slug', $slug)
            ->whereIn('status', [1, '1', true])
            ->firstOrFail();

        return view('careers.show', compact('career'));
    }

    /**
     * Rate limited by 'throttle:forms' (see routes/web.php).
     */
    public function apply(Request $request, string $slug): RedirectResponse
    {
        $career = Career::where('slug', $slug)
            ->whereIn('status', [1, '1', true])
            ->firstOrFail();

        // Silent drop for bots that fill the hidden honeypot field.
        if (FormGuard::isBot($request)) {
            return back()->with('success', 'Your application has been submitted successfully.');
        }

        $validated = $request->validate([
            'first_name'   => ['required', 'string', 'max:100'],
            'last_name'    => ['required', 'string', 'max:100'],
            'email'        => ['required', 'email:rfc', 'max:255'],
            'phone'        => ['required', 'string', 'max:30', 'regex:/^[0-9+()\-\s.]{6,30}$/'],
            'linkedin'     => ['nullable', 'url:https', 'max:255'],
            'portfolio'    => ['nullable', 'url:http,https', 'max:255'],
            'cover_letter' => ['nullable', 'string', 'max:5000'],
            // mimes is checked against the file *content*, not just the name.
            'resume'       => ['required', 'file', 'mimes:pdf,doc,docx', 'mimetypes:application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'max:5120'],
        ]);

        // CVs contain personal data: store on the PRIVATE disk
        // (storage/app/private/resumes) with a random name. Admins download
        // them through an authenticated route only.
        $file = $request->file('resume');
        $resumePath = $file->storeAs(
            'resumes',
            Str::ulid()->toBase32().'.'.$file->guessExtension(),
            'local'
        );

        $cover = FormGuard::plain($validated['cover_letter'] ?? null);
        $links = array_filter([
            ! empty($validated['linkedin']) ? 'LinkedIn: '.$validated['linkedin'] : null,
            ! empty($validated['portfolio']) ? 'Portfolio: '.$validated['portfolio'] : null,
        ]);
        if ($links) {
            $cover = trim(($cover ?? '')."\n\n".implode("\n", $links));
        }

        CareerApplication::create([
            'career_id'    => $career->id,
            'name'         => FormGuard::plain($validated['first_name'].' '.$validated['last_name']),
            'email'        => $validated['email'],
            'phone'        => $validated['phone'],
            'cover_letter' => $cover,
            'resume_url'   => $resumePath, // private disk path, not a public URL
            'status'       => 'NEW',
        ]);

        return back()->with('success', 'Your application has been submitted successfully.');
    }
}
