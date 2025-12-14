<?php

declare(strict_types=1);

namespace PurwantoId\PackageGenerator;

use Illuminate\Filesystem\Filesystem;
use InvalidArgumentException;
use RuntimeException;

class StubTemplateEngine
{
    public function __construct(
        private readonly StubFileLoader $loader,
        private readonly StubProcessor $processor,
        private readonly Filesystem $filesystem
    ) {
    }

    /**
     * Generate a file from a stub template with variable replacement.
     */
    public function generateFile(string $stubName, array $variables, string $outputPath, bool $validateSyntax = false, bool $validateVariables = false): void
    {
        $processedContent = $this->processTemplate($stubName, $variables, $validateSyntax, $validateVariables);
        
        // Ensure the directory exists
        $directory = dirname($outputPath);
        if (!$this->filesystem->exists($directory)) {
            $this->filesystem->makeDirectory($directory, 0755, true);
        }
        
        $this->filesystem->put($outputPath, $processedContent);
    }

    /**
     * Process a template with variable replacement and return the content.
     */
    public function processTemplate(string $stubName, array $variables, bool $validateSyntax = false, bool $validateVariables = false): string
    {
        $template = $this->loader->load($stubName);
        
        // Validate template syntax before processing (optional)
        if ($validateSyntax) {
            $syntaxErrors = $this->processor->validateTemplateSyntax($template);
            if ($syntaxErrors !== []) {
                throw new InvalidArgumentException(
                    "Template syntax errors in '{$stubName}':\n" . implode("\n", $syntaxErrors)
                );
            }
        }
        
        // Validate that all required variables are provided (optional)
        if ($validateVariables) {
            $missingVariables = $this->processor->validateVariables($template, $variables);
            if ($missingVariables !== []) {
                throw new InvalidArgumentException(
                    sprintf("Missing required variables for template '%s': ", $stubName) . implode(', ', $missingVariables) . "\n" .
                    "Please ensure all placeholder variables have corresponding values."
                );
            }
        }
        
        return $this->processor->process($template, $variables);
    }

    /**
     * Generate standardized variables for package generation.
     */
    public function createStandardizedVariables(string $packageName, string $vendorName, array $options = []): array
    {
        return $this->processor->createStandardizedVariables($packageName, $vendorName, $options);
    }

    /**
     * Validate that a stub file exists.
     */
    public function validateStubExists(string $stubName): bool
    {
        return $this->loader->exists($stubName);
    }

    /**
     * Validate that all required stub files exist for package generation.
     */
    public function validateRequiredStubs(array $requiredStubs): void
    {
        $missingStubs = $this->loader->validateRequiredStubs($requiredStubs);
        
        if ($missingStubs !== []) {
            throw new RuntimeException(
                "Missing required stub files: " . implode(', ', $missingStubs) . "\n\n" .
                "These stub files are required for package generation. Please ensure:\n" .
                "1. The package is properly installed\n" .
                "2. All stub files are present in the stubs directory\n" .
                "3. File permissions allow reading the stub files"
            );
        }
    }

    /**
     * Validate template integrity for a stub file.
     */
    public function validateTemplateIntegrity(string $stubName): array
    {
        if (!$this->validateStubExists($stubName)) {
            return [sprintf("Stub file '%s' does not exist", $stubName)];
        }
        
        try {
            $template = $this->loader->load($stubName);
            return $this->processor->validateTemplateSyntax($template);
        } catch (\Exception $exception) {
            return [sprintf("Failed to load or validate stub file '%s': ", $stubName) . $exception->getMessage()];
        }
    }

    /**
     * Get all available stub files from configured paths.
     * This enables discovery of all stub files without code changes.
     */
    public function getAvailableStubs(): array
    {
        return $this->loader->getAvailableStubs();
    }

    /**
     * Discover new stub files that have been added since the last check.
     * This enables automatic discovery of new stub files without code modifications.
     */
    public function discoverNewStubs(): array
    {
        return $this->loader->discoverNewStubs();
    }

    /**
     * Check if new stub files have been added since the provided list.
     */
    public function hasNewStubs(array $previousStubs): bool
    {
        return $this->loader->hasNewStubs($previousStubs);
    }

    /**
     * Get stub files that have been added since the provided list.
     */
    public function getNewStubs(array $previousStubs): array
    {
        return $this->loader->getNewStubs($previousStubs);
    }

    /**
     * Refresh and get the current list of available stubs.
     * This method can be called after adding new stub files to the filesystem.
     */
    public function refreshAvailableStubs(): array
    {
        return $this->getAvailableStubs();
    }
}