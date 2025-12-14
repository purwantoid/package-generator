<?php

declare(strict_types=1);

namespace PurwantoId\PackageGenerator\Tests\Property;

use PurwantoId\PackageGenerator\StubProcessor;
use PHPUnit\Framework\TestCase;

/**
 * **Feature: stub-template-system, Property 10: Conditional content processing**
 * **Validates: Requirements 5.4**
 */
class ConditionalContentProcessingPropertyTest extends TestCase
{
    private StubProcessor $processor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->processor = new StubProcessor();
    }

    /**
     * Property: For any template containing conditional content markers, 
     * processing should include or exclude content based on command options like --with-tests
     */
    public function test_conditional_content_processing_property(): void
    {
        for ($i = 0; $i < 100; $i++) {
            // Generate random template with conditional blocks
            $conditionalContent = $this->generateRandomContent();
            $nonConditionalContent = $this->generateRandomContent();
            $conditionVariable = $this->generateRandomConditionVariable();
            
            $template = $nonConditionalContent . 
                       sprintf('{{#%s}}', $conditionVariable) . 
                       $conditionalContent . 
                       sprintf('{{/%s}}', $conditionVariable) . 
                       $nonConditionalContent;

            // Test with condition true
            $variablesTrue = [
                $conditionVariable => true,
                'OTHER_VAR' => 'other_value'
            ];
            
            $resultTrue = $this->processor->process($template, $variablesTrue);
            
            // Should contain both conditional and non-conditional content
            $this->assertStringContainsString($conditionalContent, $resultTrue, 
                "When condition is true, conditional content should be included");
            $this->assertStringContainsString($nonConditionalContent, $resultTrue,
                "Non-conditional content should always be included");
            
            // Test with condition false
            $variablesFalse = [
                $conditionVariable => false,
                'OTHER_VAR' => 'other_value'
            ];
            
            $resultFalse = $this->processor->process($template, $variablesFalse);
            
            // Should not contain conditional content but should contain non-conditional
            $this->assertStringNotContainsString($conditionalContent, $resultFalse,
                "When condition is false, conditional content should be excluded");
            $this->assertStringContainsString($nonConditionalContent, $resultFalse,
                "Non-conditional content should always be included");
            
            // Test with condition missing (should be treated as false)
            $variablesMissing = [
                'OTHER_VAR' => 'other_value'
            ];
            
            $resultMissing = $this->processor->process($template, $variablesMissing);
            
            // Should not contain conditional content
            $this->assertStringNotContainsString($conditionalContent, $resultMissing,
                "When condition variable is missing, conditional content should be excluded");
            $this->assertStringContainsString($nonConditionalContent, $resultMissing,
                "Non-conditional content should always be included");
        }
    }

    private function generateRandomContent(): string
    {
        $contents = [
            'test content',
            'some random text',
            'namespace App\\Test;',
            'class TestClass {}',
            '// This is a comment',
            'function testFunction() {}',
            '$variable = "value";',
            'use Some\\Namespace;'
        ];
        
        return $contents[array_rand($contents)] . '_' . random_int(1000, 9999);
    }

    private function generateRandomConditionVariable(): string
    {
        $variables = [
            'WITH_TESTS',
            'WITH_DOCS',
            'WITH_CONFIG',
            'ENABLE_FEATURE',
            'INCLUDE_ROUTES'
        ];
        
        return $variables[array_rand($variables)];
    }
}