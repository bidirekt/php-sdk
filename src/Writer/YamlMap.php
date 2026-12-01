<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Writer;

/**
 * A list of strings is a flow sequence of double-quoted scalars.
 *
 * @phpstan-type Value YamlMap|YamlSequence|list<string>|string|bool|null
 */
final class YamlMap
{
    /**
     * @var list<array{int|string, Value}>
     */
    public array $pairs = [];

    /**
     * @param Value $value
     */
    public function add(int|string $key, YamlMap|YamlSequence|array|string|bool|null $value): void
    {
        $this->pairs[] = [$key, $value];
    }

    /**
     * Replaces the value of the key where it is, or adds the pair when the key is not there.
     *
     * @param Value $value
     */
    public function set(int|string $key, YamlMap|YamlSequence|array|string|bool|null $value): void
    {
        foreach ($this->pairs as $index => [$existing]) {
            if ($existing === $key) {
                $this->pairs[$index] = [$key, $value];

                return;
            }
        }
        $this->add($key, $value);
    }
}
