<?php

declare(strict_types=1);

namespace PurwantoId\PackageGenerator\Tests\Property;

use PurwantoId\PackageGenerator\Tests\TestCase;

/**
 * **Feature: stub-template-system, Property 8: Extensibility through discovery**
 * **Validates: Requirements 5.1, 5.2**
 */
class ExtensibilityThroughDiscoveryPropertyTest extends TestCase
{
    /**
     * Property 8: Extensibility through discovery
     * For any new stub file added to the template repository, the system should 
     * automatically discover and make it available for use without code modifications.
     */
    public function test_extensibility_through_discovery_property(): void
    {
        // Run this property test 100 times with different inputs
        for ($i = 0; $i < 100; $i++) {
            $this->runExtensibilityThroughDiscoveryProperty();
        }
    }

    private function runExtensibilityThroughDiscoveryProperty(): void
    {
        // Create temporary stubs directory
        $stubsDir = $this->tempDir . '/stubs';
        $this->filesystem->makeDirectory($stubsDir, 0755, true);
        
        // Create initial set of stub files
        $initialStubs = $this->generateRandomStubFiles($stubsDir, random_int(2, 5));
        
        // Create template engine and loader
        $engine = $this->createStubTemplateEngine($stubsDir);
        $loader = $this->createStubFileLoader($stubsDir);
        
        // Property 1: Initially created stubs should be discoverable
        foreach ($initialStubs as $stubName => $content) {
            $this->assertTrue(
                $loader->exists($stubName),
                sprintf("Initially created stub '%s' should be discoverable", $stubName)
            );
            
            $this->assertTrue(
                $engine->validateStubExists($stubName),
                sprintf("Initially created stub '%s' should be validated as existing", $stubName)
            );
        }
        
        // Property 2: Adding new stub files should make them automatically discoverable
        $newStubs = $this->generateRandomStubFiles($stubsDir, random_int(1, 3), 'new-');
        
        foreach ($newStubs as $stubName => $content) {
            // Property 2a: New stub should be immediately discoverable without code changes
            $this->assertTrue(
                $loader->exists($stubName),
                sprintf("Newly added stub '%s' should be automatically discoverable", $stubName)
            );
            
            // Property 2b: New stub should be loadable
            $loadedContent = $loader->load($stubName);
            $this->assertEquals(
                $content,
                $loadedContent,
                sprintf("Newly added stub '%s' should be loadable with correct content", $stubName)
            );
            
            // Property 2c: New stub should be processable by template engine
            $variables = $this->generateRandomVariables();
            $processedContent = $engine->processTemplate($stubName, $variables);
            $this->assertNotEmpty(
                $processedContent,
                sprintf("Newly added stub '%s' should be processable by template engine", $stubName)
            );
        }
        
        // Property 3: Adding stubs in subdirectories should also be discoverable
        $this->createSubdirectoryStubs($stubsDir);
        $subdirStubs = [
            'php/custom-php',
            'config/custom-config',
            'docs/custom-docs',
        ];
        
        foreach ($subdirStubs as $stubName) {
            $this->assertTrue(
                $loader->exists($stubName),
                sprintf("Stub in subdirectory '%s' should be discoverable", $stubName)
            );
            
            $content = $loader->load($stubName);
            $this->assertNotEmpty(
                $content,
                sprintf("Stub in subdirectory '%s' should have loadable content", $stubName)
            );
        }
        
        // Property 4: Discovery should work with different file extensions
        $this->createStubsWithDifferentExtensions($stubsDir);
        
        // Only .stub files should be discoverable
        $this->assertTrue(
            $loader->exists('valid-stub'),
            "File with .stub extension should be discoverable"
        );
        
        $this->assertFalse(
            $loader->exists('invalid-txt'),
            "File with .txt extension should not be discoverable as stub"
        );
        
        // Property 5: Discovery should handle file system changes dynamically
        $dynamicStubName = 'dynamic-' . uniqid();
        $dynamicStubPath = $stubsDir . '/' . $dynamicStubName . '.stub';
        $dynamicContent = 'Dynamic content: {{PACKAGE_NAME}}';
        
        // Initially should not exist
        $this->assertFalse(
            $loader->exists($dynamicStubName),
            "Dynamic stub should not exist before creation"
        );
        
        // Create the file
        $this->filesystem->put($dynamicStubPath, $dynamicContent);
        
        // Should now be discoverable
        $this->assertTrue(
            $loader->exists($dynamicStubName),
            "Dynamic stub should be discoverable after creation"
        );
        
        // Should be loadable with correct content
        $loadedDynamicContent = $loader->load($dynamicStubName);
        $this->assertEquals(
            $dynamicContent,
            $loadedDynamicContent,
            "Dynamic stub should be loadable with correct content"
        );
        
        // Property 6: Discovery should maintain consistency across multiple calls
        $allStubs = array_merge(
            array_keys($initialStubs),
            array_keys($newStubs),
            $subdirStubs,
            ['valid-stub', $dynamicStubName]
        );
        
        foreach ($allStubs as $stubName) {
            $firstCheck = $loader->exists($stubName);
            $secondCheck = $loader->exists($stubName);
            
            $this->assertEquals(
                $firstCheck,
                $secondCheck,
                sprintf("Discovery results for '%s' should be consistent across multiple calls", $stubName)
            );
        }
        
        // Property 7: Discovery should work with custom template selection
        $customStubs = $this->generateCustomTemplateStubs($stubsDir);
        
        foreach (array_keys($customStubs) as $stubName) {
            $this->assertTrue(
                $loader->exists($stubName),
                sprintf("Custom template stub '%s' should be discoverable", $stubName)
            );
            
            // Should be usable for template processing
            $variables = $this->generateRandomVariables();
            $processed = $engine->processTemplate($stubName, $variables);
            $this->assertNotEmpty(
                $processed,
                sprintf("Custom template stub '%s' should be processable", $stubName)
            );
        }
    }

