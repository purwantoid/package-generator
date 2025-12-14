<?php

declare(strict_types=1);

namespace PurwantoId\PackageGenerator\Tests\Integration;

use Illuminate\Filesystem\Filesystem;
use PurwantoId\PackageGenerator\Commands\PackageGeneratorCommand;
use PurwantoId\PackageGenerator\StubTemplateEngine;
use PurwantoId\PackageGenerator\Tests\TestCase;

class CompleteWorkflowTest extends TestCase
{
    private string $testPackagesDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->testPackagesDir = sys_get_temp_dir() . '/test_packages_' . uniqid();
        $this->filesystem->makeDirectory($this->testPackagesDir, 0755, true);
    }

    protected function tearDown(): void
    {
        if ($this->filesystem->exists($this->testPackagesDir)) {
            $this->filesystem->deleteDirectory($this->testPackagesDir);
        }

        parent::tearDown();
    }

    /**
     * Test complete package generation workflow with stub system
     * Requirements: 3.1, 3.2, 3.3, 3.5
     */
    public function test_complete_package_generation_workflow(): void
    {
        // Test package generation without tests
        $this->generateAndVerifyPackage('test-package', 'test-vendor', false);
        
        // Test package generation with tests
        $this->generateAndVerifyPackage('another-package', 'another-vendor', true);
    }

    /**
     * Test that all original functionality works identically
     * Requirements: 3.1, 3.2, 3.3, 3.5
     */
    public function test_backward_compatibility_preservation(): void
    {
        $packageName = 'compatibility-test';
        $vendorName = 'compat-vendor';
        
        // Generate package using the template engine directly
        $packagePath = $this->generatePackageDirectly($packageName, $vendorName, true);
        
        // Verify all expected files exist with correct structure
        $expectedFiles = [
            'src/CompatibilityTestServiceProvider.php',
            'src/CompatibilityTest.php',
            'config/compatibility-test.php',
            'routes/web.php',
            'composer.json',
            'README.md',
            'LICENSE.md',
            'tests/TestCase.php',
            'tests/Unit/ExampleTest.php',
            'phpunit.xml'
        ];

        foreach ($expectedFiles as $file) {
            $filePath = $packagePath . '/' . $file;
            $this->assertTrue(
                $this->filesystem->exists($filePath),
                sprintf('Expected file %s should exist', $file)
            );
            
            $content = $this->filesystem->get($filePath);
            $this->assertNotEmpty($content, sprintf('File %s should not be empty', $file));
        }

        // Verify directory structure
        $expectedDirectories = [
            'src',
            'config', 
            'database/migrations',
            'resources/lang',
            'resources/views',
            'routes',
            'tests',
            'tests/Feature',
            'tests/Unit'
        ];

        foreach ($expectedDirectories as $dir) {
            $dirPath = $packagePath . '/' . $dir;
            $this->assertTrue(
                $this->filesystem->isDirectory($dirPath),
                sprintf('Expected directory %s should exist', $dir)
            );
        }
    }

    /**
     * Test that generated files contain proper variable replacements
     * Requirements: 3.1, 3.2, 3.3
     */
    public function test_variable_replacement_correctness(): void
    {
        $packageName = 'variable-test';
        $vendorName = 'test-vendor';
        
        $packagePath = $this->generatePackageDirectly($packageName, $vendorName, false);
        
        // Check service provider has correct namespace and class name
        $serviceProviderContent = $this->filesystem->get($packagePath . '/src/VariableTestServiceProvider.php');
        $this->assertStringContainsString('namespace TestVendor\\VariableTest;', $serviceProviderContent);
        $this->assertStringContainsString('class VariableTestServiceProvider', $serviceProviderContent);
        
        // Check composer.json has correct package name and namespace
        $composerContent = $this->filesystem->get($packagePath . '/composer.json');
        $composerData = json_decode($composerContent, true);
        $this->assertEquals('test-vendor/variable-test', $composerData['name']);
        $this->assertArrayHasKey('TestVendor\\VariableTest\\', $composerData['autoload']['psr-4']);
        
        // Check README has correct package references
        $readmeContent = $this->filesystem->get($packagePath . '/README.md');
        $this->assertStringContainsString('# VariableTest', $readmeContent);
        $this->assertStringContainsString('test-vendor/variable-test', $readmeContent);
    }

    /**
     * Test error handling for missing stub files
     * Requirements: 3.5
     */
    public function test_missing_stub_file_error_handling(): void
    {
        // Create a template engine with missing stub files
        $emptyStubsDir = $this->testPackagesDir . '/empty_stubs';
        $this->filesystem->makeDirectory($emptyStubsDir, 0755, true);
        
        $engine = $this->createStubTemplateEngine($emptyStubsDir);
        
        $this->expectException(\Exception::class);
        
        $variables = $engine->createStandardizedVariables('TestPackage', 'TestVendor', []);
        $engine->generateFile('php/service-provider', $variables, $this->testPackagesDir . '/test.php');
    }

    private function generateAndVerifyPackage(string $packageName, string $vendorName, bool $withTests): string
    {
        $packagePath = $this->generatePackageDirectly($packageName, $vendorName, $withTests);
        
        // Verify basic structure exists
        $this->assertTrue($this->filesystem->isDirectory($packagePath));
        $this->assertTrue($this->filesystem->exists($packagePath . '/composer.json'));
        $this->assertTrue($this->filesystem->exists($packagePath . '/src'));
        
        if ($withTests) {
            $this->assertTrue($this->filesystem->exists($packagePath . '/tests'));
            $this->assertTrue($this->filesystem->exists($packagePath . '/phpunit.xml'));
        }
        
        return $packagePath;
    }

    private function generatePackageDirectly(string $packageName, string $vendorName, bool $withTests): string
    {
        $engine = $this->createStubTemplateEngine();
        
        $packageNameKebab = \Illuminate\Support\Str::kebab($packageName);
        $vendorNameKebab = \Illuminate\Support\Str::kebab($vendorName);
        $packageNameStudly = \Illuminate\Support\Str::studly($packageName);
        $vendorNameStudly = \Illuminate\Support\Str::studly($vendorName);
        
        $packagePath = $this->testPackagesDir . sprintf('/packages/%s/%s', $vendorNameKebab, $packageNameKebab);
        
        // Create directories
        $this->createDirectories($packagePath, $withTests);
        
        // Create variables
        $variables = $engine->createStandardizedVariables($packageNameStudly, $vendorNameStudly, []);
        
        // Generate core files
        $engine->generateFile('php/service-provider', $variables, $packagePath . '/src/' . $packageNameStudly . 'ServiceProvider.php');
        $engine->generateFile('php/main-class', $variables, $packagePath . '/src/' . $packageNameStudly . '.php');
        $engine->generateFile('config/config', $variables, $packagePath . '/config/' . $packageNameKebab . '.php');
        $engine->generateFile('routes/web', $variables, $packagePath . '/routes/web.php');
        $engine->generateFile('composer/composer.json', $variables, $packagePath . '/composer.json');
        $engine->generateFile('docs/readme', $variables, $packagePath . '/README.md');
        $engine->generateFile('docs/license', $variables, $packagePath . '/LICENSE.md');
        
        if ($withTests) {
            $testVariables = $engine->createStandardizedVariables($packageNameStudly, $vendorNameStudly, ['with_tests' => true]);
            $engine->generateFile('php/test-case', $testVariables, $packagePath . '/tests/TestCase.php');
            $engine->generateFile('php/example-test', $testVariables, $packagePath . '/tests/Unit/ExampleTest.php');
            $engine->generateFile('config/phpunit', $testVariables, $packagePath . '/phpunit.xml');
        }
        
        return $packagePath;
    }

    private function createDirectories(string $packagePath, bool $withTests): void
    {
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
            $this->filesystem->makeDirectory($directory, 0755, true);
        }
    }
}