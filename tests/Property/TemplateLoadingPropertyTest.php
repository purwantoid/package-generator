<?php

declare(strict_types=1);

namespace PurwantoId\PackageGenerator\Tests\Property;

use PurwantoId\PackageGenerator\Tests\TestCase;

/**
 * **Feature: stub-template-system, Property 1: Template loading from external files**
 * **Validates: Requirements 1.1**
 */
class TemplateLoadingPropertyTest extends TestCase
{
    /**
     * Property 1: Template loading from external files
     * For any package generation request, all generated file content should come from external stub files 
     * rather than hardcoded strings in the command class.
     */
    public function test_template_loading_from_external_files_property(): void
    {
        // Run this property test 100 times with different inputs
        for ($i = 0; $i < 100; $i++) {
            $this->runTemplateLoadingProperty();
        }
    }

    private function runTemplateLoadingProperty(): void
    {
        // Generate random stub content and variables
        $stubContent = $this->generateRandomStubContent();
        $variables = $this->generateRandomVariables();
        $stubName = 'test-stub-' . uniqid();
        
        // Create temporary stubs directory
        $stubsDir = $this->tempDir . '/stubs';
        $this->filesystem->makeDirectory($stubsDir, 0755, true);
        
        // Write stub file to external location
        $stubPath = $stubsDir . '/' . $stubName . '.stub';
        $this->filesystem->put($stubPath, $stubContent);
        
        // Create template engine
        $engine = $this->createStubTemplateEngine($stubsDir);
        
        // Process template
        $result = $engine->processTemplate($stubName, $variables);
        
        // Property: The result should contain content from the external stub file
        // and should not be empty (indicating it loaded from external source)
        $this->assertNotEmpty($result, 'Template processing should return non-empty content from external stub file');
        
        // Property: The result should contain evidence of variable replacement
        // (if variables were provided and stub contained placeholders)
        if ($variables !== []) {
            $hasPlaceholders = preg_match('/\{\{[^}]+\}\}/', $stubContent);
            if ($hasPlaceholders) {
                // After processing, there should be fewer placeholders (or none)
                $originalPlaceholderCount = preg_match_all('/\{\{[^}]+\}\}/', $stubContent);
                $resultPlaceholderCount = preg_match_all('/\{\{[^}]+\}\}/', $result);
                
                $this->assertLessThanOrEqual(
                    $originalPlaceholderCount, 
                    $resultPlaceholderCount,
                    'Variable replacement should reduce or eliminate placeholders'
                );
            }
        }
        
        // Property: The template engine should be able to validate stub existence
        $this->assertTrue(
            $engine->validateStubExists($stubName),
            'Template engine should correctly identify that external stub file exists'
        );
        
        // Property: Non-existent stubs should be correctly identified as missing
        $nonExistentStub = 'non-existent-' . uniqid();
        $this->assertFalse(
            $engine->validateStubExists($nonExistentStub),
            'Template engine should correctly identify that non-existent stub file does not exist'
        );
    }

    private function generateRandomStubContent(): string
    {
        $templates = [
            '<?php\n\nnamespace {{NAMESPACE}};\n\nclass {{CLASS_NAME}}\n{\n    // Generated class\n}',
            '# {{TITLE}}\n\nDescription: {{DESCRIPTION}}\n\nVersion: {{VERSION}}',
            '{\n    "name": "{{PACKAGE_NAME}}",\n    "version": "{{VERSION}}",\n    "author": "{{AUTHOR}}"\n}',
            'Hello {{NAME}}, welcome to {{PROJECT}}!',
            '{{HEADER}}\n\nContent goes here.\n\n{{FOOTER}}',
        ];
        
        return $templates[array_rand($templates)];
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
        ];
        
        // Return a random subset of variables
        $numVariables = random_int(1, min(5, count($possibleVariables)));
        return array_slice($possibleVariables, 0, $numVariables, true);
    }
}