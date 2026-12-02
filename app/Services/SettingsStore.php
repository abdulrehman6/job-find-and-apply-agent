<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Setting;

class SettingsStore
{
    /** @var array<string, mixed> */
    private array $memory = [];

    public function get(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->memory)) {
            return $this->memory[$key];
        }

        $row = Setting::query()->where('key', $key)->first();
        if ($row === null) {
            return $default;
        }

        $decoded = json_decode((string) $row->value, true);
        $value = json_last_error() === JSON_ERROR_NONE ? $decoded : $row->value;
        $this->memory[$key] = $value;

        return $value;
    }

    public function set(string $key, mixed $value): void
    {
        Setting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => json_encode($value)],
        );
        $this->memory[$key] = $value;
    }

    public function bool(string $key, bool $default = false): bool
    {
        $value = $this->get($key, $default);

        return filter_var($value, FILTER_VALIDATE_BOOL);
    }

    public function int(string $key, int $default = 0): int
    {
        $value = $this->get($key, $default);

        return is_numeric($value) ? (int) $value : $default;
    }

    /**
     * @return list<string>
     */
    public function stringList(string $key, array $default = []): array
    {
        $value = $this->get($key, $default);
        if (! is_array($value)) {
            return $default;
        }

        return array_values(array_map('strval', $value));
    }
}
