<?php

declare(strict_types=1);

namespace PurwantoId\PackageGenerator;

use Illuminate\Support\Str;
use InvalidArgumentException;

class StubProcessor
{
    /**
     * Create standardized variable array with all package/vendor name transformations.
     */
    public function createStandardizedVariables(string $packageName, string $vendorName, array $options = []): array
    {
        $packageNameKebab = Str::kebab($packageName);
        $vendorNameKebab = Str::kebab($vendorName);
        $packageNameStudly = Str::studly($packageName);
        $vendorNameStudly = Str::studly($vendorName);
        
        $namespace = $vendorNameStudly . '\\' . $packageNameStudly;
        $namespaceEscaped = $vendorNameStudly . '\\\\' . $packageNameStudly;
        $composerName = $vendorNameKebab . '/' . $packageNameKebab;
        
        return [
            'PACKAGE_NAME' => $packageName,
            'PACKAGE_NAME_KEBAB' => $packageNameKebab,
            'PACKAGE_NAME_STUDLY' => $packageNameStudly,
            'VENDOR_NAME' => $vendorName,
            'VENDOR_NAME_KEBAB' => $vendorNameKebab,
            'VENDOR_NAME_STUDLY' => $vendorNameStudly,
            'NAMESPACE' => $namespace,
            'NAMESPACE_ESCAPED' => $namespaceEscaped,
            'COMPOSER_NAME' => $composerName,
            'CLASS_NAME' => $packageNameStudly,
            'SERVICE_PROVIDER_CLASS' => $packageNameStudly . 'ServiceProvider',
            'CURRENT_YEAR' => date('Y'),
            'WITH_TESTS' => $options['with_tests'] ?? false,
        ];
    }

    /**
     * Process a template by replacing placeholder variables.
     */
    public function process(string $template, array $variables): string
    {
        $processed = $template;
        
        // Process conditional blocks first
        $processed = $this->processConditionalBlocks($processed, $variables);
        
        // Then replace regular variables
        foreach ($variables as $key => $value) {
            $placeholder = '{{' . $key . '}}';
            $processed = str_replace($placeholder, (string) $value, $processed);
        }
        
        return $processed;
    }

    /**
     * Process conditional blocks in templates based on variables.
     */
    protected function processConditionalBlocks(string $template, array $variables): string
    {
        // Process {{#WITH_TESTS}} ... {{/WITH_TESTS}} blocks
        $pattern = '/\{\{#(\w+)\}\}(.*?)\{\{\/\1\}\}/s';
        
        return preg_replace_callback($pattern, function (array $matches) use ($variables): string {
            $condition = $matches[1];
            $content = $matches[2];
            
            // Check if the condition variable exists and is truthy
            if (isset($variables[$condition]) && $variables[$condition]) {
                return $content;
            }
            
            return '';
        }, $template);
    }

    /**
     * Validate that all required variables are provided for a template.
     * Returns an array of missing variables.
     */
    public function validateVariables(string $template, array $variables): array
    {
        $requiredVariables = $this->getRequiredVariables($template);
        $providedVariables = array_keys($variables);
        
        return array_diff($requiredVariables, $providedVariables);
    }

    /**
     * Extract all required variables from a template.
     */
    public function getRequiredVariables(string $template): array
    {
        $matches = [];
        preg_match_all('/\{\{([^}]+)\}\}/', $template, $matches);
        
        return array_unique($matches[1] ?? []);
    }

    /**
     * Validate template syntax and structure.
     */
    public function validateTemplateSyntax(string $template): array
    {
        $errors = [];
        
        // Check for malformed placeholders
        $errors = array_merge($errors, $this->validatePlaceholderSyntax($template));
        
        // Check for unmatched conditional blocks
        $errors = array_merge($errors, $this->validateConditionalBlocks($template));
        
        // Check for invalid variable names
        $errors = array_merge($errors, $this->validateVariableNames($template));
        
        return $errors;
    }

    /**
     * Validate placeholder syntax in template.
     */
    private function validatePlaceholderSyntax(string $template): array
    {
        $errors = [];
        $lines = explode("\n", $template);
        
        foreach ($lines as $lineNumber => $line) {
            $lineNum = $lineNumber + 1;
            
            // Check for incomplete opening braces (but not in JSON context)
            // Allow single braces in JSON-like contexts
            if (preg_match('/\{(?!\{)/', $line) && !$this->isJsonContext($line)) {
                $errors[] = sprintf("Line %d: Found incomplete opening brace '{'. Use '{{' for placeholders.", $lineNum);
            }
            
            // Check for incomplete closing braces (but not in JSON context)
            // Allow single braces in JSON-like contexts
            if (preg_match('/(?<!\})\}/', $line) && !$this->isJsonContext($line)) {
                $errors[] = sprintf("Line %d: Found incomplete closing brace '}'. Use '}}' for placeholders.", $lineNum);
            }
            
            // Check for unclosed placeholders ({{ without matching }})
            $openCount = substr_count($line, '{{');
            $closeCount = substr_count($line, '}}');
            if ($openCount > $closeCount) {
                $errors[] = sprintf("Line %d: Unclosed placeholder. Missing closing '}}'.", $lineNum);
            }
            
            if (preg_match('/^[^{]*\}\}/', $line)) {
                $errors[] = sprintf("Line %d: Closing placeholder without opening. Missing opening '{{'", $lineNum);
            }
            
            // Check for empty placeholders
            if (preg_match('/\{\{\s*\}\}/', $line)) {
                $errors[] = sprintf('Line %d: Empty placeholder found. Placeholders must contain variable names.', $lineNum);
            }
            
            // Check for nested placeholders
            if (preg_match('/\{\{[^}]*\{\{/', $line)) {
                $errors[] = sprintf('Line %d: Nested placeholders are not allowed.', $lineNum);
            }
        }
        
        return $errors;
    }

