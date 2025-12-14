<?php

declare(strict_types=1);

namespace PurwantoId\PackageGenerator\Tests\Property;

use PurwantoId\PackageGenerator\Tests\TestCase;
use RuntimeException;

/**
 * **Feature: stub-template-system, Property 7: Required file validation**
 * **Validates: Requirements 4.5**
 */
class RequiredFileValidationPropertyTest extends TestCase
{
    /**
     * Property 7: Required file validation
     * For any package generation attempt, the system should validate that all required stub files 
     * are present before processing.
     */
    public function test_required_file_validation_property(): void
    {
        // Run this property test 100 times with different inputs
        for ($i = 0; $i < 100; $i++) {
            $this->runRequiredFileValidationProperty();
        }
    }

    private function runRequiredFileValidationProperty(): void
    {
        // Generate random set of required stub files
        $allPossibleStubs = $this->generatePossibleStubNames();
        $requiredStubs = $this->selectRandomSubset($allPossibleStubs, random_int(1, min(5, count($allPossibleStubs))));
        
        // Create temporary stubs directory
        $stubsDir = $this->tempDir . '/stubs';
        $this->filesystem->makeDirectory($stubsDir, 0755, true);
        
        // Randomly decide which stubs to actually create (some will be missing)
        $existingStubs = $this->selectRandomSubset($requiredStubs, random_int(0, count($requiredStubs)));
        $missingStubs = array_diff($requiredStubs, $existingStubs);
        
        // Create the existing stub files
        foreach ($existingStubs as $stubName) {
            $stubPath = $stubsDir . '/' . $stubName . '.stub';
            
            // Ensure directory exists for subdirectory stubs
            $directory = dirname($stubPath);
            if (!$this->filesystem->exists($directory)) {
                $this->filesystem->makeDirectory($directory, 0755, true);
            }
            
            $this->filesystem->put($stubPath, $this->generateRandomStubContent());
        }
        
        // Create template engine
        $engine = $this->createStubTemplateEngine($stubsDir);
        
        // Property 1: If all required stubs exist, validation should pass
        if ($missingStubs === []) {
            try {
                $engine->validateRequiredStubs($requiredStubs);
                $this->assertTrue(true, 'Validation should pass when all required stubs exist');
            } catch (RuntimeException $e) {
                $this->fail("Validation should not throw exception when all required stubs exist. Error: " . $e->getMessage());
            }
        }
        
        // Property 2: If any required stubs are missing, validation should fail with informative error
        if ($missingStubs !== []) {
            $exceptionThrown = false;
            $exceptionMessage = '';
            
            try {
                $engine->validateRequiredStubs($requiredStubs);
            } catch (RuntimeException $e) {
                $exceptionThrown = true;
                $exceptionMessage = $e->getMessage();
            }
            
            $this->assertTrue(
                $exceptionThrown,
                'Validation should throw RuntimeException when required stubs are missing'
            );
            
            // Property 3: Error message should mention all missing stub files
            foreach ($missingStubs as $missingStub) {
                $this->assertStringContainsString(
                    $missingStub,
                    $exceptionMessage,
                    'Error message should mention missing stub file: ' . $missingStub
                );
            }
            
            // Property 4: Error message should be informative and helpful
            $this->assertStringContainsString(
                'Missing required stub files',
                $exceptionMessage,
                'Error message should clearly indicate missing stub files'
            );
        }
        
        // Property 5: Individual stub existence validation should be accurate
        foreach ($requiredStubs as $stubName) {
            $shouldExist = in_array($stubName, $existingStubs);
            $actuallyExists = $engine->validateStubExists($stubName);
            
            $this->assertEquals(
                $shouldExist,
                $actuallyExists,
                'Stub existence validation should be accurate for ' . $stubName
            );
        }
        
        // Property 6: Validation should handle empty required stubs list gracefully
        try {
            $engine->validateRequiredStubs([]);
            $this->assertTrue(true, 'Empty required stubs list should not cause errors');
        } catch (\Exception $exception) {
            $this->fail("Empty required stubs list should not cause errors. Error: " . $exception->getMessage());
        }
        
        // Property 7: Validation should handle duplicate stub names correctly
        $duplicatedStubs = array_merge($requiredStubs, $requiredStubs);
        if ($missingStubs !== []) {
            $this->expectException(RuntimeException::class);
            $engine->validateRequiredStubs($duplicatedStubs);
        } else {
            try {
                $engine->validateRequiredStubs($duplicatedStubs);
                $this->assertTrue(true, 'Duplicate stub names should be handled gracefully when all exist');
            } catch (RuntimeException $e) {
                $this->fail("Duplicate stub names should be handled gracefully when all exist. Error: " . $e->getMessage());
            }
        }
    }

    private function generatePossibleStubNames(): array
    {
        return [
            'php/service-provider',
            'php/main-class',
            'php/test-case',
            'config/config',
            'config/phpunit',
            'composer/composer.json',
            'docs/readme',
            'docs/license',
            'routes/web',
            'custom/template',
            'example/stub',
        ];
    }

    private function selectRandomSubset(array $items, int $count): array
    {
        if ($count >= count($items)) {
            return $items;
        }
        
        $shuffled = $items;
        shuffle($shuffled);
        return array_slice($shuffled, 0, $count);
    }

    private function generateRandomStubContent(): string
    {
        $templates = [
            '<?php\n\nnamespace {{NAMESPACE}};\n\nclass {{CLASS_NAME}}\n{\n    // Generated class\n}',
            '# {{TITLE}}\n\nDescription: {{DESCRIPTION}}',
            '{\n    "name": "{{PACKAGE_NAME}}",\n    "version": "1.0.0"\n}',
            'Hello {{NAME}}!',
            '{{HEADER}}\n\nContent\n\n{{FOOTER}}',
        ];
        
        return $templates[array_rand($templates)];
    }
}