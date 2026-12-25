<?php

declare(strict_types=1);

namespace Maicol07\SSO\User\Traits;

/**
 * Magic properties that keep track of the values changed since the last clearDirty() call
 */
trait TracksChanges
{
    private array $values = [];

    /** @var array Values at the last clearDirty() call */
    private array $original = [];

    /** @var array<string, true> Names of the values explicitly set, even to the same value */
    private array $changed = [];

    /** @var array<string, true> Names of the values read before being set */
    private array $missing = [];

    public function __set(string $name, mixed $value): void
    {
        $this->values[$name] = $value;
        $this->changed[$name] = true;
        unset($this->missing[$name]);
    }

    /**
     * Returns a reference, so that the arrays can be changed in place
     */
    public function &__get(string $name): mixed
    {
        if (! array_key_exists($name, $this->values)) {
            $this->values[$name] = null;
            $this->missing[$name] = true;
        }

        return $this->values[$name];
    }

    public function __isset(string $name): bool
    {
        return isset($this->values[$name]);
    }

    public function toArray(): array
    {
        return array_filter(
            $this->values,
            fn (mixed $value, string $name): bool => $value !== null || ! isset($this->missing[$name]),
            ARRAY_FILTER_USE_BOTH
        );
    }

    public function dirtyToArray(): array
    {
        return array_filter(
            $this->toArray(),
            fn (mixed $value, string $name): bool => isset($this->changed[$name])
                || ! array_key_exists($name, $this->original)
                || $this->original[$name] !== $value,
            ARRAY_FILTER_USE_BOTH
        );
    }

    public function clearDirty(): void
    {
        $this->changed = [];
        $this->original = $this->toArray();
    }
}
