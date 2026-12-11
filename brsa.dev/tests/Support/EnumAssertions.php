<?php

namespace Tests\Support;

/**
 * Assertions communes sur les enums métier BRSA (contrat d'affichage et de
 * valeurs partagé par les vues Blade et les formulaires).
 */
trait EnumAssertions
{
    protected function assertStringBackedEnumContract(string $enumClass): void
    {
        $this->assertTrue(enum_exists($enumClass), "[{$enumClass}] doit être un enum.");

        $reflection = new \ReflectionEnum($enumClass);
        $this->assertTrue($reflection->isBacked(), "[{$enumClass}] doit être un enum adossé à des valeurs.");
        $this->assertSame('string', (string) $reflection->getBackingType(), "[{$enumClass}] doit être adossé à des chaînes.");

        $cases = $enumClass::cases();
        $this->assertNotEmpty($cases, "[{$enumClass}] ne doit pas être vide.");

        $values = array_map(static fn (\UnitEnum $case): string => $case->value, $cases);
        $this->assertSame(
            $values,
            array_values(array_unique($values)),
            "[{$enumClass}] contient des valeurs dupliquées."
        );

        foreach ($cases as $case) {
            if (method_exists($case, 'label')) {
                $this->assertNotSame('', trim($case->label()), "[{$enumClass}::{$case->name}] doit avoir un libellé.");
            }
            if (method_exists($case, 'color')) {
                $this->assertNotSame('', trim($case->color()), "[{$enumClass}::{$case->name}] doit avoir une couleur.");
            }
            if (method_exists($case, 'icon')) {
                $this->assertNotSame('', trim($case->icon()), "[{$enumClass}::{$case->name}] doit avoir une icône.");
            }
        }

        if (method_exists($enumClass, 'options')) {
            $this->assertSame($values, array_keys($enumClass::options()), "[{$enumClass}::options()] doit couvrir tous les cas.");
        }

        if (method_exists($enumClass, 'values')) {
            $this->assertSame($values, array_values($enumClass::values()), "[{$enumClass}::values()] doit couvrir tous les cas.");
        }
    }

    /**
     * @return array<int, class-string>
     */
    protected function enumClassesIn(string $module, string $namespace): array
    {
        $files = glob(base_path("Modules/{$module}/Enums/*.php")) ?: [];
        $classes = [];

        foreach ($files as $file) {
            $class = $namespace . '\\' . basename($file, '.php');
            if (enum_exists($class)) {
                $classes[] = $class;
            }
        }

        sort($classes);

        return $classes;
    }
}
