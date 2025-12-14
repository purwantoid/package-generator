<?php

declare(strict_types=1);

namespace PurwantoId\PackageGenerator\Tests;

use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\TestCase as BaseTestCase;
use PurwantoId\PackageGenerator\StubFileLoader;
use PurwantoId\PackageGenerator\StubProcessor;
use PurwantoId\PackageGenerator\StubTemplateEngine;

abstract class TestCase extends BaseTestCase
{
    protected Filesystem $filesystem;

    protected string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->filesystem = new Filesystem();
        $this->tempDir = sys_get_temp_dir() . '/package-generator-tests-' . uniqid();
        $this->filesystem->makeDirectory($this->tempDir, 0755, true);
    }

    protected function tearDown(): void
    {
        if ($this->filesystem->exists($this->tempDir)) {
            $this->filesystem->deleteDirectory($this->tempDir);
        }

        parent::tearDown();
    }

    protected function createStubTemplateEngine(
        ?string $stubsPath = null,
        array $customStubPaths = [],
        bool $fallbackToDefault = true,
        ?string $defaultStubsPath = null
    ): StubTemplateEngine {
        $stubsPath ??= __DIR__ . '/../stubs';

        $loader = new StubFileLoader(
            $this->filesystem,
            $stubsPath,
            $customStubPaths,
            $fallbackToDefault,
            $defaultStubsPath
        );
        $processor = new StubProcessor();

        return new StubTemplateEngine($loader, $processor, $this->filesystem);
    }

    protected function createStubFileLoader(
        ?string $stubsPath = null,
        array $customStubPaths = [],
        bool $fallbackToDefault = true,
        ?string $defaultStubsPath = null
    ): StubFileLoader {
        $stubsPath ??= __DIR__ . '/../stubs';

        return new StubFileLoader(
            $this->filesystem,
            $stubsPath,
            $customStubPaths,
            $fallbackToDefault,
            $defaultStubsPath
        );
    }
}