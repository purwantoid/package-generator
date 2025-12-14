<?php

declare(strict_types=1);

namespace PurwantoId\PackageGenerator\Tests\Property;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use PurwantoId\PackageGenerator\Commands\PackageGeneratorCommand;
use PurwantoId\PackageGenerator\StubTemplateEngine;
use PurwantoId\PackageGenerator\Tests\TestCase;

/**
 * **Feature: stub-template-system, Property 5: Backward compatibility preservation**
 * 
 * Property: For any package generation with identical parameters, the output should be 
 * functionally equivalent before and after refactoring, including file structure, 
 * content, and command behavior.
 * 
 * **Validates: Requirements 3.1, 3.2, 3.3, 3.5**
 */
class BackwardCompatibilityPropertyTest extends TestCase
{
    protected Filesystem $filesystem;

    protected string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->filesystem = new Filesystem();
        $this->tempDir = sys_get_temp_dir() . '/package-generator-test-' . uniqid();
        $this->filesystem->makeDirectory($this->tempDir, 0755, true);
    }

    protected function tearDown(): void
    {
        if ($this->filesystem->exists($this->tempDir)) {
            $this->filesystem->deleteDirectory($this->tempDir);
        }

        parent::tearDown();
    }

    /**
     * Test that package generation produces functionally equivalent output
     * regardless of whether templates come from hardcoded strings or stub files.
     * 
     * @test
     */
    public function package_generation_maintains_backward_compatibility(): void
    {
        // Generate multiple test cases with different package configurations
        for ($i = 0; $i < 100; $i++) {
            $packageName = $this->generateRandomPackageName();
            $vendorName = $this->generateRandomVendorName();
            $withTests = (bool) random_int(0, 1);

            $this->assertPackageGenerationIsConsistent($packageName, $vendorName, $withTests);
        }
    }

    private function assertPackageGenerationIsConsistent(string $packageName, string $vendorName, bool $withTests): void
    {
        // Create two separate package directories for comparison
        $packagePath1 = $this->tempDir . '/test1/' . Str::kebab($vendorName) . '/' . Str::kebab($packageName);
        $packagePath2 = $this->tempDir . '/test2/' . Str::kebab($vendorName) . '/' . Str::kebab($packageName);

        // Generate package using current implementation (with stub template engine)
        $this->generatePackageWithStubEngine($packageName, $vendorName, $withTests, $packagePath1);

        // Generate expected structure using the same logic but with direct template processing
        $this->generateExpectedPackageStructure($packageName, $vendorName, $withTests, $packagePath2);

        // Compare the generated structures
        $this->assertDirectoriesAreEquivalent($packagePath1, $packagePath2);
        $this->assertFilesAreEquivalent($packagePath1, $packagePath2, $withTests);
    }

    private function generatePackageWithStubEngine(string $packageName, string $vendorName, bool $withTests, string $packagePath): void
    {
        $templateEngine = $this->createStubTemplateEngine();
        $filesystem = new Filesystem();

        $packageNameKebab = Str::kebab($packageName);
        Str::kebab($vendorName);
        $packageNameStudly = Str::studly($packageName);
        Str::studly($vendorName);

        // Create directories
        $directories = [
            $packagePath . '/src',
            $packagePath . '/config',
            $packagePath . '/database/migrations',
            $packagePath . '/resources/lang',
            $packagePath . '/resources/views',
            $packagePath . '/routes',
        ];

        if ($withTests) {
            $directories = array_merge($directories, [
                $packagePath . '/tests',
                $packagePath . '/tests/Feature',
                $packagePath . '/tests/Unit',
            ]);
        }

        foreach ($directories as $directory) {
            $filesystem->makeDirectory($directory, 0755, true);
        }

        // Generate files using template engine
        $variables = $templateEngine->createStandardizedVariables($packageName, $vendorName, ['with_tests' => $withTests]);

        // Generate service provider
        $templateEngine->generateFile(
            'php/service-provider',
            $variables,
            $packagePath . '/src/' . $packageNameStudly . 'ServiceProvider.php'
        );

        // Generate main class
        $templateEngine->generateFile(
            'php/main-class',
            $variables,
            $packagePath . '/src/' . $packageNameStudly . '.php'
        );

        // Generate composer.json
        $templateEngine->generateFile(
            'composer/composer.json',
            $variables,
            $packagePath . '/composer.json'
        );

        // Generate README.md
        $templateEngine->generateFile(
            'docs/readme',
            $variables,
            $packagePath . '/README.md'
        );

        // Generate LICENSE.md
        $templateEngine->generateFile(
            'docs/license',
            $variables,
            $packagePath . '/LICENSE.md'
        );

        // Generate config file
        $templateEngine->generateFile(
            'config/config',
            $variables,
            $packagePath . '/config/' . $packageNameKebab . '.php'
        );

        // Generate routes file
        $templateEngine->generateFile(
            'routes/web',
            $variables,
            $packagePath . '/routes/web.php'
        );

        if ($withTests) {
            $templateEngine->generateFile(
                'php/test-case',
                $variables,
                $packagePath . '/tests/TestCase.php'
            );

            $templateEngine->generateFile(
                'php/example-test',
                $variables,
                $packagePath . '/tests/Unit/ExampleTest.php'
            );

            $templateEngine->generateFile(
                'config/phpunit',
                $variables,
                $packagePath . '/phpunit.xml'
            );
        }
    }

    private function generateExpectedPackageStructure(string $packageName, string $vendorName, bool $withTests, string $packagePath): void
    {
        $filesystem = new Filesystem();

        $packageNameKebab = Str::kebab($packageName);
        $vendorNameKebab = Str::kebab($vendorName);
        $packageNameStudly = Str::studly($packageName);
        $vendorNameStudly = Str::studly($vendorName);

        // Create directories
        $directories = [
            $packagePath . '/src',
            $packagePath . '/config',
            $packagePath . '/database/migrations',
            $packagePath . '/resources/lang',
            $packagePath . '/resources/views',
            $packagePath . '/routes',
        ];

        if ($withTests) {
            $directories = array_merge($directories, [
                $packagePath . '/tests',
                $packagePath . '/tests/Feature',
                $packagePath . '/tests/Unit',
            ]);
        }

        foreach ($directories as $directory) {
            $filesystem->makeDirectory($directory, 0755, true);
        }

        // Generate expected files using the original hardcoded templates
        $this->generateExpectedServiceProvider($packagePath, $packageNameStudly, $vendorNameStudly, $packageNameKebab, $filesystem);
        $this->generateExpectedComposerJson($packagePath, $packageNameStudly, $vendorNameStudly, $packageNameKebab, $vendorNameKebab, $filesystem);
        $this->generateExpectedReadme($packagePath, $packageNameStudly, $vendorNameKebab, $packageNameKebab, $filesystem);
        $this->generateExpectedLicense($packagePath, $vendorNameKebab, $filesystem);
        $this->generateExpectedConfigFiles($packagePath, $filesystem);

        if ($withTests) {
            $this->generateExpectedTestFiles($packagePath, $packageName, $vendorName, $filesystem);
        }
    }

    private function generateExpectedServiceProvider(string $packagePath, string $packageNameStudly, string $vendorNameStudly, string $packageNameKebab, Filesystem $filesystem): void
    {
        $className = $packageNameStudly . 'ServiceProvider';
        $namespace = $vendorNameStudly . '\\' . $packageNameStudly;

        $content = <<<EOT
<?php

declare(strict_types=1);

namespace {$namespace};

use Illuminate\Support\ServiceProvider;

class {$className} extends ServiceProvider
{
    /**
     * Bootstrap the application services.
     */
    public function boot(): void
    {
        /*
         * Optional methods to load your package assets
         */
        // \$this->loadTranslationsFrom(__DIR__.'/../resources/lang', '{$packageNameKebab}');
        // \$this->loadViewsFrom(__DIR__.'/../resources/views', '{$packageNameKebab}');
        // \$this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        // \$this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        if (\$this->app->runningInConsole()) {
            \$this->publishes([
                __DIR__.'/../config/{$packageNameKebab}.php' => config_path('{$packageNameKebab}.php'),
            ], 'config');

            // Publishing the views.
            /*\$this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/{$packageNameKebab}'),
            ], 'views');*/
        }
    }

    /**
     * Register the application services.
     */
    public function register(): void
    {
        // Automatically apply the package configuration
        \$this->mergeConfigFrom(__DIR__.'/../config/{$packageNameKebab}.php', '{$packageNameKebab}');

        // Register the main class to use with the facade
        \$this->app->singleton('{$packageNameKebab}', function () {
            return new {$packageNameStudly};
        });
    }
}
EOT;

        $filesystem->put($packagePath . '/src/' . $className . '.php', $content);

        // Create main class
        $mainClassContent = <<<EOT
