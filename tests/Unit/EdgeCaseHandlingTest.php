<?php

declare(strict_types=1);

namespace PurwantoId\PackageGenerator\Tests\Unit;

use Illuminate\Filesystem\Filesystem;
use InvalidArgumentException;
use PurwantoId\PackageGenerator\StubFileLoader;
use PurwantoId\PackageGenerator\StubProcessor;
use PurwantoId\PackageGenerator\StubTemplateEngine;
use PurwantoId\PackageGenerator\Tests\TestCase;
use RuntimeException;

class EdgeCaseHandlingTest extends TestCase
{
    public function test_missing_stub_file_scenarios(): void
    {
        $stubsDir = $this->tempDir . '/stubs';
        $this->filesystem->makeDirectory($stubsDir, 0755, true);
        
        $loader = new StubFileLoader($this->filesystem, $stubsDir);
        
        // Test loading non-existent stub
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Stub file not found');
        $loader->load('non-existent');
    }

    public function test_missing_stub_file_provides_helpful_error_message(): void
    {
        $stubsDir = $this->tempDir . '/stubs';
        $this->filesystem->makeDirectory($stubsDir, 0755, true);
        
        // Create some existing stub files for the error message
        $this->filesystem->put($stubsDir . '/existing1.stub', 'content1');
        $this->filesystem->put($stubsDir . '/existing2.stub', 'content2');
        
        $loader = new StubFileLoader($this->filesystem, $stubsDir);
        
        try {
            $loader->load('missing');
            $this->fail('Expected InvalidArgumentException was not thrown');
        } catch (InvalidArgumentException $invalidArgumentException) {
            $message = $invalidArgumentException->getMessage();
            $this->assertStringContainsString('Stub file not found', $message);
            $this->assertStringContainsString('Troubleshooting steps', $message);
            $this->assertStringContainsString('Available stub files', $message);
            $this->assertStringContainsString('existing1.stub', $message);
            $this->assertStringContainsString('existing2.stub', $message);
        }
    }

    public function test_invalid_template_syntax_handling(): void
    {
        $processor = new StubProcessor();
        
        // Test unclosed placeholder
        $template = 'Hello {{NAME';
        $errors = $processor->validateTemplateSyntax($template);
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('incomplete opening brace', $errors[0]);
        
        // Test empty placeholder
        $template = 'Hello {{ }}';
        $errors = $processor->validateTemplateSyntax($template);
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('Empty placeholder', $errors[0]);
        
        // Test nested placeholders
        $template = 'Hello {{NAME {{NESTED}}}}';
        $errors = $processor->validateTemplateSyntax($template);
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('Nested placeholders', $errors[0]);
    }

    public function test_invalid_conditional_block_syntax(): void
    {
        $processor = new StubProcessor();
        
        // Test unclosed conditional block
        $template = '{{#WITH_TESTS}}Some content';
        $errors = $processor->validateTemplateSyntax($template);
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('Unclosed conditional block', $errors[0]);
        
        // Test mismatched conditional blocks
        $template = '{{#WITH_TESTS}}Content{{/WRONG_NAME}}';
        $errors = $processor->validateTemplateSyntax($template);
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('Mismatched conditional block', $errors[0]);
        
        // Test closing without opening
        $template = 'Content{{/WITH_TESTS}}';
        $errors = $processor->validateTemplateSyntax($template);
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('without matching opening block', $errors[0]);
    }

    public function test_undefined_variable_scenarios(): void
    {
        $processor = new StubProcessor();
        
        $template = 'Hello {{NAME}}, welcome to {{PROJECT}}!';
        $variables = ['NAME' => 'John']; // Missing PROJECT variable
        
        $missingVars = $processor->validateVariables($template, $variables);
        $this->assertContains('PROJECT', $missingVars);
        $this->assertNotContains('NAME', $missingVars);
    }

    public function test_template_engine_validates_missing_variables(): void
    {
        $stubsDir = $this->tempDir . '/stubs';
        $this->filesystem->makeDirectory($stubsDir, 0755, true);
        
        $template = 'Hello {{NAME}}, welcome to {{PROJECT}}!';
        $this->filesystem->put($stubsDir . '/greeting.stub', $template);
        
        $engine = $this->createStubTemplateEngine($stubsDir);
        
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Missing required variables');
        
        // Process with validation enabled and missing variables
        $engine->processTemplate('greeting', ['NAME' => 'John'], false, true);
    }

