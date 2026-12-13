<?php

namespace App\Support;

/**
 * Validasi input form. Aturan ditulis seperti Laravel:
 *   'code' => ['required', 'string', 'max:10', ['unique', 'buildings', 'code', $ignoreId]]
 *   'category' => ['required', ['in', $daftar]]
 * Bila gagal: pesan error dan input lama disimpan di sesi lalu kembali ke halaman sebelumnya.
 */
class Validator
{
    private const MESSAGES = [
        'required' => ':Attribute wajib diisi.',
        'string' => ':Attribute harus berupa teks.',
        'max.string' => ':Attribute maksimal :max karakter.',
        'max.file' => ':Attribute maksimal :max kilobyte.',
        'max.numeric' => ':Attribute maksimal :max.',
        'min.string' => ':Attribute minimal :min karakter.',
        'min.numeric' => ':Attribute minimal :min.',
        'min.array' => 'Pilih minimal :min :attribute.',
        'integer' => ':Attribute harus berupa angka.',
        'numeric' => ':Attribute harus berupa angka.',
        'image' => ':Attribute harus berupa foto.',
        'mimes' => ':Attribute harus berformat: :values.',
        'unique' => ':Attribute sudah dipakai.',
        'exists' => ':Attribute tidak ditemukan.',
        'in' => ':Attribute tidak valid.',
        'array' => ':Attribute tidak valid.',
        'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    ];

    private const IMAGE_MIMES = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];

    /** @return array data tervalidasi (hanya field yang punya aturan) */
    public static function validate(array $rules, array $messages = [], array $attributes = [], string $bag = 'default'): array
    {
        $request = new Request;
        $errors = [];
        $data = [];

        foreach ($rules as $field => $fieldRules) {
            $isFile = in_array('image', $fieldRules, true);
            $value = $isFile ? $request->file($field) : $request->input($field);
            $present = $isFile ? $value !== null : ! self::blank($value);

            if (! $present) {
                if (in_array('required', $fieldRules, true)) {
                    $errors[$field][] = self::message($field, 'required', $messages, $attributes);
                }
                if (! $isFile) {
                    $data[$field] = null;
                }
                continue;
            }

            $numeric = in_array('integer', $fieldRules, true) || in_array('numeric', $fieldRules, true);
            foreach ($fieldRules as $rule) {
                [$name, $args] = is_array($rule) ? [$rule[0], array_slice($rule, 1)] : array_pad(explode(':', $rule, 2), 2, null);
                if (! is_array($args)) {
                    $args = $args === null ? [] : explode(',', $args);
                } elseif (count($args) === 1 && is_array($args[0])) {
                    $args = $args[0]; // ['in', $daftar]
                }
                $failed = self::fails($name, $args, $value, $field, $numeric, $isFile);
                if ($failed !== null) {
                    $errors[$field][] = self::message($field, $failed, $messages, $attributes, $args, $value);
                    break;
                }
            }
            $data[$field] = $value;
        }

        if ($errors) {
            $old = $request->all();
            unset($old['_token'], $old['password'], $old['password_confirmation']);
            $_SESSION['_flash_new']['_errors'][$bag] = $errors;
            $_SESSION['_flash_new']['_old_input'] = $old;
            back();
        }

        return $data;
    }

    private static function blank(mixed $value): bool
    {
        return $value === null || (is_string($value) && trim($value) === '') || $value === [];
    }

    /** Mengembalikan kunci pesan bila aturan gagal, atau null bila lolos. */
    private static function fails(string $rule, array $args, mixed $value, string $field, bool $numeric, bool $isFile): ?string
    {
        switch ($rule) {
            case 'required':
            case 'nullable':
                return null;
            case 'string':
                return is_string($value) ? null : 'string';
            case 'array':
                return is_array($value) ? null : 'array';
            case 'integer':
                return filter_var($value, FILTER_VALIDATE_INT) !== false ? null : 'integer';
            case 'numeric':
                return is_numeric($value) ? null : 'numeric';
            case 'max':
                if ($isFile) {
                    return $value->sizeKb() <= (float) $args[0] ? null : 'max.file';
                }
                if ($numeric) {
                    return (float) $value <= (float) $args[0] ? null : 'max.numeric';
                }

                return mb_strlen((string) $value) <= (int) $args[0] ? null : 'max.string';
            case 'min':
                if (is_array($value)) {
                    return count($value) >= (int) $args[0] ? null : 'min.array';
                }
                if ($numeric) {
                    return (float) $value >= (float) $args[0] ? null : 'min.numeric';
                }

                return mb_strlen((string) $value) >= (int) $args[0] ? null : 'min.string';
            case 'in':
                return in_array((string) $value, array_map('strval', $args), true) ? null : 'in';
            case 'image':
                return $value->isValid() && in_array($value->mime(), self::IMAGE_MIMES, true) ? null : 'image';
            case 'mimes':
                $allowed = array_intersect_key(self::IMAGE_MIMES, array_flip($args));

                return in_array($value->mime(), $allowed, true) ? null : 'mimes';
            case 'confirmed':
                return $value === (new Request)->input($field.'_confirmation') ? null : 'confirmed';
            case 'exists':
                [$table, $column] = [$args[0], $args[1] ?? 'id'];
                $values = is_array($value) ? $value : [$value];
                foreach ($values as $v) {
                    // PostgreSQL menolak teks pada kolom angka, jadi id bukan angka langsung dianggap tidak ada.
                    if ($column === 'id' && ! ctype_digit((string) $v)) {
                        return 'exists';
                    }
                    $stmt = db()->prepare('SELECT 1 FROM '.quote_ident($table).' WHERE '.quote_ident($column).' = ? LIMIT 1');
                    $stmt->execute([$v]);
                    if (! $stmt->fetchColumn()) {
                        return 'exists';
                    }
                }

                return null;
            case 'unique':
                [$table, $column, $ignoreId] = [$args[0], $args[1] ?? $field, $args[2] ?? null];
                $sql = 'SELECT 1 FROM '.quote_ident($table).' WHERE '.quote_ident($column).' = ?'.($ignoreId ? ' AND id <> ?' : '').' LIMIT 1';
                $stmt = db()->prepare($sql);
                $stmt->execute($ignoreId ? [$value, $ignoreId] : [$value]);

                return $stmt->fetchColumn() ? 'unique' : null;
        }

        throw new \LogicException("Aturan validasi {$rule} belum didukung.");
    }

    private static function message(string $field, string $key, array $messages, array $attributes, array $args = [], mixed $value = null): string
    {
        $rule = explode('.', $key)[0];
        $template = $messages["{$field}.{$rule}"] ?? $messages["{$field}.{$key}"] ?? self::MESSAGES[$key] ?? ':Attribute tidak valid.';
        $attribute = $attributes[$field] ?? str_replace('_', ' ', $field);

        return strtr($template, [
            ':Attribute' => ucfirst($attribute),
            ':attribute' => $attribute,
            ':max' => $args[0] ?? '',
            ':min' => $args[0] ?? '',
            ':values' => implode(', ', $args),
            ':input' => is_scalar($value) ? (string) $value : '',
        ]);
    }
}
