<?php

declare(strict_types=1);

namespace PurwantoId\PackageGenerator\Tests\Unit;

use Illuminate\Filesystem\Filesystem;
use PurwantoId\PackageGenerator\StubFileLoader;
use PurwantoId\PackageGenerator\Tests\TestCase;

class StubFileLoaderConfigurablePathTest extends TestCase
{
    public function test_can_configure_custom_stubs_path(): void
    {
        // Create a custom stubs directory
        $customStubsPath = $this->tempDir . '/custom-stubs';
        $this->filesystem->makeDirectory($customStubsPath);
        
        // Create a test stub file
        $stubContent = 'Custom stub content';
        $this->filesystem->put($customStubsPath . '/test.stub', $stubContent);
        
        // Create loader with custom path
        $loader = new StubFileLoader($this->filesystem, $customStubsPath);
        
        // Test that it can load from the custom path
        $this->assertTrue($loader->exists('test'));
        $this->assertEquals($stubContent, $loader->load('test'));
        $this->assertEquals($customStubsPath . '/test.stub', $loader->getStubPath('test'));
    }

    public function test_can_configure_custom_stub_paths_for_specific_files(): void
    {
        // Create base stubs directory
        $baseStubsPath = $this->tempDir . '/base-stubs';
        $this->filesystem->makeDirectory($baseStubsPath);
        $this->filesystem->put($baseStubsPath . '/default.stub', 'Default content');
        
        // Create custom stub file
        $customStubPath = $this->tempDir . '/custom-service-provider.stub';
        $this->filesystem->put($customStubPath, 'Custom service provider content');
        
        // Configure loader with custom path for specific stub
        $loader = new StubFileLoader(
            $this->filesystem,
            $baseStubsPath,
            ['service-provider' => $customStubPath]
        );
        
        // Test that it uses custom path for service-provider
        $this->assertEquals($customStubPath, $loader->getStubPath('service-provider'));
        $this->assertEquals('Custom service provider content', $loader->load('service-provider'));
        
        // Test that it uses base path for other stubs
        $this->assertEquals($baseStubsPath . '/default.stub', $loader->getStubPath('default'));
        $this->assertEquals('Default content', $loader->load('default'));
    }

    public function test_fallback_to_default_stubs_path(): void
    {
        // Create primary stubs directory (empty)
        $primaryStubsPath = $this->tempDir . '/primary-stubs';
        $this->filesystem->makeDirectory($primaryStubsPath);
        
        // Create fallback stubs directory with content
        $fallbackStubsPath = $this->tempDir . '/fallback-stubs';
        $this->filesystem->makeDirectory($fallbackStubsPath);
        $this->filesystem->put($fallbackStubsPath . '/fallback.stub', 'Fallback content');
        
        // Configure loader with fallback enabled
        $loader = new StubFileLoader(
            $this->filesystem,
            $primaryStubsPath,
            [],
            true, // fallback enabled
            $fallbackStubsPath
        );
        
        // Test that it falls back to default path
        $this->assertEquals($fallbackStubsPath . '/fallback.stub', $loader->getStubPath('fallback'));
        $this->assertEquals('Fallback content', $loader->load('fallback'));
    }

    public function test_can_get_and_set_configuration(): void
    {
        $loader = new StubFileLoader($this->filesystem, $this->tempDir);
        
        // Test getting initial configuration
        $this->assertEquals($this->tempDir, $loader->getStubsPath());
        $this->assertEquals([], $loader->getCustomStubPaths());
        
        // Test setting custom stub paths
        $customPaths = ['test' => '/custom/path.stub'];
        $loader->setCustomStubPaths($customPaths);
        $this->assertEquals($customPaths, $loader->getCustomStubPaths());
        
        // Test setting fallback configuration
        $loader->setFallbackToDefault(false);
        $loader->setDefaultStubsPath('/default/path');
        
        // These methods should not throw exceptions
        $this->assertTrue(true);
    }
}