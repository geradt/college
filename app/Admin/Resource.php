<?php

namespace App\Admin;

use App\Support\Catalog;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * One table in the admin. Subclasses list the fields; this class turns them
 * into the index, form, validation and save. Rows are read and written with
 * the query builder, so composite keys and tables without a model work the
 * same as everything else.
 */
abstract class Resource
{
    /** URL segment, e.g. "colleges". */
    public static string $slug;

    public static string $table;

    /** Plural, for the nav and index heading. */
    public static string $label;

    public static string $singular;

    /** Nav heading this resource sits under. */
    public static string $group = 'Catalog';

    /** @var list<string> primary key columns */
    public static array $key = ['id'];

    /** Has created_at and updated_at. */
    public static bool $timestamps = false;

    /** Part of the browse catalog, so a change clears its cache. */
    public static bool $catalog = true;

    /** @return list<Field> */
    abstract public function fields(): array;

    /** Columns on the index, by field name. Defaults to the first five. */
    public function columns(): array
    {
        return collect($this->fields())->filter->stored()->take(5)->pluck('name')->all();
    }

    /** @return list<string> columns the index search box looks in */
    public function searchable(): array
    {
        return [];
    }

    /** @return array{0: string, 1: string} */
    public function orderBy(): array
    {
        return [static::$key[0], 'asc'];
    }

    /** What to call one row in headings and messages. */
    public function title(object $row): string
    {
        foreach (['name', 'title', 'label'] as $column) {
            if (isset($row->{$column})) {
                return (string) $row->{$column};
            }
        }

        return implode(' / ', array_map(fn ($k) => $row->{$k}, static::$key));
    }

    /**
     * Rows in other resources that point at this one, linked from the edit
     * page as filtered lists.
     *
     * @return list<array{0: class-string<resource>, 1: string}> [resource, foreign key column]
     */
    public function children(): array
    {
        return [];
    }

    public function creatable(): bool
    {
        return true;
    }

    /** Pure link tables have nothing to edit but their keys. */
    public function editable(): bool
    {
        return collect($this->fields())->contains(fn (Field $f) => $f->stored() && ! $f->key);
    }

    /**
     * Last chance to change what's saved, after validation.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function prepare(array $data, ?object $row, Request $request): array
    {
        return $data;
    }

    /** Rules that need more than one field, checked after the per-field ones. Return field => message. */
    public function check(array $data, ?object $row): array
    {
        return [];
    }

    public function saved(): void
    {
        if (static::$catalog) {
            Catalog::forget();
        }
    }

    /** Throw a ValidationException to stop a delete. */
    public function deleting(object $row, Request $request): void {}

    // ——— plumbing ———

    public function field(string $name): ?Field
    {
        return collect($this->fields())->firstWhere('name', $name);
    }

    public function query(): Builder
    {
        return DB::table(static::$table);
    }

    /** Route key: the key values joined with "~", which no id uses. */
    public function keyOf(object $row): string
    {
        return implode('~', array_map(fn ($k) => $row->{$k}, static::$key));
    }

    public function find(string $key): ?object
    {
        $values = explode('~', $key);
        if (count($values) !== count(static::$key)) {
            return null;
        }

        return $this->where($this->query(), array_combine(static::$key, $values))->first();
    }

    /** @param  array<string, mixed>  $key */
    public function where(Builder $query, array $key): Builder
    {
        foreach ($key as $column => $value) {
            $query->where($column, $value);
        }

        return $query;
    }

    /** @return array<string, list<mixed>> */
    public function rules(?object $row): array
    {
        $rules = [];
        foreach ($this->fields() as $f) {
            if ($f->readonly || ($row && $f->key)) {
                continue;
            }
            $r = $f->validationRules($row === null);
            if ($f->unique || ($f->key && count(static::$key) === 1)) {
                $unique = Rule::unique(static::$table, $f->name);
                if ($row && count(static::$key) === 1) {
                    $unique->ignore($row->{static::$key[0]}, static::$key[0]);
                }
                $r[] = $unique;
            }
            $rules[$f->name] = $r;
        }

        return $rules;
    }

    /** @return array<string, mixed> */
    public function meta(): array
    {
        return [
            'slug' => static::$slug,
            'label' => static::$label,
            'singular' => static::$singular,
            'creatable' => $this->creatable(),
            'editable' => $this->editable(),
        ];
    }

    /**
     * Labels for relation columns on one page of the index, so a list of
     * campuses shows "Miami-Dade" and not county 13.
     *
     * @param  iterable<object>  $rows
     * @return array<string, array<string|int, string>> column => [id => label]
     */
    public function relationLabels(iterable $rows): array
    {
        $rows = collect($rows);
        $labels = [];
        foreach ($this->columns() as $column) {
            $f = $this->field($column);
            if (! $f?->relation) {
                continue;
            }
            $ids = $rows->pluck($column)->filter(fn ($v) => $v !== null)->unique()->values();
            $r = $f->relation;
            $labels[$column] = $ids->isEmpty() ? [] : DB::table($r['table'])
                ->whereIn($r['value'], $ids)->pluck($r['label'], $r['value'])->all();
        }

        return $labels;
    }
}
