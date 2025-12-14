<?php

declare(strict_types=1);

namespace PurwantoId\PackageGenerator\Tests\Property;

use Illuminate\Filesystem\Filesystem;
use PurwantoId\PackageGenerator\StubFileLoader;
use PurwantoId\PackageGenerator\Tests\TestCase;

/**
 * **Feature: stub-template-system, Property 6: Configurable path resolution**
 * 
 * Property: For any configured stub base directory, the template engine should 
 * correctly locate and load all stub files using relative paths from that directory
 * 
 * **Validates: Requirements 4.3**
 */
class ConfigurablePathResolutionPropertyTest extends TestCase
{
    private string $testTempDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->testTempDir = sys_get_temp_dir() . '/stub_loader_test_' . uniqid();
        $this->filesystem->makeDirectory($this->testTempDir, 0755, true);
    }

    protected function tearDown(): void
    {
        if ($this->filesystem->exists($this->testTempDir)) {
            $this->filesystem->deleteDirectory($this->testTempDir);
        }

        parent::tearDown();
    }

    /**
     * Property: Configurable path resolution works for any valid directory structure
     * 
     * For any configured stub base directory, the template engine should correctly
     * locate and load all stub files using relative paths from that directory.
     */
    public function test_configurable_path_resolution_property(): void
    {
        // Run the property test multiple times with different configurations
        for ($i = 0; $i < 100; $i++) {
            $this->runSinglePropertyTest();
        }
    }

    private function runSinglePropertyTest(): void
    {
        // Generate random directory structure and stub files
        $testData = $this->generateRandomStubStructure();
        
        // Create the directory structure and files
        $this->createTestStructure($testData);
        
        // Create StubFileLoader with the configured path
        $loader = new StubFileLoader(
            $this->filesystem,
            $testData['basePath'],
            $testData['customPaths'],
            $testData['fallbackEnabled'],
            $testData['fallbackPath']
        );
        
        // Test that all expected stub files can be resolved correctly
        foreach ($testData['expectedStubs'] as $stubName => $expectedPath) {
            $resolvedPath = $loader->getStubPath($stubName);
            
            // The resolved path should match the expected path
            $this->assertEquals(
                $expectedPath,
                $resolvedPath,
                sprintf("Stub '%s' should resolve to '%s' but got '%s'", $stubName, $expectedPath, $resolvedPath)
            );
            
            // The stub should exist and be loadable
            $this->assertTrue(
                $loader->exists($stubName),
                sprintf("Stub '%s' should exist at resolved path '%s'", $stubName, $resolvedPath)
            );
            
            // The content should be loadable
            $content = $loader->load($stubName);
            $this->assertNotEmpty(
                $content,
                sprintf("Stub '%s' should have non-empty content", $stubName)
            );
            
            // The content should match what we wrote to the file
            $expectedContent = $this->filesystem->get($expectedPath);
            $this->assertEquals(
                $expectedContent,
                $content,
                sprintf("Loaded content for '%s' should match file content", $stubName)
            );
        }
    }

    private function generateRandomStubStructure(): array
    {
        $testId = uniqid();
        
        // Create random base path
        $basePath = $this->testTempDir . '/base_' . $testId;
        
        // Create random fallback path (sometimes)
        $fallbackPath = null;
        $fallbackEnabled = random_int(0, 1) === 1;
        if ($fallbackEnabled) {
            $fallbackPath = $this->testTempDir . '/fallback_' . $testId;
        }
        
        // Generate random stub files
        $stubNames = $this->generateRandomStubNames();
        $customPaths = [];
        $expectedStubs = [];
        
        foreach ($stubNames as $stubName) {
            $useCustomPath = random_int(0, 2) === 0; // 33% chance of custom path
            $useFallback = $fallbackEnabled && random_int(0, 3) === 0; // 25% chance if fallback enabled
            
            if ($useCustomPath) {
                // Use custom path
                $customPath = $this->testTempDir . '/custom_' . $testId . '/' . $stubName . '.stub';
                $customPaths[$stubName] = $customPath;
                $expectedStubs[$stubName] = $customPath;
            } elseif ($useFallback) {
                // Use fallback path (don't create in base path)
                $fallbackFilePath = $fallbackPath . '/' . $stubName . '.stub';
                $expectedStubs[$stubName] = $fallbackFilePath;
            } else {
                // Use base path
                $baseFilePath = $basePath . '/' . $stubName . '.stub';
                $expectedStubs[$stubName] = $baseFilePath;
            }
        }
        
        return [
            'basePath' => $basePath,
            'fallbackPath' => $fallbackPath,
            'fallbackEnabled' => $fallbackEnabled,
            'customPaths' => $customPaths,
            'stubNames' => $stubNames,
            'expectedStubs' => $expectedStubs,
        ];
    }

    private function generateRandomStubNames(): array
    {
        $possibleNames = [
            'service-provider',
            'main-class',
            'composer.json',
            'config',
            'readme',
            'license',
            'test-case',
            'example-test',
            'phpunit',
            'php/controller',
            'php/model',
            'config/app',
            'docs/installation',
        ];
        
        // Select 2-6 random stub names
        $count = random_int(2, 6);
        $selected = array_rand($possibleNames, $count);
        
        if (!is_array($selected)) {
            $selected = [$selected];
        }
        
        return array_map(fn(int $index): string => $possibleNames[$index], $selected);
    }

    private function createTestStructure(array $testData): void
    {
        // Create base directory
        $this->filesystem->makeDirectory($testData['basePath'], 0755, true);
        
        // Create fallback directory if needed
        if ($testData['fallbackPath']) {
            $this->filesystem->makeDirectory($testData['fallbackPath'], 0755, true);
        }
        
        // Create stub files
        foreach ($testData['expectedStubs'] as $stubName => $filePath) {
            // Ensure directory exists
            $directory = dirname((string) $filePath);
            if (!$this->filesystem->exists($directory)) {
                $this->filesystem->makeDirectory($directory, 0755, true);
            }
            
            // Create file with unique content
            $content = sprintf('Stub content for %s - ', $stubName) . uniqid();
            $this->filesystem->put($filePath, $content);
        }
    }
}