    /**
     * Validate conditional block syntax.
     */
    private function validateConditionalBlocks(string $template): array
    {
        $errors = [];
        $openBlocks = [];
        $lines = explode("\n", $template);
        
        foreach ($lines as $lineNumber => $line) {
            $lineNum = $lineNumber + 1;
            
            // Find opening conditional blocks
            if (preg_match('/\{\{#(\w*)\}\}/', $line, $matches)) {
                $condition = $matches[1];
                if ($condition === '' || $condition === '0') {
                    $errors[] = sprintf("Line %d: Empty condition in opening conditional block '{{#}}'.", $lineNum);
                } else {
                    $openBlocks[] = [
                        'condition' => $condition,
                        'line' => $lineNum
                    ];
                }
            }
            
            // Find closing conditional blocks
            if (preg_match('/\{\{\/(\w*)\}\}/', $line, $matches)) {
                $condition = $matches[1];
                
                if ($condition === '' || $condition === '0') {
                    $errors[] = sprintf("Line %d: Empty condition in closing conditional block '{{/}}'.", $lineNum);
                } elseif ($openBlocks === []) {
                    $errors[] = sprintf("Line %d: Closing conditional block '{{/%s}}' without matching opening block.", $lineNum, $condition);
                } else {
                    $lastBlock = array_pop($openBlocks);
                    if ($lastBlock['condition'] !== $condition) {
                        $errors[] = sprintf("Line %d: Mismatched conditional block. Expected '{{/%s}}' but found '{{/%s}}'.", $lineNum, $lastBlock['condition'], $condition);
                        // Put it back for further validation
                        $openBlocks[] = $lastBlock;
                    }
                }
            }
            
            // Check for malformed conditional syntax
            if (preg_match('/\{\{#[^}]*$/', $line)) {
                $errors[] = sprintf('Line %d: Unclosed conditional opening block.', $lineNum);
            }
            
            if (preg_match('/\{\{\/[^}]*$/', $line)) {
                $errors[] = sprintf('Line %d: Unclosed conditional closing block.', $lineNum);
            }
        }
        
        // Check for unclosed blocks
        foreach ($openBlocks as $block) {
            $errors[] = sprintf("Line %d: Unclosed conditional block '{{#%s}}'. Missing closing '{{/%s}}'.", $block['line'], $block['condition'], $block['condition']);
        }
        
        return $errors;
    }

    /**
     * Validate variable names in placeholders.
     */
    private function validateVariableNames(string $template): array
    {
        $errors = [];
        $matches = [];
        
        // Find all placeholders
        preg_match_all('/\{\{([^}]+)\}\}/', $template, $matches, PREG_OFFSET_CAPTURE);
        
        foreach ($matches[1] as $match) {
            $variableName = trim($match[0]);
            $position = $match[1];

            // Calculate line number
            $lineNumber = substr_count(substr($template, 0, $position), "\n") + 1;
            // Skip conditional block markers
            if (str_starts_with($variableName, '#')) {
                continue;
            }

            if (str_starts_with($variableName, '/')) {
                continue;
            }

            // Check for empty variable names
            if ($variableName === '' || $variableName === '0') {
                $errors[] = sprintf('Line %d: Empty variable name in placeholder.', $lineNumber);
                continue;
            }

            // Check for invalid variable name format
            if (!preg_match('/^[A-Z][A-Z0-9_]*$/', $variableName)) {
                $errors[] = sprintf("Line %d: Invalid variable name '%s'. Variable names must start with a letter and contain only uppercase letters, numbers, and underscores.", $lineNumber, $variableName);
            }

            // Check for reserved words or patterns
            $reservedPatterns = ['IF', 'ELSE', 'ENDIF', 'FOR', 'ENDFOR', 'WHILE', 'ENDWHILE'];
            if (in_array($variableName, $reservedPatterns)) {
                $errors[] = sprintf("Line %d: Variable name '%s' is reserved and cannot be used.", $lineNumber, $variableName);
            }
        }
        
        return $errors;
    }

    /**
     * Check if a line appears to be in a JSON context where single braces are valid.
     */
    private function isJsonContext(string $line): bool
    {
        // Simple heuristics to detect JSON-like content
        $trimmed = trim($line);

        // JSON object/array patterns
        if (preg_match('/^\s*[{\[]/', $trimmed) || preg_match('/[}\]]\s*,?\s*$/', $trimmed)) {
            return true;
        }

        // JSON key-value patterns
        if (preg_match('/^\s*"[^"]*"\s*:\s*/', $trimmed)) {
            return true;
        }

        // JSON array/object closing
        if (preg_match('/^\s*[}\]]\s*$/', $trimmed)) {
            return true;
        }

        // Check if line contains JSON-like structure with quotes and colons
        return (bool) preg_match('/"[^"]*"\s*:\s*[^{]*[{}]/', $trimmed);
    }
}