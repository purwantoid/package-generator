<?php

declare(strict_types=1);

namespace PurwantoId\PackageGenerator;

use Illuminate\Filesystem\Filesystem;
use InvalidArgumentException;
use RuntimeException;

class StubFileLoader
{
    public function __construct(
        private readonly Filesystem $filesystem,
        private readonly string $stubsPath,
        private array $customStubPaths = [],
        private bool $fallbackToDefault = true,
        private ?string $defaultStubsPath = null
    ) {
        $this->validateStubsPath();
    }

    /**
     * Load the contents of a stub file.
     */
    public function load(string $stubName): string
    {
        $this->validateStubName($stubName);
        
        $stubPath = $this->getStubPath($stubName);
        
        if (!$this->filesystem->exists($stubPath)) {
            throw new InvalidArgumentException($this->createMissingFileErrorMessage($stubName, $stubPath));
        }
        
        if (!$this->filesystem->isReadable($stubPath)) {
            throw new RuntimeException(sprintf('Stub file is not readable: %s. Please check file permissions.', $stubPath));
        }
        
        try {
            $content = $this->filesystem->get($stubPath);
            
            if ($content === false) {
                throw new RuntimeException(sprintf('Failed to read stub file: %s. The file may be corrupted or locked.', $stubPath));
            }
            
            return $content;
        } catch (\Exception $exception) {
            if ($exception instanceof InvalidArgumentException || $exception instanceof RuntimeException) {
                throw $exception;
            }
            
            throw new RuntimeException(sprintf("Unexpected error reading stub file '%s': ", $stubPath) . $exception->getMessage(), 0, $exception);
        }
    }

