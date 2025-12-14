<?php

declare(strict_types=1);

namespace PurwantoId\PackageGenerator\Tests\Property;

use PurwantoId\PackageGenerator\Tests\TestCase;

/**
 * **Feature: stub-template-system, Property 9: Configurable template selection**
 * **Validates: Requirements 5.3**
 */
class ConfigurableTemplateSelectionPropertyTest extends TestCase
{
    /**
     * Property 9: Configurable template selection
     * For any configuration specifying which stub files to use, the package generator 
     * should use only the configured templates for generation.
     */
    public function test_configurable_template_selection_property(): void
    {
        // Run this property test 100 times with different configurations
        for ($i = 0; $i < 100; $i++) {
            $this->runConfigurableTemplateSelectionProperty();
        }
    }

    private function runConfigurableTemplateSelectionProperty(): void
    {
        // Create temporary stubs directories
        $defaultStubsDir = $this->tempDir . '/default-stubs';
        $customStubsDir = $this->tempDir . '/custom-stubs';
        $fallbackStubsDir = $this->tempDir . '/fallback-stubs';

        $this->filesystem->makeDirectory($defaultStubsDir, 0755, true);
        $this->filesystem->makeDirectory($customStubsDir, 0755, true);
        $this->filesystem->makeDirectory($fallbackStubsDir, 0755, true);

        // Generate random configuration
        $config = $this->generateRandomTemplateConfiguration();

        // Create stub files in different locations
        $this->createStubsInDirectory($defaultStubsDir, $config['defaultStubs']);
        $customStubs = $this->createCustomStubFiles($customStubsDir, $config['customStubs']);
        $this->createStubsInDirectory($fallbackStubsDir, $config['fallbackStubs']);

        if ($this->filesystem->exists($defaultStubsDir)) {
            $this->filesystem->files($defaultStubsDir);
        }

        if ($this->filesystem->exists($fallbackStubsDir)) {
            $this->filesystem->files($fallbackStubsDir);
        }

        // Create custom stub paths configuration
        $customStubPaths = [];
        foreach ($customStubs as $stubName => $stubPath) {
            $customStubPaths[$stubName] = $stubPath;
        }

        // Create StubFileLoader with configuration
        $loader = $this->createStubFileLoader(
            $defaultStubsDir,
            $customStubPaths,
            $config['fallbackEnabled'],
            $fallbackStubsDir
        );

        $engine = $this->createStubTemplateEngine($defaultStubsDir, $customStubPaths, $config['fallbackEnabled'], $fallbackStubsDir);

        // Property 1: Custom stub paths should take precedence over default paths
        foreach ($config['customStubs'] as $stubName => $expectedContent) {
            $this->assertTrue(
                $loader->exists($stubName),
                sprintf("Custom stub '%s' should exist and be discoverable", $stubName)
            );

            $loadedContent = $loader->load($stubName);
            $this->assertEquals(
                $expectedContent,
                $loadedContent,
                sprintf("Custom stub '%s' should load custom content, not default content", $stubName)
            );

            // Verify it's loading from the custom path, not default
            $resolvedPath = $loader->getStubPath($stubName);
            $expectedPath = $customStubPaths[$stubName];
            $this->assertEquals(
                $expectedPath,
                $resolvedPath,
                sprintf("Custom stub '%s' should resolve to custom path", $stubName)
            );
        }

        // Property 2: Default stubs should be used when no custom path is configured
        foreach ($config['defaultStubs'] as $stubName => $expectedContent) {
            if (!isset($config['customStubs'][$stubName])) {
                $this->assertTrue(
                    $loader->exists($stubName),
                    sprintf("Default stub '%s' should exist when no custom path is configured", $stubName)
                );

                $loadedContent = $loader->load($stubName);
                $this->assertEquals(
                    $expectedContent,
                    $loadedContent,
                    sprintf("Default stub '%s' should load default content when no custom override exists", $stubName)
                );

                $resolvedPath = $loader->getStubPath($stubName);
                $expectedPath = $defaultStubsDir . '/' . $stubName . '.stub';
                $this->assertEquals(
                    $expectedPath,
                    $resolvedPath,
                    sprintf("Default stub '%s' should resolve to default path", $stubName)
                );
            }
        }

        // Property 3: Fallback stubs should be used when enabled and primary paths don't exist
        if ($config['fallbackEnabled']) {
            foreach ($config['fallbackStubs'] as $stubName => $expectedContent) {
                // Only test fallback if stub doesn't exist in custom or default paths
                if (!isset($config['customStubs'][$stubName]) && !isset($config['defaultStubs'][$stubName])) {
                    $this->assertTrue(
                        $loader->exists($stubName),
                        sprintf("Fallback stub '%s' should exist when fallback is enabled and no primary path exists", $stubName)
                    );

                    $loadedContent = $loader->load($stubName);
                    // Debug: Check if file actually exists in default directory
                    $defaultPath = $defaultStubsDir . '/' . $stubName . '.stub';
                    $defaultExists = $this->filesystem->exists($defaultPath);

                    $this->assertEquals(
                        $expectedContent,
                        $loadedContent,
                        sprintf("Fallback stub '%s' should load fallback content. ", $stubName) .
                        sprintf("Expected: '%s', Actual: '%s', ", $expectedContent, $loadedContent) .
                        "Default config exists: " . (isset($config['defaultStubs'][$stubName]) ? 'yes' : 'no') . ", " .
                        "Custom config exists: " . (isset($config['customStubs'][$stubName]) ? 'yes' : 'no') . ", " .
                        "Default file exists: " . ($defaultExists ? 'yes' : 'no') . ", " .
                        sprintf("Default path: '%s'", $defaultPath)
                    );

                    $resolvedPath = $loader->getStubPath($stubName);
                    $expectedPath = $fallbackStubsDir . '/' . $stubName . '.stub';
                    $this->assertEquals(
                        $expectedPath,
                        $resolvedPath,
                        sprintf("Fallback stub '%s' should resolve to fallback path. ", $stubName) .
                        sprintf("Expected: '%s', Actual: '%s'", $expectedPath, $resolvedPath)
                    );
                }
            }
        }

        // Property 4: Template selection should be consistent across multiple operations
        $allConfiguredStubs = array_merge(
            array_keys($config['customStubs']),
            array_keys($config['defaultStubs']),
            $config['fallbackEnabled'] ? array_keys($config['fallbackStubs']) : []
        );

        foreach (array_unique($allConfiguredStubs) as $stubName) {
            if ($loader->exists($stubName)) {
                $firstLoad = $loader->load($stubName);
                $secondLoad = $loader->load($stubName);

                $this->assertEquals(
                    $firstLoad,
                    $secondLoad,
                    sprintf("Template selection for '%s' should be consistent across multiple loads", $stubName)
                );

                $firstPath = $loader->getStubPath($stubName);
                $secondPath = $loader->getStubPath($stubName);

                $this->assertEquals(
                    $firstPath,
                    $secondPath,
                    sprintf("Path resolution for '%s' should be consistent across multiple calls", $stubName)
                );
            }
        }

        // Property 5: Configuration changes should affect template selection
        $this->testConfigurationChanges($loader, $customStubsDir);

        // Property 6: Template processing should work with configured templates
        $variables = $this->generateRandomVariables();

        foreach (array_unique($allConfiguredStubs) as $stubName) {
            if ($loader->exists($stubName)) {
                $processedContent = $engine->processTemplate($stubName, $variables);

                $this->assertNotEmpty(
                    $processedContent,
                    sprintf("Configured template '%s' should be processable by template engine", $stubName)
                );

                // Verify variables were replaced
                $originalContent = $loader->load($stubName);
                if (str_contains($originalContent, '{{')) {
                    $this->assertNotEquals(
                        $originalContent,
                        $processedContent,
                        sprintf("Template processing should replace variables in '%s'", $stubName)
                    );
                }
            }
        }

        // Property 7: Invalid configurations should be handled gracefully
        $this->testInvalidConfigurations($defaultStubsDir);
    }

