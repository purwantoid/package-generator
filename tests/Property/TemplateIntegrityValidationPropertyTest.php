<?php

declare(strict_types=1);

namespace PurwantoId\PackageGenerator\Tests\Property;

use PurwantoId\PackageGenerator\Tests\TestCase;

/**
 * **Feature: stub-template-system, Property 11: Template integrity validation**
 * **Validates: Requirements 5.5**
 */
class TemplateIntegrityValidationPropertyTest extends TestCase
{
    /**
     * Property 11: Template integrity validation
     * For any stub file, the template engine should provide mechanisms to verify the file 
     * contains valid syntax and required structure.
     */
    public function test_template_integrity_validation_property(): void
    {
        // Run this property test 100 times with different inputs
        for ($i = 0; $i < 100; $i++) {
            $this->runTemplateIntegrityValidationProperty();
        }
    }

    private function runTemplateIntegrityValidationProperty(): void
    {
        // Create temporary stubs directory
        $stubsDir = $this->tempDir . '/stubs';
        $this->filesystem->makeDirectory($stubsDir, 0755, true);
        
        // Generate random template content (valid or invalid)
        $isValidTemplate = (bool) random_int(0, 1);
        $stubName = 'test-template-' . uniqid();
        $templateContent = $isValidTemplate 
            ? $this->generateValidTemplate() 
            : $this->generateInvalidTemplate();
        
        // Write stub file
        $stubPath = $stubsDir . '/' . $stubName . '.stub';
        $this->filesystem->put($stubPath, $templateContent);
        
        // Create template engine
        $engine = $this->createStubTemplateEngine($stubsDir);
        
        // Property 1: Template integrity validation should return array of errors
        $validationErrors = $engine->validateTemplateIntegrity($stubName);
        $this->assertIsArray($validationErrors, 'Template integrity validation should return an array');
        
        // Property 2: Valid templates should have no validation errors
        if ($isValidTemplate) {
            $this->assertEmpty(
                $validationErrors,
                'Valid templates should have no validation errors. Errors found: ' . implode(', ', $validationErrors)
            );
        }
        
        // Property 3: Invalid templates should have validation errors
        if (!$isValidTemplate) {
            $this->assertNotEmpty(
                $validationErrors,
                sprintf("Invalid templates should have validation errors. Template: '%s', Errors: ", $templateContent) . implode(', ', $validationErrors)
            );
            
            // Property 4: Error messages should be descriptive
            foreach ($validationErrors as $error) {
                $this->assertIsString($error, 'Each validation error should be a string');
                $this->assertNotEmpty(trim($error), 'Validation errors should not be empty');
                
                // Error should contain line information for syntax errors
                if (str_contains($templateContent, '{{') || str_contains($templateContent, '}}')) {
                    $this->assertMatchesRegularExpression(
                        '/Line \d+:|line \d+/i',
                        $error,
                        'Syntax errors should include line number information'
                    );
                }
            }
        }
        
        // Property 5: Non-existent stub files should return appropriate error
        $nonExistentStub = 'non-existent-' . uniqid();
        $nonExistentErrors = $engine->validateTemplateIntegrity($nonExistentStub);
        
        $this->assertNotEmpty($nonExistentErrors, 'Non-existent stub files should return validation errors');
        $this->assertStringContainsString(
            'does not exist',
            implode(' ', $nonExistentErrors),
            'Error for non-existent stub should mention file does not exist'
        );
        
        // Property 6: Template with specific syntax errors should be detected
        $this->validateSpecificSyntaxErrors($engine, $stubsDir);
        
        // Property 7: Template validation should be consistent
        $firstValidation = $engine->validateTemplateIntegrity($stubName);
        $secondValidation = $engine->validateTemplateIntegrity($stubName);
        
        $this->assertEquals(
            $firstValidation,
            $secondValidation,
            'Template validation should be consistent across multiple calls'
        );
    }

