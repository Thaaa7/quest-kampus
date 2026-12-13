<?php

namespace App\Models;

use DateTimeImmutable;
use DateTimeInterface;

/**
 * Model dasar di atas PDO. Satu objek = satu baris tabel.
 * - Kolom dibaca sebagai properti: $report->status
 * - Relasi ditulis sebagai method dan bisa dibaca sebagai properti: $report->room
 *   (hasilnya disimpan agar tidak query berulang).
 * - Kolom *_at otomatis menjadi DateTimeImmutable.
 */
abstract class Model
{
    protected const TABLE = '';

    /** Tipe kolom selain string: 'int', 'bool', 'float'. */
    protected const CASTS = [];

    /** Kolom yang boleh diisi lewat create() / fill(). */
    protected const FILLABLE = [];

    /** @var array<string, array<int, static>> objek yang sudah dimuat per kelas, per id */
    private static array $identity = [];

    protected array $attributes = [];

    private array $relations = [];

    public static function table(): string
    {
        return static::TABLE;
    }

    // ------------------------------------------------------------------ query

    /** SELECT lengkap lalu ubah tiap baris menjadi objek model. */
    public static function select(string $sql, array $params = []): array
    {
        $stmt = db()->prepare($sql);
        $stmt->execute($params);

        return array_map(fn (array $row) => static::hydrate($row), $stmt->fetchAll());
    }

    /** Daftar baris dengan klausa setelah FROM, mis. where('status = ? ORDER BY id', [..]). */
    public static function where(string $clause = '1 = 1', array $params = []): array
    {
        return static::select(static::baseSelect().' WHERE '.$clause, $params);
    }

    public static function first(string $clause = '1 = 1', array $params = []): ?static
    {
        return static::where($clause.' LIMIT 1', $params)[0] ?? null;
    }

    public static function all(string $orderBy = 'id'): array
    {
        return static::select(static::baseSelect().' ORDER BY '.$orderBy);
    }

    public static function find(int|string|null $id): ?static
    {
        if ($id === null || $id === '') {
            return null;
        }
        $id = (int) $id;

        return self::$identity[static::class][$id] ?? static::first(static::TABLE.'.id = ?', [$id]);
    }

    public static function count(string $clause = '1 = 1', array $params = []): int
    {
        return (int) static::scalar('SELECT COUNT(*) FROM '.static::TABLE.' WHERE '.$clause, $params);
    }

    public static function exists(string $clause, array $params = []): bool
    {
        return (bool) static::scalar('SELECT EXISTS(SELECT 1 FROM '.static::TABLE.' WHERE '.$clause.')', $params);
    }

    public static function scalar(string $sql, array $params = []): mixed
    {
        $stmt = db()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchColumn();
    }

    public static function execute(string $sql, array $params = []): int
    {
        $stmt = db()->prepare($sql);
        $stmt->execute($params);

        return $stmt->rowCount();
    }

    protected static function baseSelect(): string
    {
        return 'SELECT * FROM '.static::TABLE;
    }

    public static function hydrate(array $row): static
    {
        $id = isset($row['id']) ? (int) $row['id'] : null;
        $model = ($id !== null ? self::$identity[static::class][$id] ?? null : null) ?? new static;
        foreach ($row as $key => $value) {
            $model->attributes[$key] = $model->castValue($key, $value);
        }
        if ($id !== null) {
            self::$identity[static::class][$id] = $model;
        }

        return $model;
    }

    // ----------------------------------------------------------------- tulis

    public static function create(array $data): static
    {
        $model = new static;
        $model->fill($data);
        $model->save();

        return $model;
    }

    public function fill(array $data): static
    {
        return $this->forceFill(array_intersect_key($data, array_flip(static::FILLABLE)));
    }

    public function forceFill(array $data): static
    {
        foreach ($data as $key => $value) {
            $this->attributes[$key] = $this->castValue($key, $value);
        }

        return $this;
    }

    public function update(array $data): void
    {
        $this->fill($data)->save();
    }

