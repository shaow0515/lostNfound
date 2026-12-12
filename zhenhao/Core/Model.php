<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Base ORM model: attributes, persistence and object relationships.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Core;

use InvalidArgumentException;
use RuntimeException;

abstract class Model
{
    protected static string $table = '';
    protected static string $primaryKey = 'id';

    /** @var array<int, string> */
    protected static array $fillable = [];

    /** @var array<int, string> */
    protected static array $hidden = [];

    /** @var array<string, string> */
    protected static array $casts = [];

    protected static bool $timestamps = true;

    /** @var array<string, mixed> */
    protected array $attributes = [];

    protected bool $exists = false;

    public function __construct(array $attributes = [], bool $exists = false)
    {
        $this->attributes = $attributes;
        $this->exists = $exists;
    }

    public static function hydrate(array $attributes): static
    {
        return new static($attributes, true);
    }

    public static function table(): string
    {
        if (static::$table === '') {
            throw new RuntimeException('No table defined for model ' . static::class);
        }

        return static::$table;
    }

    public static function query(): QueryBuilder
    {
        return new QueryBuilder(static::class, static::table());
    }

    public static function find(mixed $id): ?static
    {
        if ($id === null || $id === '') {
            return null;
        }

        $model = static::query()->where(static::$primaryKey, $id)->first();

        return $model instanceof static ? $model : null;
    }

    /** @return array<int, static> */
    public static function all(): array
    {
        /** @var array<int, static> $models */
        $models = static::query()->get();

        return $models;
    }

    public static function create(array $data): static
    {
        $model = new static();
        $model->fill($data);
        $model->save();

        return $model;
    }

    public function fill(array $data): static
    {
        foreach ($data as $key => $value) {
            if (in_array($key, static::$fillable, true)) {
                $this->attributes[$key] = $value;
            }
        }

        return $this;
    }

    public function save(): bool
    {
        if (!$this->exists) {
            if (static::$timestamps) {
                $now = date('Y-m-d H:i:s');
                $this->attributes['created_at'] ??= $now;
                $this->attributes['updated_at'] ??= $now;
            }

            $id = static::query()->insert($this->attributes);
            $this->attributes[static::$primaryKey] = $id;
            $this->exists = true;

            return true;
        }

        $id = $this->attributes[static::$primaryKey] ?? null;

        if ($id === null) {
            throw new RuntimeException('Cannot update a model without a primary key.');
        }

        if (static::$timestamps) {
            $this->attributes['updated_at'] = date('Y-m-d H:i:s');
        }

        $data = $this->attributes;
        unset($data[static::$primaryKey]);

        static::query()->where(static::$primaryKey, $id)->update($data);

        return true;
    }

    public function update(array $data): bool
    {
        $this->fill($data);

        return $this->save();
    }

    public function delete(): bool
    {
        if (!$this->exists || $this->getKey() === null) {
            return false;
        }

        static::query()->where(static::$primaryKey, $this->getKey())->delete();
        $this->exists = false;

        return true;
    }

    public function refresh(): static
    {
        $fresh = static::find($this->getKey());

        if ($fresh instanceof static) {
            $this->attributes = $fresh->attributes;
            $this->exists = true;
        }

        return $this;
    }

    public function getKey(): mixed
    {
        return $this->attributes[static::$primaryKey] ?? null;
    }

    public function exists(): bool
    {
        return $this->exists;
    }

    public function getAttribute(string $key): mixed
    {
        $value = $this->attributes[$key] ?? null;

        if ($value === null || !isset(static::$casts[$key])) {
            return $value;
        }

        return match (static::$casts[$key]) {
            'int', 'integer' => (int) $value,
            'float', 'double' => (float) $value,
            'bool', 'boolean' => (bool) (int) $value,
            'string' => (string) $value,
            default => $value,
        };
    }

    public function setAttribute(string $key, mixed $value): void
    {
        $this->attributes[$key] = $value;
    }

    /** @return array<string, mixed> */
    public function getAttributes(): array
    {
        return $this->attributes;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $data = $this->attributes;

        foreach (static::$hidden as $key) {
            unset($data[$key]);
        }

        return $data;
    }

    public function toJson(): string
    {
        return (string) json_encode($this->toArray(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function __get(string $key): mixed
    {
        return $this->getAttribute($key);
    }

    public function __set(string $key, mixed $value): void
    {
        $this->setAttribute($key, $value);
    }

    public function __isset(string $key): bool
    {
        return isset($this->attributes[$key]);
    }

    /**
     * Relationship: this model holds the foreign key.
     *
     * @param class-string<Model> $related
     */
    public function belongsTo(string $related, string $foreignKey, string $ownerKey = 'id'): ?Model
    {
        $value = $this->getAttribute($foreignKey);

        if ($value === null) {
            return null;
        }

        return $related::query()->where($ownerKey, $value)->first();
    }

    /**
     * Relationship: the related model holds the foreign key.
     *
     * @param class-string<Model> $related
     * @return array<int, Model>
     */
    public function hasMany(string $related, string $foreignKey, string $localKey = 'id'): array
    {
        $value = $this->getAttribute($localKey);

        if ($value === null) {
            return [];
        }

        return $related::query()->where($foreignKey, $value)->get();
    }

    /**
     * @param class-string<Model> $related
     */
    public function hasOne(string $related, string $foreignKey, string $localKey = 'id'): ?Model
    {
        return $this->hasMany($related, $foreignKey, $localKey)[0] ?? null;
    }

    public static function __callStatic(string $method, array $arguments): mixed
    {
        return static::query()->{$method}(...$arguments);
    }
}