    private function generateRandomStubFiles(string $stubsDir, int $count, string $prefix = ''): array
    {
        $stubs = [];
        $templates = [
            '<?php\n\nnamespace {{NAMESPACE}};\n\nclass {{CLASS_NAME}}\n{\n    // {{DESCRIPTION}}\n}',
            '# {{TITLE}}\n\n{{DESCRIPTION}}\n\n## Usage\n\n{{USAGE_EXAMPLE}}',
            '{\n    "name": "{{PACKAGE_NAME}}",\n    "description": "{{DESCRIPTION}}"\n}',
            'Config for {{PACKAGE_NAME}}\n\nValue: {{CONFIG_VALUE}}',
            'Route: {{ROUTE_NAME}}\nController: {{CONTROLLER_NAME}}',
        ];
        
        for ($i = 0; $i < $count; $i++) {
            $stubName = $prefix . 'stub-' . uniqid();
            $content = $templates[array_rand($templates)];
            
            $stubPath = $stubsDir . '/' . $stubName . '.stub';
            $this->filesystem->put($stubPath, $content);
            
            $stubs[$stubName] = $content;
        }
        
        return $stubs;
    }

    private function createSubdirectoryStubs(string $stubsDir): void
    {
        $subdirs = ['php', 'config', 'docs'];
        
        foreach ($subdirs as $subdir) {
            $subdirPath = $stubsDir . '/' . $subdir;
            $this->filesystem->makeDirectory($subdirPath, 0755, true);
            
            $stubContent = sprintf('Content for %s: {{PACKAGE_NAME}}', $subdir);
            $stubPath = $subdirPath . '/custom-' . $subdir . '.stub';
            $this->filesystem->put($stubPath, $stubContent);
        }
    }

    private function createStubsWithDifferentExtensions(string $stubsDir): void
    {
        // Valid stub file
        $this->filesystem->put(
            $stubsDir . '/valid-stub.stub',
            'Valid stub content: {{PACKAGE_NAME}}'
        );
        
        // Invalid extensions (should not be discoverable as stubs)
        $this->filesystem->put(
            $stubsDir . '/invalid-txt.txt',
            'Text file content'
        );
        
        $this->filesystem->put(
            $stubsDir . '/invalid-php.php',
            '<?php // PHP file'
        );
    }

    private function generateCustomTemplateStubs(string $stubsDir): array
    {
        $customStubs = [];
        $customTypes = [
            'middleware' => '<?php\n\nnamespace {{NAMESPACE}}\\Middleware;\n\nclass {{CLASS_NAME}}Middleware\n{\n    // Custom middleware\n}',
            'migration' => '<?php\n\nuse Illuminate\\Database\\Migrations\\Migration;\n\nclass Create{{TABLE_NAME}}Table extends Migration\n{\n    // Migration for {{PACKAGE_NAME}}\n}',
            'seeder' => '<?php\n\nnamespace {{NAMESPACE}}\\Seeders;\n\nclass {{CLASS_NAME}}Seeder\n{\n    // Seeder for {{PACKAGE_NAME}}\n}',
        ];
        
        foreach ($customTypes as $type => $template) {
            $stubName = 'custom-' . $type;
            $stubPath = $stubsDir . '/' . $stubName . '.stub';
            $this->filesystem->put($stubPath, $template);
            
            $customStubs[$stubName] = $template;
        }
        
        return $customStubs;
    }

    private function generateRandomVariables(): array
    {
        return [
            'PACKAGE_NAME' => 'test-package-' . uniqid(),
            'CLASS_NAME' => 'TestClass' . random_int(1000, 9999),
            'NAMESPACE' => 'Test\\Package\\' . random_int(1000, 9999),
            'DESCRIPTION' => 'Test description ' . uniqid(),
            'TITLE' => 'Test Title ' . random_int(1000, 9999),
            'USAGE_EXAMPLE' => 'Example usage code',
            'CONFIG_VALUE' => 'config-' . uniqid(),
            'ROUTE_NAME' => 'test.route.' . random_int(1000, 9999),
            'CONTROLLER_NAME' => 'TestController' . random_int(1000, 9999),
            'TABLE_NAME' => 'test_table_' . random_int(1000, 9999),
        ];
    }
}