<?php

namespace App\Http\Controllers;

use App\Models\Career;
use App\Models\College;
use App\Models\CollegeMedia;
use App\Models\Degree;
use App\Support\Catalog;
use App\Support\Seo;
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
        return Inertia::render('Home')->meta(Seo::page());
    }

    public function map(Request $request): Response
    {
        $degree = $request->filled('degree') ? Degree::with('colleges:id')->find($request->string('degree')) : null;

        return Inertia::render('Map', [
            'highlight' => $degree ? [
                'ids' => $degree->colleges->pluck('id'),
                'label' => $degree->name.' '.$degree->credential_code,
            ] : null,
            'selected' => $request->string('campus')->toString() ?: null,
        ])->meta(Seo::page('Campus map', 'Every Florida college and university on one map, with how far each one is from your high school.'));
    }

    public function college(College $college): Response
    {
        $college->load(['media.campus', 'campuses', 'programs', 'deadlines', 'county.region']);

        return Inertia::render('College', [
            'collegeId' => $college->id,
            'detail' => [
                'street' => $college->street,
                'zip' => $college->zip,
                'phone' => $college->phone,
                'website' => $college->website_url,
                'undergradEnrollment' => $college->undergrad_enrollment,
                'netPriceUrl' => $college->net_price_calculator_url,
                'photos' => $college->media->where('kind', '!=', 'video')->map->toPhoto()->filter(fn ($p) => $p['url'])->values(),
                'video' => $college->media->firstWhere('kind', 'video')?->external_url,
                'campuses' => $college->campuses->map(fn ($c) => [
                    'name' => $c->name, 'street' => $c->street, 'city' => $c->city, 'zip' => $c->zip, 'phone' => $c->phone,
                ]),
                'programs' => $college->programs->map(fn ($p) => self::program($p) + ['degreeId' => $p->degree_id]),
                'deadlines' => $college->deadlines->map(fn ($d) => [
                    'term' => $d->entry_term, 'year' => $d->entry_year, 'kind' => $d->kind,
                    'label' => $d->label, 'dueOn' => $d->due_on?->toDateString(), 'sourceUrl' => $d->source_url,
                ]),
            ],
        ])->meta(Seo::college($college, $college->programs->count()));
    }

    /**
     * @return array<string, mixed>
     */
    private static function program($p): array
    {
        return [
            'name' => $p->name,
            'credential' => $p->credential,
            'department' => $p->department,
            'credits' => $p->credits,
            'url' => $p->url,
            'description' => $p->description,
            'online' => $p->online,
        ];
    }

    public function degrees(): Response
    {
        return Inertia::render('Degrees')->meta(Seo::page('Degrees', 'Certificates, associate and bachelor\'s degrees you can earn in Florida, with how long each takes and the careers it leads to.'));
    }

    public function degree(Degree $degree): Response
    {
        $degree->load(['programs', 'stories.college', 'nextDegrees:id', 'previousDegrees:id', 'careers:id,description']);
        $story = $degree->stories->first();

        return Inertia::render('Degree', [
            'degreeId' => $degree->id,
            'why' => $degree->why,
            'careerDescs' => $degree->careers->pluck('description', 'id'),
            // each college's own version, keyed by college id
            'programs' => $degree->programs->groupBy('college_id')
                ->map(fn ($rows) => $rows->map(fn ($p) => self::program($p))->values()),
            'nextDegrees' => $degree->nextDegrees->pluck('id'),
            'previousDegrees' => $degree->previousDegrees->pluck('id'),
            'story' => $story ? [
                'quote' => $story->quote,
                'name' => $story->person_name,
                'from' => $story->hometown,
                'school' => $story->college?->name,
                'gradYear' => $story->grad_year,
                'now' => $story->current_role,
            ] : null,
        ])->meta(Seo::degree($degree));
    }

    public function careers(): Response
    {
        return Inertia::render('Careers')->meta(Seo::page('Careers', 'Jobs Florida students can train for, with Florida pay, job outlook and the degrees that lead there.'));
    }

    public function career(Career $career): Response
    {
        return Inertia::render('Career', [
            'careerId' => $career->id,
            'desc' => $career->description,
            'day' => $career->day_description,
            'whys' => $career->degrees()->pluck('why', 'degrees.id'),
        ])->meta(Seo::career($career));
    }

    /** Every photo on the site with the credit its licence asks for. */
    public function privacy(): Response
    {
        return Inertia::render('Legal/Privacy', ['legal' => config('legal')])
            ->meta(Seo::page('Privacy Policy', 'What '.config('app.name').' collects, why, and how to see or delete it.'));
    }

    public function terms(): Response
    {
        return Inertia::render('Legal/Terms', ['legal' => config('legal')])
            ->meta(Seo::page('Terms of Use', 'The rules for using '.config('app.name').'.'));
    }

    public function credits(): Response
    {
        $photos = CollegeMedia::with(['college:id,name', 'campus'])->whereNotNull('path')
            ->orderBy('college_id')->orderBy('kind')->orderBy('position')->get()
            ->groupBy(fn ($m) => $m->college->name)->sortKeys()
            ->map(fn ($rows) => $rows->map(fn ($m) => $m->toPhoto())->values());

        return Inertia::render('Credits', ['photos' => $photos]);
    }

    public function search(Request $request): Response
    {
        $q = trim($request->string('q'));
        $catalog = Catalog::get();

        // Best six per group. A title that starts with the query beats a word in
        // the title that starts with it, which beats the query anywhere in the
        // title, which beats a match only in the other text.
        $needle = Str::lower($q);
        $descriptions = mb_strlen($q) > 1 ? Career::pluck('description', 'id') : collect();
        $score = function (string $title, string $rest) use ($needle): int {
            $title = Str::lower($title);

            return match (true) {
                str_starts_with($title, $needle) => 4,
                (bool) preg_match('/\b'.preg_quote($needle, '/').'/u', $title) => 3,
                str_contains($title, $needle) => 2,
                str_contains(Str::lower($rest), $needle) => 1,
                default => 0,
            };
        };
        $match = fn (iterable $items, callable $title, callable $rest) => collect($items)
            ->map(fn ($item) => ['id' => $item['id'], 'title' => $title($item), 'len' => mb_strlen($title($item)), 'score' => $score($title($item), $rest($item))])
            ->filter(fn ($hit) => $hit['score'] > 0)
            // within a rank, a shorter title is the closer match
            ->sortBy([['score', 'desc'], ['len', 'asc'], ['title', 'asc']])
            ->take(6)->pluck('id')->values();

        $found = mb_strlen($q) > 1 ? [
            'colleges' => $match($catalog['colleges'], fn ($c) => $c['name'], fn ($c) => "{$c['short']} {$c['city']} {$c['region']}"),
            'degrees' => $match($catalog['degrees'], fn ($d) => $d['name'], fn ($d) => "{$d['field']} {$d['credential']}"),
            'careers' => $match($catalog['careers'], fn ($c) => $c['title'], fn ($c) => $descriptions[$c['id']] ?? ''),
        ] : ['colleges' => [], 'degrees' => [], 'careers' => []];

        return Inertia::render('Search', [
            'q' => $q,
            'results' => $found,
            'from' => $request->string('from')->toString() ?: '/',
        ]);
    }
}