    private function generateValidTemplate(): string
    {
        $validTemplates = [
            // Simple valid template
            '<?php\n\nnamespace {{NAMESPACE}};\n\nclass {{CLASS_NAME}}\n{\n    // Generated class\n}',
            
            // Template with conditional blocks
            '# {{TITLE}}\n\n{{#WITH_TESTS}}\n## Testing\n\nThis package includes tests.\n{{/WITH_TESTS}}\n\nDescription: {{DESCRIPTION}}',
            
            // JSON template
            '{\n    "name": "{{PACKAGE_NAME}}",\n    "version": "{{VERSION}}",\n    "author": "{{AUTHOR}}"\n}',
            
            // Simple text template
            'Hello {{NAME}}, welcome to {{PROJECT}}!\n\nYear: {{CURRENT_YEAR}}',
            
            // Template with multiple variables
            'Package: {{PACKAGE_NAME_KEBAB}}\nClass: {{PACKAGE_NAME_STUDLY}}\nNamespace: {{NAMESPACE}}\nComposer: {{COMPOSER_NAME}}',
            
            // Template with nested conditional
            '{{#WITH_TESTS}}\n<?php\n\nnamespace {{NAMESPACE}}\\Tests;\n\nclass {{CLASS_NAME}}Test\n{\n    // Test class\n}\n{{/WITH_TESTS}}',
        ];
        
        return $validTemplates[array_rand($validTemplates)];
    }

    private function generateInvalidTemplate(): string
    {
        $invalidTemplates = [
            // Unclosed placeholder - clearly invalid
            'Hello {{NAME, welcome!',
            
            // Incomplete closing brace - clearly invalid
            'Class: {{CLASS_NAME}',
            
            // Empty placeholder - clearly invalid
            'Version: {{}}',
            
            // Nested placeholders - clearly invalid
            'Name: {{VENDOR_{{TYPE}}_NAME}}',
            
            // Unmatched conditional blocks - clearly invalid
            '{{#WITH_TESTS}}\nTest content\n{{/WITH_DOCS}}',
            
            // Unclosed conditional block - clearly invalid
            '{{#WITH_TESTS}}\nTest content without closing',
            
            // Invalid variable names - clearly invalid
            'Package: {{package-name}}\nClass: {{123CLASS}}',
            
            // Reserved variable names - clearly invalid
            'Control: {{IF}}\nLoop: {{FOR}}',
            
            // Malformed conditional syntax - clearly invalid
            '{{#}}\nContent\n{{/}}',
            
            // Multiple syntax errors - clearly invalid
            'Hello {{NAME\nPackage: {{PACKAGE}}\nClass: {{CLASS_NAME',
            
            // Incomplete placeholder at end - clearly invalid
            'Final variable: {{INCOMPLETE',
            
            // Mixed valid and invalid - clearly invalid
            'Valid: {{VALID_VAR}}\nInvalid: {{invalid-var}}',
        ];
        
        return $invalidTemplates[array_rand($invalidTemplates)];
    }

    private function validateSpecificSyntaxErrors(\PurwantoId\PackageGenerator\StubTemplateEngine $engine, string $stubsDir): void
    {
        // Test specific error cases
        $errorCases = [
            'unclosed-placeholder' => 'Hello {{NAME without closing',
            'empty-placeholder' => 'Version: {{}}',
            'nested-placeholder' => 'Name: {{VENDOR_{{TYPE}}_NAME}}',
            'unmatched-conditional' => '{{#WITH_TESTS}}\nContent\n{{/WITH_DOCS}}',
            'invalid-variable-name' => 'Package: {{package-name}}',
        ];
        
        foreach ($errorCases as $caseName => $template) {
            $stubName = 'error-case-' . $caseName;
            $stubPath = $stubsDir . '/' . $stubName . '.stub';
            $this->filesystem->put($stubPath, $template);
            
            $errors = $engine->validateTemplateIntegrity($stubName);
            
            $this->assertNotEmpty(
                $errors,
                sprintf('Template with %s should have validation errors', $caseName)
            );
            
            // Verify error message is relevant to the specific error type
            $errorText = implode(' ', $errors);
            switch ($caseName) {
                case 'unclosed-placeholder':
                    $this->assertStringContainsString('Unclosed', $errorText);
                    break;
                case 'empty-placeholder':
                    $this->assertStringContainsString('Empty', $errorText);
                    break;
                case 'nested-placeholder':
                    $this->assertStringContainsString('Nested', $errorText);
                    break;
                case 'unmatched-conditional':
                    $this->assertStringContainsString('Mismatched', $errorText);
                    break;
                case 'invalid-variable-name':
                    $this->assertStringContainsString('Invalid variable name', $errorText);
                    break;
            }
        }
    }
}