    public function test_template_engine_validates_syntax_errors(): void
    {
        $stubsDir = $this->tempDir . '/stubs';
        $this->filesystem->makeDirectory($stubsDir, 0755, true);
        
        $template = 'Hello {{NAME, invalid syntax!';
        $this->filesystem->put($stubsDir . '/invalid.stub', $template);
        
        $engine = $this->createStubTemplateEngine($stubsDir);
        
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Template syntax errors');
        
        // Process with syntax validation enabled
        $engine->processTemplate('invalid', ['NAME' => 'John'], true, false);
    }

    public function test_file_permission_errors(): void
    {
        $stubsDir = $this->tempDir . '/stubs';
        $this->filesystem->makeDirectory($stubsDir, 0755, true);
        
        // Create a stub file
        $stubPath = $stubsDir . '/test.stub';
        $this->filesystem->put($stubPath, 'content');
        
        // Make file unreadable (if possible on this system)
        if (chmod($stubPath, 0000)) {
            $loader = new StubFileLoader($this->filesystem, $stubsDir);
            
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('not readable');
            
            $loader->load('test');
            
            // Restore permissions for cleanup
            chmod($stubPath, 0644);
        } else {
            // Skip test if we can't change permissions (e.g., on Windows)
            $this->markTestSkipped('Cannot change file permissions on this system');
        }
    }

    public function test_directory_permission_errors(): void
    {
        $stubsDir = $this->tempDir . '/restricted-stubs';
        
        // Create directory first with normal permissions
        $this->filesystem->makeDirectory($stubsDir, 0755, true);
        
        // Then try to restrict permissions
        if (chmod($stubsDir, 0000)) {
            try {
                $this->expectException(RuntimeException::class);
                $this->expectExceptionMessage('not readable');
                
                new StubFileLoader($this->filesystem, $stubsDir);
            } finally {
                // Always restore permissions for cleanup
                chmod($stubsDir, 0755);
            }
        } else {
            // Skip test if we can't restrict directory permissions
            $this->markTestSkipped('Cannot restrict directory permissions on this system');
        }
    }

    public function test_invalid_stub_names(): void
    {
        $stubsDir = $this->tempDir . '/stubs';
        $this->filesystem->makeDirectory($stubsDir, 0755, true);
        
        $loader = new StubFileLoader($this->filesystem, $stubsDir);
        
        // Test empty stub name
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('cannot be empty');
        $loader->load('');
    }

    public function test_path_traversal_protection(): void
    {
        $stubsDir = $this->tempDir . '/stubs';
        $this->filesystem->makeDirectory($stubsDir, 0755, true);
        
        $loader = new StubFileLoader($this->filesystem, $stubsDir);
        
        // Test path traversal attempt
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('parent directory references');
        $loader->load('../../../etc/passwd');
    }

    public function test_absolute_path_protection(): void
    {
        $stubsDir = $this->tempDir . '/stubs';
        $this->filesystem->makeDirectory($stubsDir, 0755, true);
        
        $loader = new StubFileLoader($this->filesystem, $stubsDir);
        
        // Test absolute path attempt
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('cannot be absolute paths');
        $loader->load('/etc/passwd');
    }

    public function test_invalid_characters_in_stub_names(): void
    {
        $stubsDir = $this->tempDir . '/stubs';
        $this->filesystem->makeDirectory($stubsDir, 0755, true);
        
        $loader = new StubFileLoader($this->filesystem, $stubsDir);
        
        // Test invalid characters
        $invalidNames = ['test<stub', 'test>stub', 'test:stub', 'test"stub', 'test|stub', 'test?stub', 'test*stub'];
        
        foreach ($invalidNames as $invalidName) {
            try {
                $loader->load($invalidName);
                $this->fail('Expected InvalidArgumentException for stub name: ' . $invalidName);
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString('special characters', $e->getMessage());
            }
        }
    }

    public function test_invalid_variable_names(): void
    {
        $processor = new StubProcessor();
        
        // Test lowercase variable name
        $template = 'Hello {{name}}!';
        $errors = $processor->validateTemplateSyntax($template);
        $this->assertNotEmpty($errors);
        // Find the error about invalid variable name
        $variableNameErrors = array_filter($errors, fn($error): bool => str_contains((string) $error, 'Invalid variable name'));
        $this->assertNotEmpty($variableNameErrors);
        
        // Test variable starting with number
        $template = 'Hello {{1NAME}}!';
        $errors = $processor->validateTemplateSyntax($template);
        $this->assertNotEmpty($errors);
        $variableNameErrors = array_filter($errors, fn($error): bool => str_contains((string) $error, 'Invalid variable name'));
        $this->assertNotEmpty($variableNameErrors);
        
        // Test reserved word
        $template = 'Hello {{IF}}!';
        $errors = $processor->validateTemplateSyntax($template);
        $this->assertNotEmpty($errors);
        $reservedErrors = array_filter($errors, fn($error): bool => str_contains((string) $error, 'reserved'));
        $this->assertNotEmpty($reservedErrors);
    }

