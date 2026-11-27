<?php

namespace App\Support;

use App\Models\Career;
use App\Models\College;
use App\Models\Degree;

/**
 * Title, description and share image for the first HTML a page sends. Pages
 * render in the browser, but link previews (iMessage, Slack, Facebook, X)
 * and some crawlers read only that HTML, so it has to carry them. Vue's
 * <Head> takes over the title once the page is running.
 */
final class Seo
{
    public const IMAGE = '/images/share.png';

    public const DESCRIPTION = 'Pick a career, find the degree that gets you there, and see which Florida colleges and universities offer it. Free for Florida students.';

    /** The site's name, from APP_NAME. */
    public static function site(): string
    {
        return config('app.name');
    }

    /**
     * @return array{title: string, description: string, url: string, image: string, imageAlt: string}
     */
    public static function page(?string $title = null, ?string $description = null): array
    {
        $base = rtrim(config('app.url'), '/');

        return [
            'title' => $title ? "{$title} · ".self::site() : self::site().' · Find Your Career, Degree & College',
            'description' => self::clip($description ?? self::DESCRIPTION),
            // always the main domain, so a copy at another address doesn't compete in search
            'url' => $base.'/'.ltrim(request()->path(), '/'),
            'image' => $base.self::IMAGE,
            'imageAlt' => self::site().': find your career, degree and college in Florida.',
        ];
    }

    public static function college(College $college, int $programs): array
    {
        $kind = lcfirst($college->sector->label);

        return self::page($college->name,
            "{$college->name} is a {$kind} in {$college->city}, Florida. Compare its tuition, admission, {$programs} programs and campuses.");
    }

    public static function degree(Degree $degree): array
    {
        return self::page("{$degree->name} {$degree->credential_code}", $degree->why);
    }

    public static function career(Career $career): array
    {
        return self::page($career->title, $career->description);
    }

    /** Search results show about 155 characters, so end there on a whole word. */
    public static function clip(string $text, int $max = 155): string
    {
        $text = trim(preg_replace('/\s+/', ' ', strip_tags($text)));
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        $cut = mb_substr($text, 0, $max - 1);

        return rtrim(mb_substr($cut, 0, mb_strrpos($cut, ' ') ?: $max - 1), ' ,;:.').'…';
    }
}