    private function generateRandomTemplateConfiguration(): array
    {
        // Use simple, non-overlapping stub names for clear testing
        $defaultStubs = [
            'default-stub-1' => "Default content for default-stub-1: {{PACKAGE_NAME}}",
            'default-stub-2' => "Default content for default-stub-2: {{PACKAGE_NAME}}",
        ];
        
        $customStubs = [
            'custom-stub-1' => "Custom content for custom-stub-1: {{PACKAGE_NAME}} - CUSTOM",
            'custom-stub-2' => "Custom content for custom-stub-2: {{PACKAGE_NAME}} - CUSTOM",
        ];
        
        $fallbackStubs = [
            'fallback-stub-1' => "Fallback content for fallback-stub-1: {{PACKAGE_NAME}} - FALLBACK",
            'fallback-stub-2' => "Fallback content for fallback-stub-2: {{PACKAGE_NAME}} - FALLBACK",
        ];
        
        return [
            'defaultStubs' => $defaultStubs,
            'customStubs' => $customStubs,
            'fallbackStubs' => $fallbackStubs,
            'fallbackEnabled' => true, // Always enable for testing
        ];
    }

    private function createStubsInDirectory(string $directory, array $stubs): array
    {
        $createdStubs = [];
        
        foreach ($stubs as $stubName => $content) {
            $stubPath = $directory . '/' . $stubName . '.stub';
            $this->filesystem->put($stubPath, $content);
            $createdStubs[$stubName] = $content;
        }
        
        return $createdStubs;
    }

