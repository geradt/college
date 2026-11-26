<?php

namespace App\Http\Controllers\Admin;

use App\Admin\Field;
use App\Admin\Registry;
use App\Admin\Resource;
use App\Http\Controllers\Controller;
use App\Models\CollegeMedia;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * List, create, edit and delete rows for any table in App\Admin\Registry.
 * The resource class says which fields there are; this does the rest.
 */
class ResourceController extends Controller
{
    private const PER_PAGE = 25;

    public function index(Request $request, string $slug): Response
    {
        $resource = $this->resource($slug);
        $columns = collect($resource->columns())->map(fn ($name) => $resource->field($name))->filter();
        $query = $resource->query();

        // ?college_id=uf narrows to one parent, from an edit page's links
        $filters = [];
        foreach ($resource->fields() as $f) {
            if (($f->relation || $f->key) && $request->filled($f->name)) {
                $value = $request->query($f->name);
                $query->where($f->name, $value);
                $label = $f->relation
                    ? DB::table($f->relation['table'])->where($f->relation['value'], $value)->value($f->relation['label'])
                    : null;
                $filters[] = ['name' => $f->name, 'label' => $f->label, 'value' => (string) $value, 'shown' => (string) ($label ?? $value)];
            }
        }

        $q = trim((string) $request->query('q'));
        if ($q !== '' && $resource->searchable()) {
            $query->where(function ($w) use ($resource, $q) {
                foreach ($resource->searchable() as $column) {
                    $w->orWhere($column, 'like', '%'.addcslashes($q, '%_\\').'%');
                }
            });
        }

        [$sort, $dir] = $resource->orderBy();
        if ($columns->pluck('name')->contains($request->query('sort'))) {
            $sort = $request->query('sort');
            $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';
        }
        $query->orderBy($sort, $dir);
        foreach ($resource::$key as $k) {
            if ($k !== $sort) {
                $query->orderBy($k);
            }
        }

        $page = $query->paginate(self::PER_PAGE)->withQueryString();
        $labels = $resource->relationLabels($page->items());

        return Inertia::render('Admin/Index', [
            'nav' => Registry::nav(),
            'resource' => $resource->meta(),
            'columns' => $columns->map(fn (Field $f) => ['name' => $f->name, 'label' => $f->label, 'type' => $f->type])->values(),
            'rows' => collect($page->items())->map(fn ($row) => [
                'key' => $resource->keyOf($row),
                'cells' => $columns->mapWithKeys(fn (Field $f) => [$f->name => $this->display($f, $row->{$f->name} ?? null, $labels)]),
            ]),
            'page' => [
                'current' => $page->currentPage(),
                'last' => $page->lastPage(),
                'total' => $page->total(),
                'from' => $page->firstItem(),
                'to' => $page->lastItem(),
                'prev' => $page->previousPageUrl(),
                'next' => $page->nextPageUrl(),
            ],
            'filters' => $filters,
            'q' => $q,
            'sort' => ['column' => $sort, 'dir' => $dir],
            'searchable' => (bool) $resource->searchable(),
        ]);
    }

    public function create(Request $request, string $slug): Response
    {
        $resource = $this->resource($slug);
        abort_unless($resource->creatable(), 404);

        // a "new campus" link from a college page arrives with ?college_id=uf
        $values = [];
        foreach ($resource->fields() as $f) {
            $values[$f->name] = $request->filled($f->name)
                ? $request->query($f->name)
                : ($f->type === 'boolean' ? false : ($f->name === 'position' ? 0 : null));
        }

        return $this->form($resource, null, $values);
    }

    public function store(Request $request, string $slug): RedirectResponse
    {
        $resource = $this->resource($slug);
        abort_unless($resource->creatable(), 404);

        $data = $this->validated($request, $resource, null);
        $key = array_intersect_key($data, array_flip($resource::$key));
        if (count($key) === count($resource::$key) && $resource->where($resource->query(), $key)->exists()) {
            throw ValidationException::withMessages([$resource::$key[0] => 'That '.$resource::$singular.' already exists.']);
        }

        $data = $resource->prepare($data, null, $request);
        if ($resource::$timestamps) {
            $data['created_at'] = $data['updated_at'] = now();
        }

        $this->write(function () use ($resource, $data, &$key) {
            if (count($resource::$key) === 1 && ! isset($data[$resource::$key[0]])) {
                $key = [$resource::$key[0] => $resource->query()->insertGetId($data)];
            } else {
                $resource->query()->insert($data);
            }
        });
        $resource->saved();

        $row = $resource->where($resource->query(), $key)->first();
        $status = ucfirst($resource::$singular).' added.';

        return $resource->editable()
            ? redirect()->route('admin.edit', [$slug, $resource->keyOf($row)])->with('status', $status)
            : redirect()->route('admin.index', $slug)->with('status', $status);
    }

    public function edit(string $slug, string $key): Response
    {
        $resource = $this->resource($slug);
        $row = $resource->find($key) ?? abort(404);

        $values = [];
        foreach ($resource->fields() as $f) {
            $values[$f->name] = $this->formValue($f, $row->{$f->name} ?? null);
        }

        return $this->form($resource, $row, $values);
    }

