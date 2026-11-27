<?php

namespace App\Admin;

/** Every table the admin can manage, in nav order. */
final class Registry
{
    /** @var list<class-string<resource>> */
    public const RESOURCES = [
        Resources\Users::class,
        Resources\SavedColleges::class,
        Resources\SavedDegrees::class,
        Resources\PlanTasks::class,
        Resources\Colleges::class,
        Resources\Campuses::class,
        Resources\Programs::class,
        Resources\Degrees::class,
        Resources\Careers::class,
        Resources\HighSchools::class,
        Resources\Media::class,
        Resources\Deadlines::class,
        Resources\TestDates::class,
        Resources\Events::class,
        Resources\Strengths::class,
        Resources\Stories::class,
        Resources\CareerDegree::class,
        Resources\Pathways::class,
        Resources\Sectors::class,
        Resources\Regions::class,
        Resources\Counties::class,
        Resources\Fields::class,
        Resources\Credentials::class,
        Resources\Outlooks::class,
        Resources\StrengthMetrics::class,
    ];

    public static function find(string $slug): ?Resource
    {
        foreach (self::RESOURCES as $class) {
            if ($class::$slug === $slug) {
                return new $class;
            }
        }

        return null;
    }

    /**
     * The sidebar: groups of {slug, label, count}.
     *
     * @return list<array{group: string, items: list<array{slug: string, label: string}>}>
     */
    public static function nav(): array
    {
        return collect(self::RESOURCES)
            ->groupBy(fn ($class) => $class::$group)
            ->map(fn ($classes, $group) => [
                'group' => $group,
                'items' => $classes->map(fn ($c) => ['slug' => $c::$slug, 'label' => $c::$label])->values()->all(),
            ])
            ->values()->all();
    }
}
