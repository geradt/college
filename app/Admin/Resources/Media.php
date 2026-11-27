<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Photos and video tours. A photo is a file on the media disk (local
 * storage, or the Laravel Cloud bucket when hosted); a video is a YouTube link. Deleting a row
 * leaves the file where it is.
 */
class Media extends Resource
{
    public static string $slug = 'media';

    public static string $table = 'college_media';

    public static string $label = 'Photos and video';

    public static string $singular = 'photo or video';

    public static string $group = 'College details';

    public static bool $timestamps = true;

    public const LICENSES = ['CC0', 'Public domain', 'CC BY 2.0', 'CC BY 2.5', 'CC BY 3.0', 'CC BY 4.0', 'CC BY-SA 2.0', 'CC BY-SA 2.5', 'CC BY-SA 3.0', 'CC BY-SA 4.0', 'Permission'];

    public function fields(): array
    {
        return [
            Field::belongsTo('college_id', 'colleges')->required()->label('College'),
            Field::belongsTo('college_campus_id', 'college_campuses', 'name', 'id', 'college_id')->label('Campus')->help('Blank for the main campus.'),
            Field::select('kind', ['campus' => 'Campus', 'dorm' => 'Dorm', 'town' => 'Town', 'video' => 'Video tour'])->required(),
            Field::image('upload')->label('Upload a photo')->help('JPEG, PNG or WebP, up to 8 MB. Replaces the file below.'),
            Field::text('path')->label('File key')->help('Where the file sits on the media disk, e.g. media/uf/campus-1.jpg.'),
            Field::text('disk', 20)->readonly(),
            Field::url('external_url')->label('Video link')->help('YouTube link, for a video tour only.'),
            Field::integer('width', 0, 65535),
            Field::integer('height', 0, 65535),
            Field::text('alt_text')->label('Alt text'),
            Field::text('caption', 120),
            Field::text('credit', 120)->help('Photographer or owner, as the licence asks.'),
            Field::select('license', self::LICENSES)->label('Licence'),
            Field::url('license_url')->label('Licence link'),
            Field::url('source_url')->label('Where it came from'),
            Field::text('permission_note')->help('For Permission: who said yes, and when.'),
            Field::integer('position', 0, 255)->required()->help('Lowest campus photo is the cover.'),
        ];
    }

    public function columns(): array
    {
        return ['college_id', 'kind', 'path', 'license', 'position'];
    }

    public function searchable(): array
    {
        return ['college_id', 'path', 'credit', 'caption'];
    }

    public function orderBy(): array
    {
        return ['college_id', 'asc'];
    }

    public function title(object $row): string
    {
        return "{$row->college_id} {$row->kind} {$row->position}";
    }

    public function check(array $data, ?object $row): array
    {
        $errors = [];
        $hasFile = ($data['upload'] ?? null) || filled($data['path'] ?? null);
        $hasLink = filled($data['external_url'] ?? null);

        if ($data['kind'] === 'video') {
            if (! $hasLink) {
                $errors['external_url'] = 'A video tour needs its link.';
            }
            if ($hasFile) {
                $errors['path'] = 'A video tour is a link, not a file.';
            }
        } else {
            if (! $hasFile) {
                $errors['upload'] = 'Upload a photo or give its file key.';
            }
            if ($hasLink) {
                $errors['external_url'] = 'Only video tours take a link.';
            }
            if (blank($data['license'] ?? null)) {
                $errors['license'] = 'Every photo needs its licence.';
            }
            if (($data['license'] ?? null) === 'Permission' && blank($data['permission_note'] ?? null)) {
                $errors['permission_note'] = 'Note who gave permission, and when.';
            }
        }

        $campus = $data['college_campus_id'] ?? null;
        if ($campus && DB::table('college_campuses')->where('id', $campus)->value('college_id') !== $data['college_id']) {
            $errors['college_campus_id'] = 'That campus belongs to another college.';
        }

        return $errors;
    }

    public function prepare(array $data, ?object $row, Request $request): array
    {
        $upload = $data['upload'] ?? null;
        unset($data['upload']);
        $disk = config('filesystems.default');

        if ($upload instanceof UploadedFile) {
            $ext = strtolower($upload->extension() ?: 'jpg');
            $data['path'] = $upload->storeAs("media/{$data['college_id']}", Str::lower(Str::random(12)).".{$ext}", $disk);
            $data['mime_type'] = $upload->getMimeType();
            $data['size_bytes'] = $upload->getSize();
            [$data['width'], $data['height']] = getimagesize($upload->getRealPath()) ?: [$data['width'] ?? null, $data['height'] ?? null];
        }

        $data['disk'] = filled($data['path'] ?? null) ? ($row?->disk ?? $disk) : null;
        if (blank($data['path'] ?? null)) {
            $data['mime_type'] = null;
            $data['size_bytes'] = null;
        }

        return $data;
    }
}
