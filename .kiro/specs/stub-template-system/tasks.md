# Implementation Plan

- [x] 1. Create stub template engine infrastructure
  - Create StubTemplateEngine class with core orchestration methods
  - Create StubFileLoader class for loading stub files from filesystem
  - Create StubProcessor class for variable replacement and template processing
  - Set up dependency injection and service binding in service provider
  - _Requirements: 1.1, 4.3, 5.3_

- [x] 1.1 Write property test for template loading from external files
  - **Property 1: Template loading from external files**
  - **Validates: Requirements 1.1**

- [x] 2. Create stub file directory structure and extract templates
  - Create stubs directory structure (php/, config/, composer/, docs/, routes/)
  - Extract service provider template from PackageGeneratorCommand to service-provider.stub
  - Extract main class template to main-class.stub
  - Extract composer.json template to composer.json.stub
  - _Requirements: 1.1, 4.1, 4.2_

- [x] 2.1 Write property test for consistent organization and naming
  - **Property 4: Consistent organization and naming**
  - **Validates: Requirements 2.1, 4.1, 4.2**

- [x] 3. Implement variable replacement system
  - Create standardized variable array with all package/vendor name transformations
  - Implement placeholder variable replacement in StubProcessor
  - Add support for kebab-case and StudlyCase transformations
  - Handle escaped namespace variables for composer.json
  - _Requirements: 1.3, 2.2, 2.3, 2.5_

- [x] 3.1 Write property test for complete variable replacement
  - **Property 3: Complete variable replacement**
  - **Validates: Requirements 1.3, 2.2, 2.3, 2.5**

- [x] 4. Extract remaining templates to stub files
  - Extract config file template to config.stub
  - Extract route file template to web.stub
  - Extract README template to readme.stub
  - Extract LICENSE template to license.stub
  - _Requirements: 1.1, 4.1_

- [x] 5. Extract test-related templates
  - Extract TestCase template to test-case.stub
  - Extract example test template to example-test.stub
  - Extract phpunit.xml template to phpunit.stub
  - Add conditional processing for --with-tests option
  - _Requirements: 1.1, 3.2, 5.4_

- [x] 5.1 Write property test for conditional content processing
  - **Property 10: Conditional content processing**
  - **Validates: Requirements 5.4**

- [x] 6. Refactor PackageGeneratorCommand to use template engine
  - Replace hardcoded template strings with StubTemplateEngine calls
  - Update createServiceProvider method to use stub files
  - Update createComposerJson method to use stub files
  - Update createReadmeMd and createLicenseMd methods to use stub files
  - _Requirements: 1.1, 3.1_

- [x] 6.1 Write property test for backward compatibility preservation
  - **Property 5: Backward compatibility preservation**
  - **Validates: Requirements 3.1, 3.2, 3.3, 3.5**

- [x] 7. Refactor test file generation methods
  - Update createTestFiles method to use stub files
  - Ensure --with-tests option works identically to before
  - Maintain same directory structure and file organization
  - _Requirements: 3.2, 5.4_

- [x] 8. Implement error handling and validation
  - Add stub file existence validation in StubFileLoader
  - Implement graceful error handling for missing stub files
  - Add template syntax validation in StubProcessor
  - Create informative error messages for common failure scenarios
  - _Requirements: 1.4, 1.5, 2.4_

- [x] 8.1 Write property test for required file validation
  - **Property 7: Required file validation**
  - **Validates: Requirements 4.5**

- [x] 8.2 Write property test for template integrity validation
  - **Property 11: Template integrity validation**
  - **Validates: Requirements 5.5**

- [x] 9. Add configurable path support
  - Make stub base directory configurable in StubFileLoader
  - Add configuration option for custom stub paths
  - Implement relative path resolution from configurable base
  - _Requirements: 4.3, 5.3_

- [x] 9.1 Write property test for configurable path resolution
  - **Property 6: Configurable path resolution**
  - **Validates: Requirements 4.3**

- [x] 10. Implement extensibility features
  - Add automatic stub file discovery in StubFileLoader
  - Support for custom template selection via configuration
  - Enable adding new stub files without code changes
  - _Requirements: 5.1, 5.2, 5.3_

- [x] 10.1 Write property test for extensibility through discovery
  - **Property 8: Extensibility through discovery**
  - **Validates: Requirements 5.1, 5.2**

- [x] 10.2 Write property test for configurable template selection
  - **Property 9: Configurable template selection**
  - **Validates: Requirements 5.3**

- [x] 11. Checkpoint - Ensure all tests pass
  - Ensure all tests pass, ask the user if questions arise.

- [x] 11.1 Write property test for dynamic template updates
  - **Property 2: Dynamic template updates**
  - **Validates: Requirements 1.2**

- [x] 12. Update package configuration and documentation
  - Update composer.json to include stub files in package distribution
  - Add stub directory to package file includes
  - Update any existing documentation to reflect new template system
  - _Requirements: 4.4_

- [x] 12.1 Write unit tests for edge cases
  - Test missing stub file scenarios
  - Test invalid template syntax handling
  - Test undefined variable scenarios
  - Test file permission errors
  - _Requirements: 1.4, 1.5, 2.4_

- [x] 13. Final integration testing and cleanup
  - Test complete package generation workflow with stub system
  - Verify all original functionality works identically
  - Clean up any unused code from original hardcoded implementation
  - _Requirements: 3.1, 3.2, 3.3, 3.5_

- [x] 14. Final Checkpoint - Ensure all tests pass
  - Ensure all tests pass, ask the user if questions arise.