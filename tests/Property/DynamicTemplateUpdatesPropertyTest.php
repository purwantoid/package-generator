<?php

declare(strict_types=1);

namespace PurwantoId\PackageGenerator\Tests\Property;

use PurwantoId\PackageGenerator\Tests\TestCase;

/**
 * **Feature: stub-template-system, Property 2: Dynamic template updates**
 * **Validates: Requirements 1.2**
 */
class DynamicTemplateUpdatesPropertyTest extends TestCase
{
    /**
     * Property 2: Dynamic template updates
     * For any stub file modification, subsequent package generation should reflect the updated 
     * template content without requiring code changes.
     */
    public function test_dynamic_template_updates_property(): void
    {
        // Run this property test 100 times with different inputs
        for ($i = 0; $i < 100; $i++) {
            $this->runDynamicTemplateUpdatesProperty();
        }
    }

    private function runDynamicTemplateUpdatesProperty(): void
    {
        // Generate random stub content and variables
        $originalContent = $this->generateRandomStubContent();
        $modifiedContent = $this->generateModifiedStubContent($originalContent);
        $variables = $this->generateRandomVariables();
        $stubName = 'dynamic-test-stub-' . uniqid();
        
        // Create temporary stubs directory
        $stubsDir = $this->tempDir . '/stubs';
        if (!$this->filesystem->exists($stubsDir)) {
            $this->filesystem->makeDirectory($stubsDir, 0755, true);
        }
        
        // Write original stub file
        $stubPath = $stubsDir . '/' . $stubName . '.stub';
        $this->filesystem->put($stubPath, $originalContent);
        
        // Create template engine (this simulates the system being initialized)
        $engine = $this->createStubTemplateEngine($stubsDir);
        
        // Process template with original content
        $originalResult = $engine->processTemplate($stubName, $variables);
        
        // Property: Original processing should work
        $this->assertNotEmpty($originalResult, 'Original template processing should return content');
        
        // Modify the stub file (simulating external modification)
        $this->filesystem->put($stubPath, $modifiedContent);
        
        // Create a new template engine instance (simulating a fresh request)
        // This is important because we want to test that the system picks up changes
        // without requiring code changes or system restarts
        $newEngine = $this->createStubTemplateEngine($stubsDir);
        
        // Process template again with modified content
        $modifiedResult = $newEngine->processTemplate($stubName, $variables);
        
        // Property: Modified processing should work
        $this->assertNotEmpty($modifiedResult, 'Modified template processing should return content');
        
        // Property: Results should be different when content is different
        if ($originalContent !== $modifiedContent) {
            $this->assertNotEquals(
                $originalResult,
                $modifiedResult,
                'Processing should reflect updated template content when stub file is modified'
            );
        }
        
        // Property: The modified result should contain evidence of the new content
        $this->assertTemplateContentReflected($modifiedContent, $modifiedResult, $variables);
        
        // Property: The system should not require any code changes to pick up the modification
        // This is verified by the fact that we can create a new engine instance and it works
        $anotherEngine = $this->createStubTemplateEngine($stubsDir);
        $anotherResult = $anotherEngine->processTemplate($stubName, $variables);
        
        $this->assertEquals(
            $modifiedResult,
            $anotherResult,
            'Multiple engine instances should consistently use the updated template content'
        );
        
        // Property: Validation should still work correctly after modification
        $this->assertTrue(
            $newEngine->validateStubExists($stubName),
            'Template validation should work correctly after stub file modification'
        );
    }

    private function generateRandomStubContent(): string
    {
        $templates = [
            '<?php\n\nnamespace {{NAMESPACE}};\n\nclass {{CLASS_NAME}}\n{\n    // Original implementation\n    public function original() {}\n}',
            '# {{TITLE}} - Original\n\nOriginal description: {{DESCRIPTION}}\n\nVersion: {{VERSION}}',
            '{\n    "name": "{{PACKAGE_NAME}}",\n    "version": "{{VERSION}}",\n    "description": "Original package"\n}',
            'Original: Hello {{NAME}}, welcome to {{PROJECT}}!',
            '{{HEADER}}\n\nOriginal content goes here.\n\n{{FOOTER}}',
            'Config:\n  original_setting: {{SETTING}}\n  original_value: true',
        ];
        
        return $templates[array_rand($templates)];
    }

    private function generateModifiedStubContent(string $originalContent): string
    {
        // Create a modified version of the original content
        $modifications = [
            // Add new content
            fn(string $content): string => $content . "\n// Modified content added",
            
            // Replace "Original" with "Modified"
            fn($content): string|array => str_replace('Original', 'Modified', $content),
            fn($content): string|array => str_replace('original', 'modified', $content),
            
            // Add new variables
            fn(string $content): string => $content . "\nNew field: {{NEW_VARIABLE}}",
            
            // Change structure
            function(string $content): string { 
                if (str_contains($content, 'class {{CLASS_NAME}}')) {
                    return str_replace(
                        'public function original() {}',
                        'public function modified() {}\n    public function additional() {}',
                        $content
                    );
                }

                return $content . "\nAdditional: {{EXTRA}}";
            },
        ];
        
        $modification = $modifications[array_rand($modifications)];
        return $modification($originalContent);
    }

    private function generateRandomVariables(): array
    {
        $possibleVariables = [
            'NAMESPACE' => 'App\\Test\\' . ucfirst(uniqid()),
            'CLASS_NAME' => ucfirst(uniqid()) . 'Class',
            'TITLE' => 'Test Title ' . random_int(1, 1000),
            'DESCRIPTION' => 'Test description for ' . uniqid(),
            'VERSION' => random_int(1, 9) . '.' . random_int(0, 9) . '.' . random_int(0, 9),
            'PACKAGE_NAME' => 'test-package-' . uniqid(),
            'AUTHOR' => 'Test Author ' . random_int(1, 100),
            'NAME' => 'TestUser' . random_int(1, 1000),
            'PROJECT' => 'TestProject' . random_int(1, 100),
            'HEADER' => 'Header Content ' . uniqid(),
            'FOOTER' => 'Footer Content ' . uniqid(),
            'SETTING' => 'setting_' . uniqid(),
            'NEW_VARIABLE' => 'new_value_' . uniqid(),
            'EXTRA' => 'extra_content_' . uniqid(),
        ];
        
        // Return a random subset of variables
        $numVariables = random_int(3, min(8, count($possibleVariables)));
        return array_slice($possibleVariables, 0, $numVariables, true);
    }

    private function assertTemplateContentReflected(string $templateContent, string $processedResult, array $variables): void
    {
        // Process the template content manually to see what we expect
        $expectedContent = $templateContent;
        foreach ($variables as $key => $value) {
            $expectedContent = str_replace('{{' . $key . '}}', (string) $value, $expectedContent);
        }
        
        // The processed result should match our expected content
        // (accounting for any variables that weren't provided)
        $this->assertEquals(
            $expectedContent,
            $processedResult,
            'Processed result should reflect the current template content with variables replaced'
        );
    }
}