<?php

declare(strict_types=1);

namespace PurwantoId\PackageGenerator\Tests\Unit;

use PurwantoId\PackageGenerator\Tests\TestCase;

class StubTemplateEngineTest extends TestCase
{
    public function test_can_process_template_with_variables(): void
    {
        // Create a test stub
        $stubsDir = $this->tempDir . '/stubs';
        $this->filesystem->makeDirectory($stubsDir, 0755, true);
        
        $stubContent = 'Hello {{NAME}}, welcome to {{PROJECT}}!';
        $this->filesystem->put($stubsDir . '/greeting.stub', $stubContent);
        
        // Create engine and process template
        $engine = $this->createStubTemplateEngine($stubsDir);
        $result = $engine->processTemplate('greeting', [
            'NAME' => 'John',
            'PROJECT' => 'Laravel Package'
        ]);
        
        $this->assertEquals('Hello John, welcome to Laravel Package!', $result);
    }

    public function test_can_generate_file_from_template(): void
    {
        // Create a test stub
        $stubsDir = $this->tempDir . '/stubs';
        $this->filesystem->makeDirectory($stubsDir, 0755, true);
        
        $stubContent = '<?php\n\nnamespace {{NAMESPACE}};\n\nclass {{CLASS_NAME}}\n{\n}';
        $this->filesystem->put($stubsDir . '/class.stub', $stubContent);
        
        // Create engine and generate file
        $engine = $this->createStubTemplateEngine($stubsDir);
        $outputPath = $this->tempDir . '/output/TestClass.php';
        
        $engine->generateFile('class', [
            'NAMESPACE' => 'App\\Test',
            'CLASS_NAME' => 'TestClass'
        ], $outputPath);
        
        $this->assertTrue($this->filesystem->exists($outputPath));
        
        $content = $this->filesystem->get($outputPath);
        $this->assertStringContainsString('namespace App\\Test;', $content);
        $this->assertStringContainsString('class TestClass', $content);
    }

    public function test_validates_stub_existence(): void
    {
        $stubsDir = $this->tempDir . '/stubs';
        $this->filesystem->makeDirectory($stubsDir, 0755, true);
        
        // Create one stub file
        $this->filesystem->put($stubsDir . '/existing.stub', 'content');
        
        $engine = $this->createStubTemplateEngine($stubsDir);
        
        $this->assertTrue($engine->validateStubExists('existing'));
        $this->assertFalse($engine->validateStubExists('non-existent'));
    }
}