    public function test_corrupted_file_handling(): void
    {
        $stubsDir = $this->tempDir . '/stubs';
        $this->filesystem->makeDirectory($stubsDir, 0755, true);
        
        // Create a stub file
        $stubPath = $stubsDir . '/test.stub';
        $this->filesystem->put($stubPath, 'content');
        
        // Mock filesystem to simulate read failure
        $mockFilesystem = $this->createMock(Filesystem::class);
        $mockFilesystem->method('exists')->willReturnCallback(function ($path) use ($stubsDir, $stubPath): bool {
            if ($path === $stubsDir) {
                return true;
            }

            return $path === $stubPath;
        });
        $mockFilesystem->method('isDirectory')->willReturnCallback(fn($path): bool => $path === $stubsDir);
        $mockFilesystem->method('isReadable')->willReturn(true);
        $mockFilesystem->method('get')->willReturn(false); // Simulate read failure
        
        $loader = new StubFileLoader($mockFilesystem, $stubsDir);
        
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Failed to read stub file');
        
        $loader->load('test');
    }

    public function test_non_existent_stubs_directory(): void
    {
        $nonExistentDir = $this->tempDir . '/non-existent';
        
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Stub directory does not exist');
        
        new StubFileLoader($this->filesystem, $nonExistentDir);
    }

    public function test_stubs_path_is_file_not_directory(): void
    {
        $filePath = $this->tempDir . '/not-a-directory.txt';
        $this->filesystem->put($filePath, 'content');
        
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('not a directory');
        
        new StubFileLoader($this->filesystem, $filePath);
    }

    public function test_required_stubs_validation(): void
    {
        $stubsDir = $this->tempDir . '/stubs';
        $this->filesystem->makeDirectory($stubsDir, 0755, true);
        
        // Create only some of the required stubs
        $this->filesystem->put($stubsDir . '/existing.stub', 'content');
        
        $engine = $this->createStubTemplateEngine($stubsDir);
        
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Missing required stub files');
        
        $engine->validateRequiredStubs(['existing', 'missing1', 'missing2']);
    }

    public function test_template_integrity_validation(): void
    {
        $stubsDir = $this->tempDir . '/stubs';
        $this->filesystem->makeDirectory($stubsDir, 0755, true);
        
        // Create stub with syntax errors
        $this->filesystem->put($stubsDir . '/invalid.stub', 'Hello {{NAME');
        
        $engine = $this->createStubTemplateEngine($stubsDir);
        
        $errors = $engine->validateTemplateIntegrity('invalid');
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('incomplete opening brace', $errors[0]);
    }

    public function test_template_integrity_validation_for_missing_file(): void
    {
        $stubsDir = $this->tempDir . '/stubs';
        $this->filesystem->makeDirectory($stubsDir, 0755, true);
        
        $engine = $this->createStubTemplateEngine($stubsDir);
        
        $errors = $engine->validateTemplateIntegrity('missing');
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('does not exist', $errors[0]);
    }

    public function test_json_context_allows_single_braces(): void
    {
        $processor = new StubProcessor();
        
        // JSON-like content should not trigger brace errors
        $jsonTemplate = '{
    "name": "{{PACKAGE_NAME}}",
    "version": "1.0.0",
    "scripts": {
        "test": "phpunit"
    }
}';
        
        $errors = $processor->validateTemplateSyntax($jsonTemplate);
        
        // Should not have errors about single braces in JSON context
        $braceErrors = array_filter($errors, fn($error): bool => str_contains((string) $error, 'incomplete') && str_contains((string) $error, 'brace'));
        
        $this->assertEmpty($braceErrors, 'JSON context should allow single braces');
    }

    public function test_generate_file_creates_directory_structure(): void
    {
        $stubsDir = $this->tempDir . '/stubs';
        $this->filesystem->makeDirectory($stubsDir, 0755, true);
        
        $this->filesystem->put($stubsDir . '/test.stub', 'Hello {{NAME}}!');
        
        $engine = $this->createStubTemplateEngine($stubsDir);
        
        // Generate file in nested directory that doesn't exist
        $outputPath = $this->tempDir . '/output/nested/deep/test.txt';
        
        $engine->generateFile('test', ['NAME' => 'World'], $outputPath);
        
        $this->assertTrue($this->filesystem->exists($outputPath));
        $this->assertEquals('Hello World!', $this->filesystem->get($outputPath));
    }
}