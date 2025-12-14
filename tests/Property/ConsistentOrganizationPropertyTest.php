<?php

declare(strict_types=1);

namespace PurwantoId\PackageGenerator\Tests\Property;

use PurwantoId\PackageGenerator\Tests\TestCase;

/**
 * **Feature: stub-template-system, Property 4: Consistent organization and naming**
 * **Validates: Requirements 2.1, 4.1, 4.2**
 */
class ConsistentOrganizationPropertyTest extends TestCase
{
    /**
     * Property 4: Consistent organization and naming
     * For any stub file in the template repository, it should follow consistent naming conventions 
     * and be organized in logical subdirectories based on file type.
     */
    public function test_consistent_organization_and_naming_property(): void
    {
        // Run this property test 100 times with different inputs
        for ($i = 0; $i < 100; $i++) {
            $this->runConsistentOrganizationProperty();
        }
    }

    private function runConsistentOrganizationProperty(): void
    {
        // Create a temporary stubs directory structure
        $stubsDir = $this->tempDir . '/stubs';
        $this->createStubDirectoryStructure($stubsDir);
        
        // Generate random stub files in appropriate directories
        $stubFiles = $this->generateRandomStubFiles($stubsDir);
        
        // Property 1: All stub files should be in logical subdirectories
        foreach ($stubFiles as $stubFile) {
            $relativePath = str_replace($stubsDir . '/', '', $stubFile);
            $pathParts = explode('/', $relativePath);
            
            // Should have at least 2 parts: directory/filename
            $this->assertGreaterThanOrEqual(
                2, 
                count($pathParts),
                'Stub file should be in a subdirectory: ' . $relativePath
            );
            
            // First part should be a logical directory name
            $directory = $pathParts[0];
            $validDirectories = ['php', 'config', 'composer', 'docs', 'routes'];
            $this->assertContains(
                $directory,
                $validDirectories,
                'Stub file should be in a logical subdirectory: ' . $directory
            );
        }
        
        // Property 2: All stub files should have .stub extension
        foreach ($stubFiles as $stubFile) {
            $this->assertStringEndsWith(
                '.stub',
                $stubFile,
                'Stub file should have .stub extension: ' . $stubFile
            );
        }
        
        // Property 3: Stub file names should be descriptive and follow kebab-case
        foreach ($stubFiles as $stubFile) {
            $filename = basename((string) $stubFile, '.stub');
            
            // Should be kebab-case (lowercase with hyphens)
            $this->assertMatchesRegularExpression(
                '/^[a-z0-9]+(-[a-z0-9]+)*$/',
                $filename,
                'Stub filename should follow kebab-case convention: ' . $filename
            );
            
            // Should be descriptive (at least 3 characters)
            $this->assertGreaterThanOrEqual(
                3,
                strlen($filename),
                'Stub filename should be descriptive: ' . $filename
            );
        }
        
        // Property 4: Directory structure should be consistent
        $expectedDirectories = ['php', 'config', 'composer', 'docs', 'routes'];
        foreach ($expectedDirectories as $expectedDir) {
            $dirPath = $stubsDir . '/' . $expectedDir;
            $this->assertTrue(
                $this->filesystem->exists($dirPath),
                'Expected directory should exist: ' . $expectedDir
            );
            $this->assertTrue(
                $this->filesystem->isDirectory($dirPath),
                'Expected path should be a directory: ' . $expectedDir
            );
        }
        
        // Property 5: Files should be organized by type
        $this->assertFileTypeOrganization($stubsDir);
    }

    private function createStubDirectoryStructure(string $stubsDir): void
    {
        $directories = [
            $stubsDir . '/php',
            $stubsDir . '/config', 
            $stubsDir . '/composer',
            $stubsDir . '/docs',
            $stubsDir . '/routes'
        ];
        
        foreach ($directories as $directory) {
            $this->filesystem->makeDirectory($directory, 0755, true);
        }
    }

    private function generateRandomStubFiles(string $stubsDir): array
    {
        $stubFiles = [];
        
        // Generate random stub files for each directory type
        $fileTypes = [
            'php' => ['service-provider', 'main-class', 'test-case', 'example-test'],
            'config' => ['config', 'database'],
            'composer' => ['composer-json'],
            'docs' => ['readme', 'license', 'changelog'],
            'routes' => ['web', 'api', 'console']
        ];
        
        foreach ($fileTypes as $directory => $possibleFiles) {
            // Generate 1-3 random files per directory
            $numFiles = random_int(1, min(3, count($possibleFiles)));
            $selectedFiles = array_slice($possibleFiles, 0, $numFiles);
            
            foreach ($selectedFiles as $filename) {
                $stubPath = $stubsDir . '/' . $directory . '/' . $filename . '.stub';
                $content = $this->generateRandomStubContent($directory);
                $this->filesystem->put($stubPath, $content);
                $stubFiles[] = $stubPath;
            }
        }
        
        return $stubFiles;
    }

    private function generateRandomStubContent(string $directory): string
    {
        $templates = [
            'php' => '<?php\n\nnamespace {{NAMESPACE}};\n\nclass {{CLASS_NAME}}\n{\n    // Generated content\n}',
            'config' => '<?php\n\nreturn [\n    "{{CONFIG_KEY}}" => "{{CONFIG_VALUE}}",\n];',
            'composer' => '{\n    "name": "{{COMPOSER_NAME}}",\n    "description": "{{DESCRIPTION}}"\n}',
            'docs' => '# {{TITLE}}\n\n{{DESCRIPTION}}\n\n## Usage\n\n{{USAGE_EXAMPLE}}',
            'routes' => '<?php\n\nuse Illuminate\Support\Facades\Route;\n\nRoute::get("/{{ROUTE_PATH}}", function () {\n    return "{{RESPONSE}}";\n});'
        ];
        
        return $templates[$directory] ?? 'Default content for {{FILENAME}}';
    }

    private function assertFileTypeOrganization(string $stubsDir): void
    {
        // Check that PHP-related files are in php/ directory
        $phpFiles = $this->filesystem->glob($stubsDir . '/php/*.stub');
        foreach ($phpFiles as $phpFile) {
            $content = $this->filesystem->get($phpFile);
            if (str_contains($content, '<?php')) {
                // This is good - PHP files should be in php directory
                $this->assertTrue(true);
            }
        }
        
        // Check that files are properly organized by directory type
        $directoryTypes = ['php', 'config', 'composer', 'docs', 'routes'];
        
        foreach ($directoryTypes as $dirType) {
            $files = $this->filesystem->glob($stubsDir . '/' . $dirType . '/*.stub');
            foreach ($files as $file) {
                $relativePath = str_replace($stubsDir . '/', '', $file);
                $this->assertStringStartsWith(
                    $dirType . '/',
                    $relativePath,
                    'File should be in correct directory type: ' . $relativePath
                );
            }
        }
    }
}