<?php

namespace App\Support;

use App\Models\Career;
use App\Models\College;
use App\Models\Degree;
use Illuminate\Support\Facades\Cache;

/**
 * The read-only dataset every page browses: campuses, degrees, careers and
 * the links between them. It is small and changes only on reseed, so it is
 * cached whole and sent to the browser once per session (Inertia::once).
 */
class Catalog
{
    public const CACHE_KEY = 'catalog.v1';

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
        $colleges = College::orderBy('name')->get()->map(fn (College $c) => [
            'id' => $c->id,
            'name' => $c->name,
            'short' => $c->short,
            'type' => $c->type,
            'city' => $c->city,
            'region' => $c->region,
            'lat' => $c->lat,
            'lon' => $c->lon,
            'students' => $c->students,
            'setting' => $c->setting,
            'tuition' => $c->tuition,
            'admit' => $c->admit,
            'vibe' => $c->vibe,
            'housing' => $c->housing,
        ]);

        $degrees = Degree::with(['colleges:id', 'careers:id'])->orderBy('name')->get()->map(fn (Degree $d) => [
            'id' => $d->id,
            'name' => $d->name,
            'credential' => $d->credential,
            'field' => $d->field,
            'years' => $d->years,
            'why' => $d->why,
            'careers' => $d->careers->pluck('id'),
            'colleges' => $d->colleges->pluck('id'),
        ]);

        $careers = Career::orderBy('title')->get()->map(fn (Career $c) => self::career($c));

        return [
            'colleges' => $colleges,
            'degrees' => $degrees,
            'careers' => $careers,
            'sectors' => config('florida.sectors'),
            'strengths' => config('florida.strengths'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function career(Career $c): array
    {
        return [
            'id' => $c->id,
            'title' => $c->title,
            'flMedian' => $c->fl_median,
            'payLow' => $c->pay_low,
            'payHigh' => $c->pay_high,
            'growth' => $c->growth,
            'desc' => $c->description,
        ];
    }
}