<?php

declare(strict_types=1);

namespace {$namespace};

class {$packageNameStudly}
{
    // Build your next great package.
}
EOT;

        $filesystem->put($packagePath . '/src/' . $packageNameStudly . '.php', $mainClassContent);

        // Create config file
        $configContent = <<<EOT
<?php

return [
    /*
     |--------------------------------------------------------------------------
     | {$packageNameStudly} Configuration
     |--------------------------------------------------------------------------
     */
    'enabled' => true,
];
EOT;

        $filesystem->put($packagePath . '/config/' . $packageNameKebab . '.php', $configContent);

        // Create route file
        $routeContent = <<<EOT
<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Route::get('/{$packageNameKebab}', function () {
//     return 'Hello World';
// });
EOT;

        $filesystem->put($packagePath . '/routes/web.php', $routeContent);
    }

    private function generateExpectedComposerJson(string $packagePath, string $packageNameStudly, string $vendorNameStudly, string $packageNameKebab, string $vendorNameKebab, Filesystem $filesystem): void
    {
        $namespace = $vendorNameStudly . '\\\\' . $packageNameStudly;
        $composerName = $vendorNameKebab . '/' . $packageNameKebab;

        $content = <<<EOT
{
    "name": "{$composerName}",
    "description": "A Laravel package for {$packageNameStudly}",
    "type": "library",
    "license": "MIT",
    "authors": [
        {
            "name": "Your Name",
            "email": "your.email@example.com"
        }
    ],
    "minimum-stability": "dev",
    "require": {
        "php": "^8.3",
        "illuminate/support": "^10.0|^11.0"
    },
    "require-dev": {
        "larastan/larastan": "^3.8",
        "laravel/pint": "^1.26",
        "nunomaduro/collision": "^8.5",
        "phpstan/extension-installer": "^1.4",
        "phpstan/phpstan-deprecation-rules": "^2.0",
        "phpunit/phpunit": "^10.5",
        "rector/rector": "^2.2"
    },
    "autoload": {
        "psr-4": {
            "{$namespace}\\\\": "src/"
        }
    },
    "autoload-dev": {
        "psr-4": {
            "{$namespace}\\\\Tests\\\\": "tests/"
        }
    },
    "extra": {
        "laravel": {
            "providers": [
                "{$namespace}\\\\{$packageNameStudly}ServiceProvider"
            ]
        }
    },
    "scripts": {
        "lint": "pint",
        "refactor": "rector",
        "test:lint": "pint --test",
        "test:refactor": "rector --dry-run",
        "test-dox": "vendor/bin/phpunit --testdox",
        "test": [
            "@test:lint",
            "@test:test-dox",
            "@test:refactor"
        ]
    },
    "config": {
        "sort-packages": true
    }
}
EOT;

        $filesystem->put($packagePath . '/composer.json', $content);
    }

    private function generateExpectedReadme(string $packagePath, string $packageNameStudly, string $vendorNameKebab, string $packageNameKebab, Filesystem $filesystem): void
    {
        $content = <<<EOT
# {$packageNameStudly}

[![Latest Version on Packagist](https://img.shields.io/packagist/v/{$vendorNameKebab}/{$packageNameKebab}.svg?style=flat-square)](https://packagist.org/packages/{$vendorNameKebab}/{$packageNameKebab})
[![Total Downloads](https://img.shields.io/packagist/dt/{$vendorNameKebab}/{$packageNameKebab}.svg?style=flat-square)](https://packagist.org/packages/{$vendorNameKebab}/{$packageNameKebab})

Description for {$packageNameStudly}.

## Installation

You can install the package via composer:

```bash
composer require {$vendorNameKebab}/{$packageNameKebab}
```

## Usage

```php
// Usage example
```

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
EOT;

        $filesystem->put($packagePath . '/README.md', $content);
    }

    private function generateExpectedLicense(string $packagePath, string $vendorNameKebab, Filesystem $filesystem): void
    {
        $year = date('Y');
        $content = <<<EOT
# The MIT License (MIT)

Copyright (c) {$year} {$vendorNameKebab}

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
EOT;

        $filesystem->put($packagePath . '/LICENSE.md', $content);
    }

    private function generateExpectedConfigFiles(string $packagePath, Filesystem $filesystem): void
    {
        // Generate pint.json
        $pintContent = <<<'EOT'
{
    "preset": "laravel",
    "notPath": ["tests/TestCase.php"],
    "rules": {
        "array_push": true,
        "backtick_to_shell_exec": true,
        "date_time_immutable": true,
        "declare_strict_types": false,
        "lowercase_keywords": true,
        "lowercase_static_reference": true,
        "final_class": false,
        "final_internal_class": false,
        "final_public_method_for_abstract_class": false,
        "fully_qualified_strict_types": true,
        "global_namespace_import": {
            "import_classes": true,
            "import_constants": true,
            "import_functions": true
        },
        "mb_str_functions": true,
        "modernize_types_casting": true,
        "new_with_parentheses": false,
        "no_superfluous_elseif": true,
        "no_useless_else": true,
        "concat_space": {
            "spacing": "one"
        },
        "no_multiple_statements_per_line": true,
        "ordered_class_elements": {
            "order": [
                "use_trait",
                "case",
                "constant",
                "constant_public",
                "constant_protected",
                "constant_private",
                "property_public",
                "property_protected",
                "property_private",
                "construct",
                "destruct",
                "magic",
                "phpunit",
                "method_abstract",
                "method_public_static",
                "method_public",
                "method_protected_static",
                "method_protected",
                "method_private_static",
                "method_private"
            ],
            "sort_algorithm": "none"
        },
        "ordered_interfaces": true,
        "ordered_traits": true,
        "protected_to_private": true,
        "self_accessor": true,
        "self_static_accessor": true,
        "strict_comparison": true,
        "visibility_required": true
    }
}
EOT;

        // Generate rector.php
        $rectorContent = <<<'EOT'
<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Php83\Rector\ClassMethod\AddOverrideAttributeToOverriddenMethodsRector;

return RectorConfig::configure()
  ->withPaths([
    __DIR__ . '/src',
    __DIR__ . '/tests',
  ])
  ->withSkip([
    AddOverrideAttributeToOverriddenMethodsRector::class,
  ])
  ->withPreparedSets(
    deadCode: true,
    codeQuality: true,
    typeDeclarations: true,
    privatization: true,
    earlyReturn: true,
    strictBooleans: true,
  )
  ->withPhpSets();
EOT;

        // Generate peck.json
        $peckContent = <<<'EOT'
{
    "preset": "base",
    "ignore": {
        "words": ["php"]
    }
}
EOT;

        $filesystem->put($packagePath . '/pint.json', $pintContent);
        $filesystem->put($packagePath . '/rector.php', $rectorContent);
        $filesystem->put($packagePath . '/peck.json', $peckContent);
    }

    private function generateExpectedTestFiles(string $packagePath, string $packageName, string $vendorName, Filesystem $filesystem): void
    {
        $packageNameStudly = Str::studly($packageName);
        $vendorNameStudly = Str::studly($vendorName);

        // TestCase.php
        $testCaseContent = <<<EOT
<?php

namespace {$vendorNameStudly}\\{$packageNameStudly}\\Tests;

use {$vendorNameStudly}\\{$packageNameStudly}\\{$packageNameStudly}ServiceProvider;
use Orchestra\\Testbench\\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();
    }

    protected function getPackageProviders(\$app)
    {
        return [
            {$packageNameStudly}ServiceProvider::class,
        ];
    }

    public function getEnvironmentSetUp(\$app)
    {
        \$app['config']->set('database.default', 'sqlite');
        \$app['config']->set('database.connections.sqlite', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
    }
}
EOT;

        $filesystem->put($packagePath . '/tests/TestCase.php', $testCaseContent);

        // ExampleTest.php
        $exampleTestContent = <<<EOT
<?php

namespace {$vendorNameStudly}\\{$packageNameStudly}\\Tests\\Unit;

use {$vendorNameStudly}\\{$packageNameStudly}\\Tests\\TestCase;

class ExampleTest extends TestCase
{
    /** @test */
    public function true_is_true()
    {
        \$this->assertTrue(true);
    }
}
EOT;

        $filesystem->put($packagePath . '/tests/Unit/ExampleTest.php', $exampleTestContent);

        // phpunit.xml
        $phpunitContent = <<<EOT
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="vendor/phpunit/phpunit/phpunit.xsd"
         bootstrap="vendor/autoload.php"
         colors="true"
>
    <testsuites>
        <testsuite name="Unit">
            <directory suffix="Test.php">./tests/Unit</directory>
        </testsuite>
    </testsuites>
    <source>
        <include>
            <directory suffix=".php">./src</directory>
        </include>
    </source>
</phpunit>
EOT;

        $filesystem->put($packagePath . '/phpunit.xml', $phpunitContent);
    }

    private function assertDirectoriesAreEquivalent(string $dir1, string $dir2): void
    {
        $files1 = $this->getDirectoryStructure($dir1);
        $files2 = $this->getDirectoryStructure($dir2);

        $this->assertEquals($files1, $files2, 'Directory structures should be identical');
    }

    private function assertFilesAreEquivalent(string $dir1, string $dir2, bool $withTests): void
    {
        $expectedFiles = [
            'composer.json',
            'README.md',
            'LICENSE.md',
        ];

        // Add source files
        $expectedFiles = array_merge($expectedFiles, $this->getSourceFiles($dir1));

        if ($withTests) {
            $expectedFiles = array_merge($expectedFiles, $this->getTestFiles($dir1));
        }

        foreach ($expectedFiles as $file) {
            $file1 = $dir1 . '/' . $file;
            $file2 = $dir2 . '/' . $file;

            if ($this->filesystem->exists($file1) && $this->filesystem->exists($file2)) {
                $content1 = $this->filesystem->get($file1);
                $content2 = $this->filesystem->get($file2);

                $this->assertEquals(
                    $this->normalizeContent($content1),
                    $this->normalizeContent($content2),
                    'File content should be identical for: ' . $file
                );
            }
        }
    }

    private function getDirectoryStructure(string $dir): array
    {
        if (!$this->filesystem->exists($dir)) {
            return [];
        }

        $files = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $files[] = str_replace($dir . '/', '', $file->getPathname());
            }
        }

        sort($files);
        return $files;
    }

    private function getSourceFiles(string $dir): array
    {
        $files = [];
        $srcDir = $dir . '/src';

        if ($this->filesystem->exists($srcDir)) {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($srcDir, \RecursiveDirectoryIterator::SKIP_DOTS)
            );

            foreach ($iterator as $file) {
                if ($file->isFile() && $file->getExtension() === 'php') {
                    $files[] = str_replace($dir . '/', '', $file->getPathname());
                }
            }
        }

        // Add config and routes files
        if ($this->filesystem->exists($dir . '/config')) {
            $configFiles = $this->filesystem->files($dir . '/config');
            foreach ($configFiles as $file) {
                $files[] = str_replace($dir . '/', '', $file->getPathname());
            }
        }

        if ($this->filesystem->exists($dir . '/routes')) {
            $routeFiles = $this->filesystem->files($dir . '/routes');
            foreach ($routeFiles as $file) {
                $files[] = str_replace($dir . '/', '', $file->getPathname());
            }
        }

        return $files;
    }

    private function getTestFiles(string $dir): array
    {
        $files = [];
        $testDir = $dir . '/tests';

        if ($this->filesystem->exists($testDir)) {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($testDir, \RecursiveDirectoryIterator::SKIP_DOTS)
            );

            foreach ($iterator as $file) {
                if ($file->isFile()) {
                    $files[] = str_replace($dir . '/', '', $file->getPathname());
                }
            }
        }

        // Add phpunit.xml
        if ($this->filesystem->exists($dir . '/phpunit.xml')) {
            $files[] = 'phpunit.xml';
        }

        return $files;
    }

    private function normalizeContent(string $content): string
    {
        // Normalize line endings and trim whitespace
        return trim(str_replace(["\r\n", "\r"], "\n", $content));
    }

    private function generateRandomPackageName(): string
    {
        $words = ['auth', 'cache', 'mail', 'queue', 'log', 'api', 'web', 'admin', 'user', 'blog'];
        return $words[array_rand($words)] . '-' . $words[array_rand($words)];
    }

    private function generateRandomVendorName(): string
    {
        $vendors = ['acme', 'example', 'test', 'demo', 'sample', 'mycompany', 'dev', 'corp'];
        return $vendors[array_rand($vendors)];
    }
}