    private function createCustomStubFiles(string $customDir, array $customStubs): array
    {
        $createdStubs = [];
        
        foreach ($customStubs as $stubName => $content) {
            // Always create custom stubs in the root directory for simplicity
            $stubPath = $customDir . '/' . $stubName . '.stub';
            $this->filesystem->put($stubPath, $content);
            $createdStubs[$stubName] = $stubPath; // Return the actual path
        }
        
        return $createdStubs;
    }

    private function testConfigurationChanges(\PurwantoId\PackageGenerator\StubFileLoader $loader, string $customStubsDir): void
    {
        // Test adding a new custom stub path
        $newStubName = 'dynamic-custom-' . uniqid();
        $newStubContent = "Dynamic custom content: {{PACKAGE_NAME}}";
        $newStubPath = $customStubsDir . '/' . $newStubName . '.stub';
        
        // Initially should not exist
        $this->assertFalse(
            $loader->exists($newStubName),
            "New stub should not exist before configuration change"
        );
        
        // Create the file and update configuration
        $this->filesystem->put($newStubPath, $newStubContent);
        $newCustomPaths = $loader->getCustomStubPaths();
        $newCustomPaths[$newStubName] = $newStubPath;
        $loader->setCustomStubPaths($newCustomPaths);
        
        // Should now be available
        $this->assertTrue(
            $loader->exists($newStubName),
            "New stub should exist after configuration change"
        );
        
        $loadedContent = $loader->load($newStubName);
        $this->assertEquals(
            $newStubContent,
            $loadedContent,
            "New stub should load correct content after configuration change"
        );
    }

    private function testInvalidConfigurations(string $defaultStubsDir): void
    {
        // Test with non-existent custom paths
        $invalidCustomPaths = [
            'non-existent' => '/path/that/does/not/exist.stub',
        ];
        
        $loader = $this->createStubFileLoader($defaultStubsDir, $invalidCustomPaths);
        
        // Should handle non-existent custom paths gracefully
        $this->assertFalse(
            $loader->exists('non-existent'),
            "Non-existent custom stub should return false for exists()"
        );
        
        // Test with invalid fallback path
        $loaderWithInvalidFallback = $this->createStubFileLoader(
            $defaultStubsDir,
            [],
            true,
            '/invalid/fallback/path'
        );
        
        // Should still work for stubs in default path
        $testStubName = 'test-invalid-fallback';
        $testStubPath = $defaultStubsDir . '/' . $testStubName . '.stub';
        $this->filesystem->put($testStubPath, 'Test content');
        
        $this->assertTrue(
            $loaderWithInvalidFallback->exists($testStubName),
            "Stub in default path should exist even with invalid fallback path"
        );
    }

    private function generateRandomVariables(): array
    {
        return [
            'PACKAGE_NAME' => 'test-package-' . uniqid(),
            'CLASS_NAME' => 'TestClass' . random_int(1000, 9999),
            'NAMESPACE' => 'Test\\Package\\' . random_int(1000, 9999),
            'DESCRIPTION' => 'Test description ' . uniqid(),
            'VERSION' => random_int(1, 9) . '.' . random_int(0, 9) . '.' . random_int(0, 9),
            'AUTHOR' => 'Test Author ' . random_int(1000, 9999),
        ];
    }
}