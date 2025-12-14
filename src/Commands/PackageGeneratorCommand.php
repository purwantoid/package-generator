<?php

declare(strict_types=1);

namespace PurwantoId\PackageGenerator\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use PurwantoId\PackageGenerator\StubTemplateEngine;

class PackageGeneratorCommand extends Command
{
  /**
   * The name and signature of the console command.
   *
   * @var string
   */
  protected $signature = 'make:package
                            {name : The name of the package (e.g. datetime)}
                            {--vendor= : The vendor name of the package (e.g. purwantoid)}
                            {--with-tests : Include test directories and setup}';

  /**
   * The console command description.
   *
   * @var string
   */
  protected $description = 'Generate a new Laravel package structure in packages/vendor/name';

  /**
   * Create a new command instance.
   *
   * @return void
   */
  public function __construct(/**
   * The filesystem instance.
   */
  protected Filesystem $files, /**
   * The stub template engine instance.
   */
  protected StubTemplateEngine $templateEngine)
  {
    parent::__construct();
  }

  /**
   * Execute the console command.
   */
  public function handle(): int
  {
    $packageNameInput = $this->argument('name');
    $vendorNameInput = $this->option('vendor') ?? 'purwantoid';

    $packageNameKebab = Str::kebab($packageNameInput);
    $vendorNameKebab = Str::kebab($vendorNameInput);

    $packageNameStudly = Str::studly($packageNameInput);
    $vendorNameStudly = Str::studly($vendorNameInput);

    $withTests = $this->option('with-tests');
    $packagePath = base_path(sprintf('packages/%s/%s', $vendorNameKebab, $packageNameKebab));

    // Check if the package directory already exists
    if ($this->files->exists($packagePath))
    {
      $this->error(sprintf('Package already exists at %s!', $packagePath));
      return 1;
    }

    $this->info('Creating package at: ' . $packagePath);
    $this->info(sprintf('Namespace: %s\%s', $vendorNameStudly, $packageNameStudly));

    // Create package directories
    $this->createDirectories($packagePath, $withTests);

    // Create package files
    $this->createServiceProvider($packagePath, $packageNameStudly, $vendorNameStudly, $packageNameKebab);
    $this->createComposerJson($packagePath, $packageNameStudly, $vendorNameStudly, $packageNameKebab, $vendorNameKebab);
    $this->createReadmeMd($packagePath, $packageNameStudly, $vendorNameKebab, $packageNameKebab);
    $this->createLicenseMd($packagePath, $vendorNameKebab);

    if ($withTests)
    {
      $this->createTestFiles($packagePath, $packageNameInput, $vendorNameInput);
    }

    $this->info('Package created successfully!');
    $this->comment("Don't forget to add the repository path to your main composer.json if you want to use it locally immediately.");

    return 0;
  }

  /**
   * Create the package directory structure.
   */
  protected function createDirectories(string $packagePath, bool $withTests): void
  {
    $directories = [
      $packagePath . '/src', // Main source code
      $packagePath . '/config',
      $packagePath . '/database/migrations',
      $packagePath . '/resources/lang',
      $packagePath . '/resources/views',
      $packagePath . '/routes',
    ];

    if ($withTests)
    {
      $directories = array_merge($directories, [
        $packagePath . '/tests',
        $packagePath . '/tests/Feature',
        $packagePath . '/tests/Unit',
      ]);
    }

    foreach ($directories as $directory)
    {
      $this->files->makeDirectory($directory, 0755, true);
    }

    $this->info('Directory structure created.');
  }

  /**
   * Create the service provider in src/ directory.
   */
  protected function createServiceProvider(string $packagePath, string $packageNameStudly, string $vendorNameStudly, string $packageNameKebab): void
  {
    $variables = $this->templateEngine->createStandardizedVariables(
      $packageNameStudly, 
      $vendorNameStudly, 
      []
    );

    // Generate service provider
    $this->templateEngine->generateFile(
      'php/service-provider',
      $variables,
      $packagePath . '/src/' . $packageNameStudly . 'ServiceProvider.php'
    );

    // Generate main class
    $this->templateEngine->generateFile(
      'php/main-class',
      $variables,
      $packagePath . '/src/' . $packageNameStudly . '.php'
    );

    // Generate config file
    $this->templateEngine->generateFile(
      'config/config',
      $variables,
      $packagePath . '/config/' . $packageNameKebab . '.php'
    );

    // Generate routes file
    $this->templateEngine->generateFile(
      'routes/web',
      $variables,
      $packagePath . '/routes/web.php'
    );

    // Generate development configuration files
    $this->templateEngine->generateFile(
      'config/pint.json',
      $variables,
      $packagePath . '/pint.json'
    );

    $this->templateEngine->generateFile(
      'config/rector.php',
      $variables,
      $packagePath . '/rector.php'
    );

    $this->templateEngine->generateFile(
      'config/peck.json',
      $variables,
      $packagePath . '/peck.json'
    );

    $this->info('Service provider and related files created.');
  }

  /**
   * Create a composer.json file.
   */
  protected function createComposerJson(string $packagePath, string $packageNameStudly, string $vendorNameStudly, string $packageNameKebab, string $vendorNameKebab): void
  {
    $variables = $this->templateEngine->createStandardizedVariables(
      $packageNameStudly, 
      $vendorNameStudly, 
      []
    );

    $this->templateEngine->generateFile(
      'composer/composer.json',
      $variables,
      $packagePath . '/composer.json'
    );

    $this->info('composer.json file created.');
  }

  /**
   * Create a README.md file.
   */
  protected function createReadmeMd(string $packagePath, string $packageNameStudly, string $vendorNameKebab, string $packageNameKebab): void
  {
    $variables = $this->templateEngine->createStandardizedVariables(
      $packageNameStudly, 
      $vendorNameKebab, 
      []
    );

    $this->templateEngine->generateFile(
      'docs/readme',
      $variables,
      $packagePath . '/README.md'
    );
  }

  /**
   * Create a LICENSE.md file.
   */
  protected function createLicenseMd(string $packagePath, string $vendorNameKebab): void
  {
    $variables = $this->templateEngine->createStandardizedVariables(
      '', 
      $vendorNameKebab, 
      []
    );

    $this->templateEngine->generateFile(
      'docs/license',
      $variables,
      $packagePath . '/LICENSE.md'
    );
  }

  /**
   * Create test files.
   */
  protected function createTestFiles(string $packagePath, string $packageName, string $vendorName): void
  {
    $variables = $this->templateEngine->createStandardizedVariables(
      $packageName, 
      $vendorName, 
      ['with_tests' => true]
    );

    // Generate TestCase.php
    $this->templateEngine->generateFile(
      'php/test-case',
      $variables,
      $packagePath . '/tests/TestCase.php'
    );

    // Generate ExampleTest.php
    $this->templateEngine->generateFile(
      'php/example-test',
      $variables,
      $packagePath . '/tests/Unit/ExampleTest.php'
    );

    // Generate phpunit.xml
    $this->templateEngine->generateFile(
      'config/phpunit',
      $variables,
      $packagePath . '/phpunit.xml'
    );

    $this->info('Test files created (using Orchestra Testbench structure).');
  }
}