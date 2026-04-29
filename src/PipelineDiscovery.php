<?php

declare(strict_types=1);

namespace WizcodePl\LunarProductNormalizer;

use ReflectionClass;
use WizcodePl\LunarProductNormalizer\Contracts\Pipeline;

/**
 * Convention-based discovery: finds every concrete class under a given root
 * whose short name ends with `Pipeline` and that implements the Pipeline contract.
 *
 * The suffix is the contract — name a pipeline `BikesPipeline`, drop it under the
 * scanned namespace, and it shows up. Anything that doesn't end with `Pipeline`
 * is invisible to discovery (use it for stages, helpers, value objects).
 */
class PipelineDiscovery
{
    public const SUFFIX = 'Pipeline';

    /**
     * @return array<int, class-string<Pipeline>>
     */
    public static function discover(string $directory, string $rootNamespace): array
    {
        $directory = rtrim($directory, DIRECTORY_SEPARATOR);
        if (! is_dir($directory)) {
            return [];
        }

        $rootNamespace = trim($rootNamespace, '\\');

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        $found = [];
        foreach ($iterator as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), self::SUFFIX.'.php')) {
                continue;
            }

            // Translate filesystem path → FQN. PSR-4: nested directories become \-separated namespace
            // segments. The `Pipeline` suffix is on the file's short name, so the resulting class
            // FQN ends with ...\BikesPipeline / ...\EbikesPipeline etc.
            $relative = ltrim(substr($file->getPathname(), strlen($directory)), DIRECTORY_SEPARATOR);
            $class = $rootNamespace.'\\'.str_replace([DIRECTORY_SEPARATOR, '.php'], ['\\', ''], $relative);

            if (! class_exists($class)) {
                continue;
            }

            $reflection = new ReflectionClass($class);
            if ($reflection->isAbstract() || ! $reflection->implementsInterface(Pipeline::class)) {
                continue;
            }

            $found[] = $class;
        }

        sort($found);

        /** @var array<int, class-string<Pipeline>> $found */
        return $found;
    }
}
