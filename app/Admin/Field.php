<?php

namespace App\Admin;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * One editable column on an admin form. The type picks the input on the page
 * and the validation rules; the rest narrows them.
 */
final class Field
{
    public string $label;

    public bool $required = false;

    /** Part of the primary key: set on create, read-only after. */
    public bool $key = false;

    /** Shown on the form but never saved, e.g. created_at. */
    public bool $readonly = false;

    /** No two rows may share a value. */
    public bool $unique = false;

    public ?int $maxLength = null;

    public int|float|null $min = null;

    public int|float|null $max = null;

    public ?string $help = null;

    /** @var array<string|int, string>|null value => label */
    public ?array $options = null;

    /** @var array{table: string, value: string, label: string, sub: ?string}|null */
    public ?array $relation = null;

    /** @var list<mixed> */
    public array $rules = [];

    private function __construct(public string $name, public string $type)
    {
        $this->label = Str::of($name)->replace('_', ' ')->ucfirst()->toString();
    }

    public static function text(string $name, int $max = 255): self
    {
        return tap(new self($name, 'text'), fn ($f) => $f->maxLength = $max);
    }

    public static function textarea(string $name, ?int $max = null): self
    {
        return tap(new self($name, 'textarea'), fn ($f) => $f->maxLength = $max);
    }

    public static function url(string $name): self
    {
        return tap(new self($name, 'url'), fn ($f) => $f->maxLength = 255);
    }

    public static function email(string $name): self
    {
        return tap(new self($name, 'email'), fn ($f) => $f->maxLength = 255);
    }

    public static function integer(string $name, int $min = 0, ?int $max = null): self
    {
        return tap(new self($name, 'integer'), function ($f) use ($min, $max) {
            $f->min = $min;
            $f->max = $max;
        });
    }

    public static function decimal(string $name, float $min, float $max): self
    {
        return tap(new self($name, 'decimal'), function ($f) use ($min, $max) {
            $f->min = $min;
            $f->max = $max;
        });
    }

    public static function boolean(string $name): self
    {
        return new self($name, 'boolean');
    }

    public static function date(string $name): self
    {
        return new self($name, 'date');
    }

    public static function datetime(string $name): self
    {
        return new self($name, 'datetime');
    }

    /** @param  array<string|int, string>|list<string>  $options */
    public static function select(string $name, array $options): self
    {
        return tap(new self($name, 'select'), fn ($f) => $f->options = array_is_list($options) ? array_combine($options, $options) : $options);
    }

    /** A column that points at another table, picked from a typeahead. */
    public static function belongsTo(string $name, string $table, string $label = 'name', string $value = 'id', ?string $sub = null): self
    {
        $relation = compact('table', 'value', 'label', 'sub');

        return tap(new self($name, 'relation'), fn ($f) => $f->relation = $relation);
    }

    /** Hashed on save; left blank on edit to keep the current one. */
    public static function password(string $name = 'password'): self
    {
        return new self($name, 'password');
    }

    /** An upload that isn't a column. The resource's prepare() decides where it goes. */
    public static function image(string $name): self
    {
        return new self($name, 'image');
    }

    public function label(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    public function required(bool $required = true): self
    {
        $this->required = $required;

        return $this;
    }

    public function key(): self
    {
        $this->key = true;
        $this->required = true;

        return $this;
    }

    public function readonly(): self
    {
        $this->readonly = true;

        return $this;
    }

    public function unique(): self
    {
        $this->unique = true;

        return $this;
    }

    public function help(string $help): self
    {
        $this->help = $help;

        return $this;
    }

    /** @param  list<mixed>  $rules */
    public function rules(array $rules): self
    {
        $this->rules = $rules;

        return $this;
    }

    /** Saved to a column, as opposed to an upload or a read-only display. */
    public function stored(): bool
    {
        return ! $this->readonly && $this->type !== 'image';
    }

    /**
     * @return list<mixed>
     */
    public function validationRules(bool $creating): array
    {
        if ($this->type === 'password') {
            return [$creating && $this->required ? 'required' : 'nullable', 'string', 'min:8', 'max:255'];
        }
        if ($this->type === 'image') {
            return ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'];
        }

        $rules = [$this->required ? 'required' : 'nullable'];
        // booleans arrive as true/false and are never "missing"
        if ($this->type === 'boolean') {
            $rules = ['boolean'];
        }

        $rules = array_merge($rules, match ($this->type) {
            'text', 'textarea' => ['string'],
            'url' => ['url'],
            'email' => ['email'],
            'integer' => ['integer'],
            'decimal' => ['numeric'],
            'date' => ['date_format:Y-m-d'],
            'datetime' => ['date'],
            'select' => [Rule::in(array_map('strval', array_keys($this->options)))],
            'relation' => [Rule::exists($this->relation['table'], $this->relation['value'])],
            default => [],
        });

        if ($this->maxLength) {
            $rules[] = 'max:'.$this->maxLength;
        }
        if ($this->min !== null) {
            $rules[] = 'min:'.$this->min;
        }
        if ($this->max !== null) {
            $rules[] = 'max:'.$this->max;
        }

        return array_merge($rules, $this->rules);
    }

    /**
     * Typeahead choices for a relation. Small lookup tables and the 1,000-row
     * degree list both fit in one page load.
     *
     * @return list<array{key: string|int, name: string, sub?: string}>
     */
    public function choices(): array
    {
        $r = $this->relation;
        $columns = array_filter([$r['value'], $r['label'], $r['sub']]);

        return DB::table($r['table'])->orderBy($r['label'])->get($columns)
            ->map(fn ($row) => array_filter([
                'key' => $row->{$r['value']},
                'name' => (string) $row->{$r['label']},
                'sub' => $r['sub'] ? (string) $row->{$r['sub']} : null,
            ], fn ($v) => $v !== null))
            ->values()->all();
    }

    /** @return array<string, mixed> */
    public function toArray(bool $withChoices = true): array
    {
        return [
            'name' => $this->name,
            'type' => $this->type,
            'label' => $this->label,
            'required' => $this->required,
            'key' => $this->key,
            'readonly' => $this->readonly,
            'maxLength' => $this->maxLength,
            'min' => $this->min,
            'max' => $this->max,
            'help' => $this->help,
            'options' => $this->options ? collect($this->options)->map(fn ($label, $value) => ['key' => (string) $value, 'name' => $label])->values() : null,
            'choices' => $withChoices && $this->relation ? $this->choices() : null,
        ];
    }
}
