<?php

namespace GyvexCom\LaravelMacroSitemap\Support;

use Closure;
use Throwable;
use Laravel\SerializableClosure\SerializableClosure;

/**
 * Holds a route callback as a string, so the route cache can export it.
 */
class CacheableCallback
{
    /**
     * @param string $serialized
     */
    public function __construct(private string $serialized) {}

    /**
     * Wrap the closure. A closure that cannot be serialized is returned as is:
     * it keeps working, but its routes cannot be cached.
     *
     * @param Closure $callback
     * @return self|Closure
     */
    public static function wrap(Closure $callback): self|Closure
    {
        try {
            return new self(serialize(new SerializableClosure($callback)));
        } catch (Throwable) {
            return $callback;
        }
    }

    /**
     * @return mixed
     */
    public function __invoke(): mixed
    {
        return unserialize($this->serialized)->getClosure()();
    }

    /**
     * Restore the object from the route cache, which exports it with var_export().
     *
     * @param array<string, mixed> $properties
     * @return self
     */
    public static function __set_state(array $properties): self
    {
        return new self($properties['serialized']);
    }
}
