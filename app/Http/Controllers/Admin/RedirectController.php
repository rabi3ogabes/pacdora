<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Redirect;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class RedirectController extends Controller
{
    public function index(Request $request)
    {
        $search = mb_substr((string) $request->query('search', ''), 0, 100);

        return Inertia::render('Seo/Redirects', [
            'redirects' => Redirect::when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('from_path', 'like', "%{$search}%")->orWhere('to_path', 'like', "%{$search}%")))
                ->latest('id')->paginate(30)->withQueryString()
                ->through(fn (Redirect $r) => $r->only(['id', 'from_path', 'to_path', 'status_code', 'hits', 'is_auto']) + ['created_at' => $r->created_at?->toIso8601String()]),
            'filters' => ['search' => $search],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'from_path' => ['required', 'string', 'max:400', 'starts_with:/'],
            // Internal paths only: an open redirect to another domain is never created from here.
            'to_path' => ['required', 'string', 'max:400', 'starts_with:/', 'not_regex:#^//#'],
            'status_code' => ['required', Rule::in([301, 302])],
        ]);
        $from = Redirect::normalize($data['from_path']);
        $to = '/'.ltrim(parse_url($data['to_path'], PHP_URL_PATH) ?: '/', '/');

        if ($from === Redirect::normalize($to)) {
            throw ValidationException::withMessages(['to_path' => 'A URL cannot redirect to itself.']);
        }
        if (str_starts_with($from, '/admin')) {
            throw ValidationException::withMessages(['from_path' => 'Admin URLs cannot be redirected.']);
        }
        if (Redirect::where('from_path', Redirect::normalize($to))->exists()) {
            throw ValidationException::withMessages(['to_path' => 'The destination is itself redirected. Point to the final URL to avoid a chain.']);
        }

        Redirect::updateOrCreate(['from_path' => $from], ['to_path' => $to, 'status_code' => $data['status_code'], 'is_auto' => false]);
        Redirect::where('to_path', $from)->update(['to_path' => $to]);
        Redirect::flushCache();

        return back()->with('success', 'Redirect saved.');
    }

    public function destroy(Redirect $redirect)
    {
        $redirect->delete();

        return back()->with('success', 'Redirect removed.');
    }
}
