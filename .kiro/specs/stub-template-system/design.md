# Stub Template System Design

## Overview

This design refactors the Laravel Package Generator from hardcoded template strings to a flexible stub file system. The solution introduces a dedicated template engine that loads external stub files, processes placeholder variables, and generates package files. This approach improves maintainability, enables easy customization, and provides a foundation for future extensibility.

## Architecture

The system follows a layered architecture with clear separation of concerns:

```
PackageGeneratorCommand
    ↓
StubTemplateEngine
    ↓
StubFileLoader → StubProcessor → FileGenerator
```

### Core Components

1. **StubTemplateEngine**: Central orchestrator that coordinates template loading and processing
2. **StubFileLoader**: Responsible for locating and loading stub files from the filesystem
3. **StubProcessor**: Handles placeholder variable replacement and template processing
4. **FileGenerator**: Creates the final package files from processed templates

## Components and Interfaces

### StubTemplateEngine

```php
class StubTemplateEngine
{
    public function __construct(StubFileLoader $loader, StubProcessor $processor)
    public function generateFile(string $stubName, array $variables, string $outputPath): void
    public function processTemplate(string $stubName, array $variables): string
    public function validateStubExists(string $stubName): bool
}
```

### StubFileLoader

```php
class StubFileLoader
{
    public function __construct(string $stubsPath)
    public function load(string $stubName): string
    public function exists(string $stubName): bool
    public function getStubPath(string $stubName): string
}
```

### StubProcessor

```php
class StubProcessor
{
    public function process(string $template, array $variables): string
    public function validateVariables(string $template, array $variables): array
    public function getRequiredVariables(string $template): array
}
```

## Data Models

### Template Variables

The system uses a standardized set of variables available to all stub files:

```php
[
    'PACKAGE_NAME_KEBAB' => 'my-package',
    'PACKAGE_NAME_STUDLY' => 'MyPackage', 
    'VENDOR_NAME_KEBAB' => 'my-vendor',
    'VENDOR_NAME_STUDLY' => 'MyVendor',
    'NAMESPACE' => 'MyVendor\\MyPackage',
    'NAMESPACE_ESCAPED' => 'MyVendor\\\\MyPackage',
    'COMPOSER_NAME' => 'my-vendor/my-package',
    'CURRENT_YEAR' => '2024',
    'WITH_TESTS' => true|false
]
```

### Stub File Structure

```
stubs/
├── php/
│   ├── service-provider.stub
│   ├── main-class.stub
│   └── test-case.stub
├── config/
│   └── config.stub
├── composer/
│   └── composer.json.stub
├── docs/
│   ├── readme.stub
│   └── license.stub
└── routes/
    └── web.stub
```

## Correctness Properties

*A property is a characteristic or behavior that should hold true across all valid executions of a system-essentially, a formal statement about what the system should do. Properties serve as the bridge between human-readable specifications and machine-verifiable correctness guarantees.*

### Property Reflection

After reviewing all properties identified in the prework, several can be consolidated to eliminate redundancy:

- Properties 3.1, 3.2, 3.3, and 3.5 all test backward compatibility and can be combined into a comprehensive backward compatibility property
- Properties 2.1, 4.1, and 4.2 all relate to consistency and organization and can be consolidated
- Properties 1.3, 2.2, and 2.3 all test variable processing and can be combined into a comprehensive variable replacement property

**Property 1: Template loading from external files**
*For any* package generation request, all generated file content should come from external stub files rather than hardcoded strings in the command class
**Validates: Requirements 1.1**

**Property 2: Dynamic template updates**
*For any* stub file modification, subsequent package generation should reflect the updated template content without requiring code changes
**Validates: Requirements 1.2**

**Property 3: Complete variable replacement**
*For any* stub file containing placeholder variables, processing should replace all variables with appropriate values and preserve all non-variable content exactly
**Validates: Requirements 1.3, 2.2, 2.3, 2.5**

**Property 4: Consistent organization and naming**
*For any* stub file in the template repository, it should follow consistent naming conventions and be organized in logical subdirectories based on file type
**Validates: Requirements 2.1, 4.1, 4.2**

**Property 5: Backward compatibility preservation**
*For any* package generation with identical parameters, the output should be functionally equivalent before and after refactoring, including file structure, content, and command behavior
**Validates: Requirements 3.1, 3.2, 3.3, 3.5**

**Property 6: Configurable path resolution**
*For any* configured stub base directory, the template engine should correctly locate and load all stub files using relative paths from that directory
**Validates: Requirements 4.3**

**Property 7: Required file validation**
*For any* package generation attempt, the system should validate that all required stub files are present before processing
**Validates: Requirements 4.5**

**Property 8: Extensibility through discovery**
*For any* new stub file added to the template repository, the system should automatically discover and make it available for use without code modifications
**Validates: Requirements 5.1, 5.2**

**Property 9: Configurable template selection**
*For any* configuration specifying which stub files to use, the package generator should use only the configured templates for generation
**Validates: Requirements 5.3**

**Property 10: Conditional content processing**
*For any* template containing conditional content markers, processing should include or exclude content based on command options like --with-tests
**Validates: Requirements 5.4**

**Property 11: Template integrity validation**
*For any* stub file, the template engine should provide mechanisms to verify the file contains valid syntax and required structure
**Validates: Requirements 5.5**

## Error Handling

The system implements comprehensive error handling for common failure scenarios:

### Missing Stub Files
- Validate all required stub files exist before processing
- Provide clear error messages indicating which files are missing
- Suggest resolution steps (e.g., reinstalling the package)

### Invalid Template Syntax
- Detect malformed placeholder variables during processing
- Report the specific stub file and line containing errors
- Provide examples of correct syntax

### Variable Resolution Failures
- Identify undefined variables referenced in templates
- Offer suggestions for missing variables or use sensible defaults
- Maintain a registry of all available variables for validation

### File System Errors
- Handle permissions issues when reading stub files or writing output
- Provide informative messages for disk space or access problems
- Implement graceful degradation where possible

## Testing Strategy

The testing approach combines unit testing for specific functionality with property-based testing for universal correctness guarantees.

### Unit Testing Approach
- Test specific stub file loading scenarios
- Verify error handling for edge cases (missing files, invalid syntax)
- Test integration between components
- Validate specific variable replacement examples

### Property-Based Testing Approach
- Use **PHPUnit with Pest** for property-based testing framework
- Configure each property test to run a minimum of **100 iterations**
- Generate random package names, vendor names, and option combinations
- Verify universal properties hold across all valid inputs

**Property-based testing requirements:**
- Each property test must be tagged with: `**Feature: stub-template-system, Property {number}: {property_text}**`
- Tests should generate diverse input combinations to thoroughly exercise the system
- Properties must validate behavior across the entire input space, not just specific examples
- Each correctness property must be implemented by exactly one property-based test

### Test Organization
- Unit tests in `tests/Unit/` directory
- Property-based tests in `tests/Property/` directory  
- Integration tests in `tests/Feature/` directory
- Test utilities and generators in `tests/Support/` directory

The dual testing approach ensures both concrete functionality and universal correctness properties are validated, providing comprehensive coverage for the stub template system.