<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Small, safe query builder used by the custom ORM.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Core;

use InvalidArgumentException;

class QueryBuilder
{
    /** @var array<int, array{sql: string, bindings: array, boolean: string}> */
    private array $wheres = [];

    /** @var array<int, array{column: string, direction: string}> */
    private array $orders = [];

    private ?int $limit = null;
    private ?int $offset = null;

    public function __construct(
        private readonly string $modelClass,
        private readonly string $table
    ) {
        $this->assertIdentifier($table);
    }

    public function where(string $column, mixed $operator = null, mixed $value = null): self
    {
        if (func_num_args() === 2) {
            $value = $operator;
            $operator = '=';
        }

        $operator = strtoupper(trim((string) $operator));

        if ($value === null && in_array($operator, ['=', 'IS'], true)) {
            return $this->whereNull($column);
        }

        $allowed = ['=', '!=', '<>', '<', '>', '<=', '>=', 'LIKE', 'NOT LIKE'];

        if (!in_array($operator, $allowed, true)) {
            throw new InvalidArgumentException('Unsupported SQL operator: ' . $operator);
        }

        $this->wheres[] = [
            'sql' => $this->quoteIdentifier($column) . ' ' . $operator . ' ?',
            'bindings' => [$value],
            'boolean' => 'AND',
        ];

        return $this;
    }

    public function orWhere(string $column, mixed $operator = null, mixed $value = null): self
    {
        $count = count($this->wheres);
        $this->where($column, $operator, $value);

        if (count($this->wheres) > $count) {
            $this->wheres[array_key_last($this->wheres)]['boolean'] = 'OR';
        }

        return $this;
    }

    public function whereAny(array $columns, string $term): self
    {
        if ($columns === []) {
            return $this;
        }

        $parts = [];
        $bindings = [];
        $like = '%' . $term . '%';

        foreach ($columns as $column) {
            $parts[] = $this->quoteIdentifier($column) . ' LIKE ?';
            $bindings[] = $like;
        }

        $this->wheres[] = [
            'sql' => '(' . implode(' OR ', $parts) . ')',
            'bindings' => $bindings,
            'boolean' => 'AND',
        ];

        return $this;
    }

    public function whereIn(string $column, array $values): self
    {
        if ($values === []) {
            $this->wheres[] = [
                'sql' => '0 = 1',
                'bindings' => [],
                'boolean' => 'AND',
            ];

            return $this;
        }

        $placeholders = implode(', ', array_fill(0, count($values), '?'));

        $this->wheres[] = [
            'sql' => $this->quoteIdentifier($column) . ' IN (' . $placeholders . ')',
            'bindings' => array_values($values),
            'boolean' => 'AND',
        ];

        return $this;
    }

    public function whereNull(string $column): self
    {
        $this->wheres[] = [
            'sql' => $this->quoteIdentifier($column) . ' IS NULL',
            'bindings' => [],
            'boolean' => 'AND',
        ];

        return $this;
    }

    public function whereNotNull(string $column): self
    {
        $this->wheres[] = [
            'sql' => $this->quoteIdentifier($column) . ' IS NOT NULL',
            'bindings' => [],
            'boolean' => 'AND',
        ];

        return $this;
    }

    public function orderBy(string $column, string $direction = 'asc'): self
    {
        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';

        $this->orders[] = [
            'column' => $this->quoteIdentifier($column),
            'direction' => $direction,
        ];

        return $this;
    }

    public function limit(int $limit): self
    {
        $this->limit = max(0, $limit);

        return $this;
    }

    public function offset(int $offset): self
    {
        $this->offset = max(0, $offset);

        return $this;
    }

    /** @return array<int, Model> */
    public function get(): array
    {
        $sql = 'SELECT * FROM ' . $this->quoteIdentifier($this->table)
            . $this->compileWheres()
            . $this->compileOrders()
            . $this->compileLimit();

        $statement = Database::connection()->prepare($sql);
        $statement->execute($this->bindings());

        $models = [];

        foreach ($statement->fetchAll() as $row) {
            $models[] = $this->modelClass::hydrate($row);
        }

        return $models;
    }

    public function first(): ?Model
    {
        $query = clone $this;
        $query->limit = 1;
        $results = $query->get();

        return $results[0] ?? null;
    }

