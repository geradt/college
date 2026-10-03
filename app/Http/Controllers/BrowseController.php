<?php

namespace App\Http\Controllers;

use App\Models\Career;
use App\Models\College;
use App\Models\Degree;
use App\Support\Catalog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public browse pages. The shared catalog prop carries the list data; these
 * actions only add what a single page needs on top of it.
 */
class BrowseController extends Controller
{
    public function home(): Response
    {
        return Inertia::render('Home');
    }

    public function map(Request $request): Response
    {
        $degree = $request->filled('degree') ? Degree::with('colleges:id')->find($request->string('degree')) : null;

        return Inertia::render('Map', [
            'highlight' => $degree ? [
                'ids' => $degree->colleges->pluck('id'),
                'label' => $degree->name.' '.$degree->credential,
            ] : null,
            'selected' => $request->string('campus')->toString() ?: null,
        ]);
    }

    public function college(College $college): Response
    {
        return Inertia::render('College', ['collegeId' => $college->id]);
    }

    public function degrees(): Response
    {
        return Inertia::render('Degrees');
    }

    public function degree(Degree $degree): Response
    {
        return Inertia::render('Degree', [
            'degreeId' => $degree->id,
            'courses' => $degree->courses,
            'story' => $degree->story,
        ]);
    }

    public function careers(): Response
    {
        return Inertia::render('Careers');
    }

    public function career(Career $career): Response
    {
        return Inertia::render('Career', [
            'careerId' => $career->id,
            'day' => $career->day,
        ]);
    }

    public function search(Request $request): Response
    {
        $q = trim($request->string('q'));
        $catalog = Catalog::get();

        $match = fn (iterable $items, callable $haystack) => collect($items)
            ->filter(fn ($item) => Str::contains(Str::lower($haystack($item)), Str::lower($q)))
            ->take(6)->pluck('id')->values();

        $found = mb_strlen($q) > 1 ? [
            'colleges' => $match($catalog['colleges'], fn ($c) => "{$c['name']} {$c['short']} {$c['city']} {$c['region']}"),
            'degrees' => $match($catalog['degrees'], fn ($d) => "{$d['name']} {$d['field']} {$d['credential']}"),
            'careers' => $match($catalog['careers'], fn ($c) => "{$c['title']} {$c['desc']}"),
        ] : ['colleges' => [], 'degrees' => [], 'careers' => []];

        return Inertia::render('Search', [
            'q' => $q,
            'results' => $found,
            'from' => $request->string('from')->toString() ?: '/',
        ]);
    }
}
