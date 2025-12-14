<?php

declare(strict_types=1);

namespace PurwantoId\PackageGenerator;

use Illuminate\Support\ServiceProvider;
use PurwantoId\PackageGenerator\Commands\PackageGeneratorCommand;

class PackageGeneratorServiceProvider extends ServiceProvider
{
  public function boot(): void
  {
    if ($this->app->runningInConsole())
    {
      $this->commands([
        PackageGeneratorCommand::class,
      ]);
    }
    
    // Publish a configuration file
    $this->publishes([
      __DIR__ . '/../config/package-generator.php' => config_path('package-generator.php'),
    ], 'package-generator-config');
  }

  public function register(): void
  {
    // Merge configuration
    $this->mergeConfigFrom(
      __DIR__ . '/../config/package-generator.php',
      'package-generator'
    );
    
    // Register stub template engine components
    $this->app->singleton(StubFileLoader::class, function ($app): \PurwantoId\PackageGenerator\StubFileLoader {
      $config = $app['config']['package-generator'];
      $defaultStubsPath = __DIR__ . '/../stubs';
      
      $stubsPath = $config['stubs_path'] ?: $defaultStubsPath;
      $customStubPaths = $config['custom_stub_paths'] ?? [];
      $fallbackToDefault = $config['fallback_to_default'] ?? true;
      
      // Resolve relative paths
      if (!str_starts_with($stubsPath, '/') && !str_contains($stubsPath, ':\\')) {
        $stubsPath = base_path($stubsPath);
      }
      
      return new StubFileLoader(
        $app['files'], 
        $stubsPath,
        $customStubPaths,
        $fallbackToDefault,
        $defaultStubsPath
      );
    });

    $this->app->singleton(StubProcessor::class, fn(): \PurwantoId\PackageGenerator\StubProcessor => new StubProcessor());

    $this->app->singleton(StubTemplateEngine::class, fn($app): \PurwantoId\PackageGenerator\StubTemplateEngine => new StubTemplateEngine(
      $app[StubFileLoader::class],
      $app[StubProcessor::class],
      $app['files']
    ));
  }
}