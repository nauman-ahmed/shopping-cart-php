<?php

declare(strict_types=1);

namespace Tests\Unit\Architecture;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Architecture test: the dependency rules of strict DDD, checked on every test run.
 * If someone adds "use PDO;" to an entity, this test fails.
 *
 *   UI  ->  Application  ->  Domain
 *              ^
 *   Infrastructure (implements the interfaces of Domain/Application)
 *
 * Rules:
 *  1. Domain imports only its own module's Domain and Shared\Domain. No PDO, no HTTP.
 *  2. Application never imports Infrastructure, UI or Http.
 *  3. A module's Domain/Application may use another module only through its
 *     published events (Domain\Event). Everything else goes through ports + adapters.
 *  4. Domain and Application never import the framework (Symfony) or a database library.
 *     Symfony lives only in UI, Infrastructure, Http and config/. Replacing the framework
 *     would not touch a single business class.
 */
final class LayerDependencyTest extends TestCase
{
    private const array MODULES = ['Catalog', 'Cart', 'Inventory', 'Ordering', 'Payment'];

    /** @return iterable<string, array{string, string, string}> */
    public static function layerFiles(): iterable
    {
        $src = dirname(__DIR__, 3) . '/src';
        foreach ([...self::MODULES, 'Shared'] as $module) {
            foreach (['Domain', 'Application'] as $layer) {
                $dir = "$src/$module/$layer";
                if (!is_dir($dir)) {
                    continue;
                }
                $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
                foreach ($files as $file) {
                    yield "$module/$layer/" . $file->getFilename() => [$module, $layer, $file->getPathname()];
                }
            }
        }
    }

    #[DataProvider('layerFiles')]
    public function testDependenciesPointInwards(string $module, string $layer, string $path): void
    {
        preg_match_all('/^use\s+([^;]+);/m', (string) file_get_contents($path), $matches);

        $violations = array_values(array_filter($matches[1], fn (string $import) => !$this->isAllowed($module, $layer, $import)));

        self::assertSame([], $violations, "$module/$layer must not depend on these classes");
    }

    private function isAllowed(string $module, string $layer, string $import): bool
    {
        if (!str_starts_with($import, 'App\\')) {
            // PHP built-ins (DateTimeImmutable, LogicException...) are fine; frameworks and the database are not
            foreach (['Symfony\\', 'Doctrine\\', 'Psr\\'] as $framework) {
                if (str_starts_with($import, $framework)) {
                    return false;
                }
            }

            return !in_array($import, ['PDO', 'PDOStatement'], true);
        }
        if (str_starts_with($import, 'App\\Shared\\Domain\\')) {
            return true;
        }
        if ($layer === 'Application' && str_starts_with($import, 'App\\Shared\\Application\\')) {
            return true;
        }

        $parts = explode('\\', $import); // App, Module, Layer, ...
        [$importModule, $importLayer] = [$parts[1] ?? '', $parts[2] ?? ''];

        if ($importModule === $module) {
            return $layer === 'Domain' ? $importLayer === 'Domain' : in_array($importLayer, ['Domain', 'Application'], true);
        }

        // another module: only its published events, and only from the Application layer
        return $layer === 'Application' && $importLayer === 'Domain' && ($parts[3] ?? '') === 'Event';
    }
}
