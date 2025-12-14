<?php

return [
    /*
     |--------------------------------------------------------------------------
     | Package Generator Configuration
     |--------------------------------------------------------------------------
     |
     | This file contains configuration options for the Laravel Package Generator.
     |
     */

    /*
     |--------------------------------------------------------------------------
     | Stub Files Path
     |--------------------------------------------------------------------------
     |
     | This option controls the base directory where stub template files are
     | located. Set to null to use the package's default stubs directory,
     | or specify a custom path to use your own stub files.
     | Custom paths should be absolute or relative to the application root.
     |
     */
    'stubs_path' => null, // Uses package default: vendor/purwantoid/package-generator/stubs

    /*
     |--------------------------------------------------------------------------
     | Custom Stub Paths
     |--------------------------------------------------------------------------
     |
     | You can define custom paths for specific stub files. This allows you
     | to override individual templates while keeping the default location
     | for others. Keys should be stub names (without .stub extension).
     |
     */
    'custom_stub_paths' => [
        // 'service-provider' => '/path/to/custom/service-provider.stub',
        // 'main-class' => '/path/to/custom/main-class.stub',
    ],

    /*
     |--------------------------------------------------------------------------
     | Fallback to Default Stubs
     |--------------------------------------------------------------------------
     |
     | When enabled, if a stub file is not found in the configured stubs_path
     | or custom_stub_paths, the system will fall back to the default stubs
     | included with the package.
     |
     */
    'fallback_to_default' => true,
];