    /**
     * Check if a stub file exists.
     */
    public function exists(string $stubName): bool
    {
        try {
            $this->validateStubName($stubName);
            $stubPath = $this->getStubPath($stubName);
            return $this->filesystem->exists($stubPath);
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    /**
     * Get the full path to a stub file.
     */
    public function getStubPath(string $stubName): string
    {
        // Remove .stub extension for lookup in custom paths
        $stubKey = str_ends_with($stubName, '.stub') 
            ? substr($stubName, 0, -5) 
            : $stubName;
        
        // Ensure stub name has .stub extension for file operations
        if (!str_ends_with($stubName, '.stub')) {
            $stubName .= '.stub';
        }
        
        // Check for custom stub path first
        if (isset($this->customStubPaths[$stubKey])) {
            $customPath = $this->customStubPaths[$stubKey];
            if ($this->filesystem->exists($customPath)) {
                return $customPath;
            }
        }
        
        // Try the configured stubs path
        $primaryPath = $this->stubsPath . '/' . $stubName;
        if ($this->filesystem->exists($primaryPath)) {
            return $primaryPath;
        }
        
        // Fallback to default stubs path if enabled and available
        if ($this->fallbackToDefault && $this->defaultStubsPath) {
            $fallbackPath = $this->defaultStubsPath . '/' . $stubName;
            if ($this->filesystem->exists($fallbackPath)) {
                return $fallbackPath;
            }
        }
        
        // Return the primary path even if it doesn't exist (for error handling)
        return $primaryPath;
    }

    /**
     * Validate that all required stub files exist.
     */
    public function validateRequiredStubs(array $requiredStubs): array
    {
        $missingStubs = [];
        
        foreach ($requiredStubs as $stubName) {
            if (!$this->exists($stubName)) {
                $missingStubs[] = $stubName;
            }
        }
        
        return $missingStubs;
    }

    /**
     * Validate the stubs path is accessible.
     */
    private function validateStubsPath(): void
    {
        if (!$this->filesystem->exists($this->stubsPath)) {
            throw new RuntimeException(
                sprintf('Stub directory does not exist: %s. ', $this->stubsPath) .
                "Please ensure the package is properly installed or configure a custom stubs path."
            );
        }
        
        if (!$this->filesystem->isDirectory($this->stubsPath)) {
            throw new RuntimeException(
                sprintf('Stub path is not a directory: %s. ', $this->stubsPath) .
                "Please ensure the path points to a valid directory."
            );
        }
        
        if (!$this->filesystem->isReadable($this->stubsPath)) {
            throw new RuntimeException(
                sprintf('Stub directory is not readable: %s. ', $this->stubsPath) .
                "Please check directory permissions."
            );
        }
    }

    /**
     * Validate stub name format.
     */
    private function validateStubName(string $stubName): void
    {
        if (in_array(trim($stubName), ['', '0'], true)) {
            throw new InvalidArgumentException("Stub name cannot be empty.");
        }
        
        // Check for path traversal attempts
        if (str_contains($stubName, '..')) {
            throw new InvalidArgumentException(
                sprintf("Invalid stub name '%s'. Stub names cannot contain parent directory references (..).", $stubName)
            );
        }
        
        // Check for absolute paths
        if (str_starts_with($stubName, '/') || str_starts_with($stubName, '\\')) {
            throw new InvalidArgumentException(
                sprintf("Invalid stub name '%s'. Stub names cannot be absolute paths.", $stubName)
            );
        }
        
        // Check for invalid characters
        if (preg_match('/[<>:"|?*]/', $stubName)) {
            throw new InvalidArgumentException(
                sprintf("Invalid stub name '%s'. Stub names cannot contain special characters: < > : \" | ? *", $stubName)
            );
        }
    }

    /**
     * Create a detailed error message for missing stub files.
     */
    private function createMissingFileErrorMessage(string $stubName, string $stubPath): string
    {
        $message = "Stub file not found: {$stubPath}\n\n";
        $message .= "Troubleshooting steps:\n";
        $message .= "1. Verify the stub file '{$stubName}' exists in the stubs directory\n";
        $message .= "2. Check that the package is properly installed\n";
        $message .= "3. Ensure file permissions allow reading the stub file\n";
        
        // List available stub files if directory is readable
        if ($this->filesystem->isReadable($this->stubsPath)) {
            $availableStubs = $this->getAvailableStubs();
            if ($availableStubs !== []) {
                $message .= "\nAvailable stub files:\n";
                foreach ($availableStubs as $available) {
                    $message .= sprintf('- %s%s', $available, PHP_EOL);
                }
            }
        }
        
        return $message;
    }

    /**
     * Set custom stub paths configuration.
     */
    public function setCustomStubPaths(array $customStubPaths): void
    {
        $this->customStubPaths = $customStubPaths;
    }
    
    /**
     * Set fallback configuration.
     */
    public function setFallbackToDefault(bool $fallbackToDefault): void
    {
        $this->fallbackToDefault = $fallbackToDefault;
    }
    
    /**
     * Set default stubs path for fallback.
     */
    public function setDefaultStubsPath(string $defaultStubsPath): void
    {
        $this->defaultStubsPath = $defaultStubsPath;
    }
    
    /**
     * Get the configured stubs path.
     */
    public function getStubsPath(): string
    {
        return $this->stubsPath;
    }
    
    /**
     * Get custom stub paths configuration.
     */
    public function getCustomStubPaths(): array
    {
        return $this->customStubPaths;
    }

    /**
     * Get list of available stub files from all configured paths.
     */
    public function getAvailableStubs(): array
    {
        try {
            $stubs = [];
            
            // Get stubs from primary path
            $stubs = array_merge($stubs, $this->getStubsFromPath($this->stubsPath));
            
            // Get stubs from custom paths
            foreach ($this->customStubPaths as $stubKey => $customPath) {
                if ($this->filesystem->exists($customPath)) {
                    $stubs[] = $stubKey . '.stub';
                }
            }
            
            // Get stubs from fallback path if enabled
            if ($this->fallbackToDefault && $this->defaultStubsPath) {
                $fallbackStubs = $this->getStubsFromPath($this->defaultStubsPath);
                foreach ($fallbackStubs as $stub) {
                    if (!in_array($stub, $stubs)) {
                        $stubs[] = $stub;
                    }
                }
            }
            
            sort($stubs);
            return array_unique($stubs);
        } catch (\Exception) {
            return [];
        }
    }
    
    /**
     * Get stub files from a specific path.
     */
    public function getStubsFromPath(string $path): array
    {
        $stubs = [];
        
        if (!$this->filesystem->exists($path) || !$this->filesystem->isDirectory($path)) {
            return $stubs;
        }
        
        $files = $this->filesystem->files($path);
        foreach ($files as $file) {
            $fileName = is_string($file) ? $file : $file->getPathname();
            if (str_ends_with($fileName, '.stub')) {
                $stubs[] = basename($fileName);
            }
        }
        
        // Also check subdirectories
        $directories = $this->filesystem->directories($path);
        foreach ($directories as $directory) {
            $subFiles = $this->filesystem->files($directory);
            $directoryName = basename((string) $directory);
            foreach ($subFiles as $file) {
                $fileName = is_string($file) ? $file : $file->getPathname();
                if (str_ends_with($fileName, '.stub')) {
                    $stubFileName = basename($fileName);
                    $relativePath = $directoryName . '/' . $stubFileName;
                    $stubs[] = $relativePath;
                }
            }
        }
        
        return $stubs;
    }

    /**
     * Discover and register new stub files from the configured paths.
     * This method can be called to refresh the available stubs after
     * new files have been added to the file system.
     */
    public function discoverNewStubs(): array
    {
        return $this->getAvailableStubs();
    }

    /**
     * Check if a stub file has been added since the last check.
     * This enables dynamic discovery of new stub files.
     */
    public function hasNewStubs(array $previousStubs): bool
    {
        $currentStubs = $this->getAvailableStubs();
        return count($currentStubs) > count($previousStubs) || 
               array_diff($currentStubs, $previousStubs) !== [];
    }

    /**
     * Get newly added stub files since the provided list.
     */
    public function getNewStubs(array $previousStubs): array
    {
        $currentStubs = $this->getAvailableStubs();
        return array_diff($currentStubs, $previousStubs);
    }
}