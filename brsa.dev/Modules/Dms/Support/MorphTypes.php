<?php

namespace Modules\Dms\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Résout les cibles polymorphes autorisées (documents et partages) depuis la
 * configuration du module. Les classes absentes (module désactivé ou pas
 * encore livré) sont ignorées silencieusement.
 */
final class MorphTypes
{
    /** @return array<string, array{label: string, class: class-string}> */
    public static function linkable(): array
    {
        return self::filter(config('dms.linkable_types', []));
    }

    /** @return array<string, array{label: string, class: class-string}> */
    public static function shareable(): array
    {
        return self::filter(config('dms.shareable_types', []));
    }

    /** @return array{label: string, class: class-string, key: string}|null */
    public static function resolveLinkable(string $key): ?array
    {
        $definition = self::linkable()[$key] ?? null;

        return $definition ? $definition + ['key' => $key] : null;
    }

    /** @return array{label: string, class: class-string, key: string}|null */
    public static function resolveShareable(string $key): ?array
    {
        $definition = self::shareable()[$key] ?? null;

        return $definition ? $definition + ['key' => $key] : null;
    }

    public static function linkableKeyForClass(string $class): ?string
    {
        foreach (self::linkable() as $key => $definition) {
            if ($definition['class'] === $class) {
                return $key;
            }
        }

        return null;
    }

    public static function linkableLabel(string $class): string
    {
        return self::labelForClass($class, self::linkable());
    }

    public static function shareableLabel(string $class): string
    {
        return self::labelForClass($class, self::shareable());
    }

    private static function labelForClass(string $class, array $definitions): string
    {
        foreach ($definitions as $definition) {
            if ($definition['class'] === $class) {
                return $definition['label'];
            }
        }

        return class_basename($class);
    }

    private static function filter(array $definitions): array
    {
        return array_filter($definitions, static function (array $definition): bool {
            $class = $definition['class'] ?? null;

            return is_string($class)
                && class_exists($class)
                && is_subclass_of($class, Model::class);
        });
    }
}