    public function save(): void
    {
        $now = now();
        $this->attributes['updated_at'] = $now;
        $columns = $this->attributes;
        unset($columns['id']);
        foreach (array_keys($columns) as $key) {
            if (! $this->isColumn($key)) {
                unset($columns[$key]);
            }
        }
        $values = array_map(fn ($v) => $this->toDatabase($v), $columns);

        if (isset($this->attributes['id'])) {
            $set = implode(', ', array_map(fn ($c) => quote_ident($c).' = ?', array_keys($values)));
            static::execute('UPDATE '.static::TABLE." SET {$set} WHERE id = ?", [...array_values($values), $this->attributes['id']]);

            return;
        }

        if (! isset($columns['created_at'])) {
            $this->attributes['created_at'] = $now;
            $values['created_at'] = $this->toDatabase($now);
        }
        $cols = implode(', ', array_map(fn ($c) => quote_ident($c), array_keys($values)));
        $marks = implode(', ', array_fill(0, count($values), '?'));
        $sql = 'INSERT INTO '.static::TABLE." ({$cols}) VALUES ({$marks})";
        if (is_pgsql()) {
            $this->attributes['id'] = (int) static::scalar($sql.' RETURNING id', array_values($values));
        } else {
            static::execute($sql, array_values($values));
            $this->attributes['id'] = (int) db()->lastInsertId();
        }
        self::$identity[static::class][$this->attributes['id']] = $this;
    }

    public function delete(): void
    {
        static::execute('DELETE FROM '.static::TABLE.' WHERE id = ?', [$this->id]);
        unset(self::$identity[static::class][$this->id]);
    }

    /** Muat ulang baris dari database (dan buang relasi yang tersimpan). */
    public function refresh(): static
    {
        $this->relations = [];
        $stmt = db()->prepare(static::baseSelect().' WHERE '.static::TABLE.'.id = ?');
        $stmt->execute([$this->id]);
        if ($row = $stmt->fetch()) {
            static::hydrate($row);
        }

        return $this;
    }

    /** Kunci yang dipakai di URL rute. */
    public function routeKey(): string
    {
        return (string) $this->id;
    }

    // ------------------------------------------------------------ atribut

    /** Kolom tabel asli (bukan hasil hitungan seperti confirmations_count). */
    protected function isColumn(string $key): bool
    {
        return ! str_ends_with($key, '_count') && ! str_starts_with($key, '_');
    }

    private function castValue(string $key, mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }
        if (str_ends_with($key, '_at')) {
            return $value instanceof DateTimeInterface ? DateTimeImmutable::createFromInterface($value) : new DateTimeImmutable((string) $value);
        }

        return match (static::CASTS[$key] ?? ($key === 'id' || str_ends_with($key, '_id') || str_ends_with($key, '_count') ? 'int' : null)) {
            'int' => (int) $value,
            'bool' => (bool) $value,
            'float' => (float) $value,
            default => $value,
        };
    }

    private function toDatabase(mixed $value): mixed
    {
        return match (true) {
            $value instanceof DateTimeInterface => $value->format('Y-m-d H:i:s'),
            is_bool($value) => (int) $value,
            default => $value,
        };
    }

    public function getAttribute(string $key): mixed
    {
        return $this->attributes[$key] ?? null;
    }

    public function __get(string $key): mixed
    {
        if (array_key_exists($key, $this->attributes)) {
            return $this->attributes[$key];
        }
        if (method_exists($this, $key)) {
            if (! array_key_exists($key, $this->relations)) {
                $this->relations[$key] = $this->$key();
            }

            return $this->relations[$key];
        }

        return null;
    }

    public function __set(string $key, mixed $value): void
    {
        $this->forceFill([$key => $value]);
    }

    public function __isset(string $key): bool
    {
        return $this->__get($key) !== null;
    }

    /** Simpan hasil relasi yang sudah dimuat dari luar (mis. daftar laporan aktif). */
    public function setRelation(string $key, mixed $value): void
    {
        $this->relations[$key] = $value;
    }

    public function forgetRelation(string $key): void
    {
        unset($this->relations[$key]);
    }
}
