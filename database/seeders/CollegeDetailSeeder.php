<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\ReadsSourceData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Strength scores, photos and application deadlines. These rows have no
 * natural key and nothing points at them, so each table is replaced.
 * college_events and degree_stories have no source file yet.
 */
class CollegeDetailSeeder extends Seeder
{
    use ReadsSourceData;

    public function run(): void
    {
        $colleges = $this->collegeIdsByName();
        $metrics = DB::table('strength_metrics')->pluck('id')->all();

        DB::table('college_strengths')->delete();
        $rows = [];
        foreach ($this->source('college-strengths.json', 'college_strengths') as $s) {
            $collegeId = $this->collegeId($colleges, $s['college'], 'college-strengths.json');
            foreach ($metrics as $metric) {
                // a score we couldn't find has no row; the page shows Unknown
                if (($s[$metric] ?? null) !== null) {
                    $rows[] = ['college_id' => $collegeId, 'metric_id' => $metric, 'score' => $s[$metric]];
                }
            }
        }
        $this->insertChunked('college_strengths', $rows);

        // Photo files live on the media disk (local public storage, or S3 when
        // hosted) at the key in `file`. Nothing is uploaded or copied here.
        DB::table('college_media')->delete();
        $campuses = DB::table('college_campuses')->get(['id', 'college_id', 'name'])
            ->mapWithKeys(fn ($c) => ["{$c->college_id}|{$c->name}" => $c->id]);
        $now = now();
        $rows = [];
        foreach ($this->source('college-media.json', 'colleges') as $entry) {
            $collegeId = $this->collegeId($colleges, $entry['college'], 'college-media.json');
            $positions = [];
            foreach ($entry['media'] as $m) {
                $campusId = null;
                if ($m['campus'] !== null) {
                    $key = $collegeId.'|'.CollegeSeeder::campusName($entry['college'], $m['campus']);
                    $campusId = $campuses[$key] ?? throw new RuntimeException("college-media.json: no campus '{$m['campus']}'");
                }
                $position = $positions[$m['kind']] ?? 0;
                $positions[$m['kind']] = $position + 1;
                $rows[] = [
                    'college_id' => $collegeId,
                    'college_campus_id' => $campusId,
                    'kind' => $m['kind'],
                    'disk' => $m['file'] ? config('filesystems.media_disk') : null,
                    'path' => $m['file'],
                    'external_url' => $m['external_url'],
                    'mime_type' => $m['file'] ? 'image/jpeg' : null,
                    'size_bytes' => null,
                    'width' => $m['width'],
                    'height' => $m['height'],
                    'alt_text' => $m['alt_text'],
                    'caption' => $m['caption'],
                    'credit' => $m['credit'],
                    'license' => $m['license'],
                    'license_url' => $m['license_url'],
                    'source_url' => $m['source_url'],
                    'permission_note' => $m['permission_note'],
                    'position' => $position,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        $this->insertChunked('college_media', $rows, 50);

        DB::table('college_deadlines')->delete();
        $rows = [];
        foreach ($this->source('college-deadlines.json', 'colleges') as $entry) {
            $collegeId = $this->collegeId($colleges, $entry['college'], 'college-deadlines.json');
            foreach ($entry['deadlines'] as $d) {
                $rows[] = ['college_id' => $collegeId] + array_intersect_key($d,
                    array_flip(['entry_term', 'entry_year', 'kind', 'label', 'due_on', 'source_url']));
            }
        }
        $this->insertChunked('college_deadlines', $rows);
    }
}