    public function count(): int
    {
        $sql = 'SELECT COUNT(*) AS aggregate FROM ' . $this->quoteIdentifier($this->table)
            . $this->compileWheres();

        $statement = Database::connection()->prepare($sql);
        $statement->execute($this->bindings());
        $row = $statement->fetch();

        return (int) ($row['aggregate'] ?? 0);
    }

    public function exists(): bool
    {
        return $this->count() > 0;
    }

    public function pluck(string $column): array
    {
        $sql = 'SELECT ' . $this->quoteIdentifier($column) . ' FROM ' . $this->quoteIdentifier($this->table)
            . $this->compileWheres()
            . $this->compileOrders()
            . $this->compileLimit();

        $statement = Database::connection()->prepare($sql);
        $statement->execute($this->bindings());

        return array_map(static fn (array $row): mixed => reset($row), $statement->fetchAll());
    }

    public function insert(array $data): int
    {
        if ($data === []) {
            throw new InvalidArgumentException('Cannot insert an empty row.');
        }

        $columns = array_keys($data);
        $quoted = array_map(fn (string $column): string => $this->quoteIdentifier($column), $columns);
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));

        $sql = 'INSERT INTO ' . $this->quoteIdentifier($this->table)
            . ' (' . implode(', ', $quoted) . ') VALUES (' . $placeholders . ')';

        $statement = Database::connection()->prepare($sql);
        $statement->execute(array_values($data));

        return (int) Database::connection()->lastInsertId();
    }

    public function update(array $data): int
    {
        if ($data === []) {
            return 0;
        }

        $assignments = [];

        foreach (array_keys($data) as $column) {
            $assignments[] = $this->quoteIdentifier($column) . ' = ?';
        }

        $sql = 'UPDATE ' . $this->quoteIdentifier($this->table)
            . ' SET ' . implode(', ', $assignments)
            . $this->compileWheres();

        $statement = Database::connection()->prepare($sql);
        $statement->execute(array_merge(array_values($data), $this->bindings()));

        return $statement->rowCount();
    }

    public function delete(): int
    {
        $sql = 'DELETE FROM ' . $this->quoteIdentifier($this->table) . $this->compileWheres();
        $statement = Database::connection()->prepare($sql);
        $statement->execute($this->bindings());

        return $statement->rowCount();
    }

    /** @return array{items: array<int, Model>, total: int, page: int, per_page: int, last_page: int} */
    public function paginate(int $perPage = 10, int $page = 1): array
    {
        $perPage = max(1, $perPage);
        $page = max(1, $page);
        $total = $this->count();
        $lastPage = max(1, (int) ceil($total / $perPage));

        if ($page > $lastPage) {
            $page = $lastPage;
        }

        $query = clone $this;
        $items = $query->limit($perPage)->offset(($page - 1) * $perPage)->get();

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => $lastPage,
        ];
    }

    private function compileWheres(): string
    {
        if ($this->wheres === []) {
            return '';
        }

        $sql = ' WHERE ';

        foreach ($this->wheres as $index => $where) {
            if ($index > 0) {
                $sql .= ' ' . $where['boolean'] . ' ';
            }

            $sql .= $where['sql'];
        }

        return $sql;
    }

    private function compileOrders(): string
    {
        if ($this->orders === []) {
            return '';
        }

        $parts = [];

        foreach ($this->orders as $order) {
            $parts[] = $order['column'] . ' ' . $order['direction'];
        }

        return ' ORDER BY ' . implode(', ', $parts);
    }

    private function compileLimit(): string
    {
        if ($this->limit === null) {
            return '';
        }

        $sql = ' LIMIT ' . $this->limit;

        if ($this->offset !== null) {
            $sql .= ' OFFSET ' . $this->offset;
        }

        return $sql;
    }

    /** @return array<int, mixed> */
    private function bindings(): array
    {
        $bindings = [];

        foreach ($this->wheres as $where) {
            foreach ($where['bindings'] as $binding) {
                $bindings[] = $binding;
            }
        }

        return $bindings;
    }

    private function quoteIdentifier(string $identifier): string
    {
        $this->assertIdentifier($identifier);

        $parts = explode('.', $identifier);

        return implode('.', array_map(
            static fn (string $part): string => '`' . $part . '`',
            $parts
        ));
    }

    private function assertIdentifier(string $identifier): void
    {
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)?$/', $identifier) !== 1) {
            throw new InvalidArgumentException('Invalid SQL identifier: ' . $identifier);
        }
    }
}