    public function update(Request $request, string $slug, string $key): RedirectResponse
    {
        $resource = $this->resource($slug);
        $row = $resource->find($key) ?? abort(404);
        abort_unless($resource->editable(), 404);

        $data = $resource->prepare($this->validated($request, $resource, $row), $row, $request);
        if ($resource::$timestamps) {
            $data['updated_at'] = now();
        }

        $this->write(fn () => $resource->where($resource->query(), $this->keyValues($resource, $row))->update($data));
        $resource->saved();

        return back()->with('status', 'Saved.');
    }

    public function destroy(Request $request, string $slug, string $key): RedirectResponse
    {
        $resource = $this->resource($slug);
        $row = $resource->find($key) ?? abort(404);
        $resource->deleting($row, $request);

        try {
            $resource->where($resource->query(), $this->keyValues($resource, $row))->delete();
        } catch (QueryException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            throw ValidationException::withMessages(['delete' => 'Other rows still point at this '.$resource::$singular.'. Change or delete those first.']);
        }
        $resource->saved();

        return redirect()->route('admin.index', $slug)->with('status', ucfirst($resource::$singular).' deleted.');
    }

    // ——— helpers ———

    private function resource(string $slug): Resource
    {
        return Registry::find($slug) ?? abort(404);
    }

    /** @return array<string, mixed> */
    private function keyValues(Resource $resource, object $row): array
    {
        return collect($resource::$key)->mapWithKeys(fn ($k) => [$k => $row->{$k}])->all();
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, Resource $resource, ?object $row): array
    {
        $data = $request->validate($resource->rules($row));

        // a form doesn't send a field it can't change, so fill from the row
        $merged = $row ? array_merge((array) $row, $data) : $data;
        if ($errors = $resource->check($merged, $row)) {
            throw ValidationException::withMessages($errors);
        }

        foreach ($resource->fields() as $f) {
            if (! array_key_exists($f->name, $data)) {
                continue;
            }
            if ($f->type === 'datetime' && $data[$f->name] !== null) {
                $data[$f->name] = CarbonImmutable::parse($data[$f->name])->format('Y-m-d H:i:s');
            }
            if ($f->type === 'boolean') {
                $data[$f->name] = (bool) $data[$f->name];
            }
        }

        return array_intersect_key($data, array_flip(
            collect($resource->fields())->filter(fn (Field $f) => $f->stored() || $f->type === 'image')->pluck('name')->all()
        ));
    }

    /** Turns a database error from a unique or foreign key into a form error. */
    private function write(callable $fn): void
    {
        try {
            $fn();
        } catch (QueryException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            throw ValidationException::withMessages(['form' => 'The database refused this: it clashes with a row that already exists or points at one that doesn\'t.']);
        }
    }

    /** @param  array<string, mixed>  $values */
    private function form(Resource $resource, ?object $row, array $values): Response
    {
        return Inertia::render('Admin/Form', [
            'nav' => Registry::nav(),
            'resource' => $resource->meta(),
            'fields' => collect($resource->fields())->map(fn (Field $f) => $f->toArray()),
            'values' => (object) $values,
            'record' => $row ? [
                'key' => $resource->keyOf($row),
                'title' => $resource->title($row),
                'photo' => $resource::$slug === 'media' && $row->path ? CollegeMedia::find($row->id)?->url() : null,
                'children' => collect($resource->children())->map(function ($child) use ($row, $resource) {
                    [$class, $fk] = $child;
                    $c = new $class;
                    $parent = $row->{$resource::$key[0]};

                    return [
                        'label' => $c::$label,
                        'via' => $c->field($fk)?->label,
                        'slug' => $c::$slug,
                        'fk' => $fk,
                        'value' => $parent,
                        'count' => $c->query()->where($fk, $parent)->count(),
                        'creatable' => $c->creatable(),
                    ];
                })->values(),
            ] : null,
        ]);
    }

    private function formValue(Field $f, mixed $value): mixed
    {
        return match ($f->type) {
            'password', 'image' => null,
            'boolean' => (bool) $value,
            'select' => $value === null ? null : (string) $value,
            'datetime' => $value === null ? null : CarbonImmutable::parse($value)->format('Y-m-d\TH:i'),
            default => $value,
        };
    }

    /** @param  array<string, array<string|int, string>>  $labels */
    private function display(Field $f, mixed $value, array $labels): mixed
    {
        if ($value === null) {
            return null;
        }

        return match ($f->type) {
            'boolean' => $value ? 'Yes' : 'No',
            'select' => $f->options[(string) $value] ?? (string) $value,
            'relation' => $labels[$f->name][$value] ?? (string) $value,
            'datetime' => CarbonImmutable::parse($value)->format('M j, Y g:i a'),
            'date' => CarbonImmutable::parse($value)->format('M j, Y'),
            'textarea' => mb_strimwidth((string) $value, 0, 90, '…'),
            default => $value,
        };
    }
}
