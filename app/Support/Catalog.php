<?php

namespace App\Support;

use App\Models\Career;
use App\Models\College;
use App\Models\CollegeMedia;
use App\Models\Degree;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The read-only dataset every page browses: colleges, degrees, careers, the
 * links between them and the small lookups that label them. It changes only
 * on reseed, so it is cached whole and sent to the browser once per session
 * (Inertia::once). Detail a single page needs, like a college's photos, a
 * degree's programs, or the longer why and description text, comes from that
 * page's controller instead, which keeps the first download small.
 *
 * A fact we couldn't find is null here and the pages show Unknown.
 */
class Catalog
{
    public const CACHE_KEY = 'catalog.v4';

    /**
     * @return array<string, mixed>
     */
    public static function get(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => self::build());
    }

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array<string, mixed>
     */
    private static function build(): array
    {
        $regions = DB::table('counties')->join('regions', 'regions.id', '=', 'counties.region_id')
            ->pluck('regions.name', 'counties.id');
        $covers = CollegeMedia::with('campus')->where('kind', 'campus')->orderBy('position')->get()
            ->unique('college_id')->keyBy('college_id');

        $colleges = College::orderBy('name')->get()->map(fn (College $c) => [
            'id' => $c->id,
            'name' => $c->name,
            'short' => $c->short_name,
            'sector' => $c->sector_id,
            'city' => $c->city,
            'region' => $regions[$c->county_id],
            'lat' => $c->lat,
            'lon' => $c->lon,
            'enrollment' => $c->enrollment,
            'setting' => $c->setting,
            'tuition' => $c->tuition_in_state,
            'tuitionOut' => $c->tuition_out_of_state,
            'tuitionYear' => $c->tuition_year,
            'admitRate' => $c->admit_rate,
            'avgGpa' => $c->avg_gpa,
            'openAdmission' => $c->open_admission,
            'rollingAdmission' => $c->rolling_admission,
            'testPolicy' => $c->test_policy,
            'vibe' => $c->vibe,
            'housing' => $c->housing,
            'cover' => isset($covers[$c->id]) && $covers[$c->id]->url() ? $covers[$c->id]->toPhoto() : null,
        ]);

        $fields = DB::table('fields')->orderBy('position')->get(['id', 'name']);
        $fieldNames = $fields->pluck('name', 'id');
        $programs = DB::table('college_programs')->distinct()->get(['degree_id', 'college_id'])
            ->groupBy('degree_id')->map(fn ($rows) => $rows->pluck('college_id')->sort()->values());
        $links = DB::table('career_degree')->orderBy('career_id')->get()
            ->groupBy('degree_id')->map(fn ($rows) => $rows->pluck('career_id')->values());

        $degrees = Degree::orderBy('name')->orderBy('credential_code')->get()->map(fn (Degree $d) => [
            'id' => $d->id,
            'name' => $d->name,
            'credential' => $d->credential_code,
            'field' => $fieldNames[$d->field_id],
            'fieldId' => $d->field_id,
            'years' => $d->duration_label,
            'monthsMin' => $d->duration_min_months,
            'monthsMax' => $d->duration_max_months,
            'careers' => $links[$d->id] ?? [],
            'colleges' => $programs[$d->id] ?? [],
        ]);

        $outlooks = DB::table('outlooks')->orderBy('rank')->get(['id', 'label', 'rank']);
        $careers = Career::orderBy('title')->get()->map(fn (Career $c) => self::career($c, $outlooks->keyBy('id')));

        return [
            'colleges' => $colleges,
            'degrees' => $degrees,
            'careers' => $careers,
            'sectors' => self::sectors(),
            'strengths' => self::strengths(),
            'fields' => $fields,
            'outlooks' => $outlooks,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function career(Career $c, $outlooks = null): array
    {
        $outlook = $c->outlook_id ? ($outlooks[$c->outlook_id] ?? $c->outlook) : null;

        return [
            'id' => $c->id,
            'title' => $c->title,
            'payLow' => $c->pay_low,
            'payMedian' => $c->pay_median,
            'payHigh' => $c->pay_high,
            'payYear' => $c->pay_year,
            'payArea' => $c->pay_area,
            'payHourly' => (bool) $c->pay_hourly,
            'outlook' => $outlook?->label,
            'outlookRank' => $outlook?->rank,
            'outlookNote' => $c->outlook_note,
        ];
    }

    /** Sector labels from the table, with the colours from config/florida.php. */
    private static function sectors(): array
    {
        $colours = config('florida.sector_colours');

        return DB::table('sectors')->orderBy('position')->get()->mapWithKeys(fn ($s) => [$s->id => [
            'label' => $s->label,
            'short' => $s->short_label,
            'control' => $s->control,
        ] + ($colours[$s->id] ?? $colours['default'])])->all();
    }

    /** Strength metrics and each scored college's scores, keyed by metric id. */
    private static function strengths(): array
    {
        return [
            'metrics' => DB::table('strength_metrics')->orderBy('position')->get(['id', 'label', 'note']),
            'scores' => DB::table('college_strengths')->get()->groupBy('college_id')
                ->map(fn ($rows) => $rows->pluck('score', 'metric_id')),
        ];
    }
}
