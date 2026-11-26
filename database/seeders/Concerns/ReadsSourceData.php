<?php

namespace Database\Seeders\Concerns;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Seeders only read and reshape the JSON files in docs/source-data. Nothing
 * is looked up or invented at seed time, so a bad reference stops the seed
 * instead of loading a guess.
 */
trait ReadsSourceData
{
    /** @return list<array<string, mixed>> the record list under $key in docs/source-data/$file */
    protected function source(string $file, string $key): array
    {
        $path = base_path("docs/source-data/{$file}");
        $data = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

        if (! isset($data[$key]) || ! is_array($data[$key])) {
            throw new RuntimeException("{$file} has no '{$key}' list");
        }

        return $data[$key];
    }

    /** Several detail files name a college rather than giving its id. */
    protected function collegeIdsByName(): array
    {
        return DB::table('colleges')->pluck('id', 'name')->all();
    }

    protected function collegeId(array $ids, string $name, string $file): string
    {
        return $ids[$name] ?? throw new RuntimeException("{$file}: no college named '{$name}'");
    }

    /** Insert in batches, so one statement never grows past MySQL's 65,535 placeholders or its packet size. */
    protected function insertChunked(string $table, array $rows, int $size = 200): void
    {
        foreach (array_chunk($rows, $size) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }

    /** Upsert on $key, then delete rows whose key is no longer in the source. */
    protected function sync(string $table, array $rows, string $key = 'id'): void
    {
        $now = now();
        $hasTimestamps = DB::getSchemaBuilder()->hasColumn($table, 'created_at');
        if ($hasTimestamps) {
            $rows = array_map(fn ($r) => $r + ['created_at' => $now, 'updated_at' => $now], $rows);
        }
        $update = array_values(array_diff(array_keys($rows[0]), [$key, 'created_at']));

        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table($table)->upsert($chunk, [$key], $update);
        }
        DB::table($table)->whereNotIn($key, array_column($rows, $key))->delete();
    }
}
