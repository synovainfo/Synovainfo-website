<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CareerApplication;
use Illuminate\Support\Facades\Storage;


class CareerApplicationController extends Controller
{
    public function index(\Illuminate\Http\Request $request)
    {
        $query = \App\Models\CareerApplication::query()->latest('created_at');
        if ($request->filled('search')) {
            $search = mb_substr((string) $request->get('search'), 0, 100);
            $query->where('id', 'like', "%$search%");
        }
        $careerApplications = $query->paginate(15);
        return view('admin.career-applications.index', compact('careerApplications'));
    }

    public function show(\App\Models\CareerApplication $careerApplication)
    {
        return view('admin.career-applications.show', compact('careerApplication'));
    }

    /**
     * Stream a CV to an authorised admin. CVs live on the private "local"
     * disk (storage/app/private), never under the public web root.
     */
    public function resume(CareerApplication $careerApplication)
    {
        $path = (string) $careerApplication->resume_url;
        abort_if($path === '' || str_contains($path, '..'), 404);

        foreach (['local', 'public'] as $disk) { // 'public' = legacy uploads
            if (Storage::disk($disk)->exists($path)) {
                $ext = pathinfo($path, PATHINFO_EXTENSION) ?: 'pdf';
                $name = 'resume-'.\Illuminate\Support\Str::slug($careerApplication->name ?: 'applicant').'.'.$ext;

                return Storage::disk($disk)->download($path, $name, [
                    'X-Content-Type-Options' => 'nosniff',
                    'Cache-Control' => 'no-store, private',
                ]);
            }
        }

        abort(404);
    }

    public function destroy(\App\Models\CareerApplication $careerApplication)
    {
        foreach (['local', 'public'] as $disk) {
            if ($careerApplication->resume_url && Storage::disk($disk)->exists($careerApplication->resume_url)) {
                Storage::disk($disk)->delete($careerApplication->resume_url);
            }
        }
        $careerApplication->delete();
        return redirect()->route('admin.career-applications.index')->with('success', 'CareerApplication deleted successfully.');
    }
}