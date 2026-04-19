<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Use temp directory for view compilation if storage isn't writable
        $viewsPath = storage_path('framework/views');
        if (!is_writable($viewsPath)) {
            $tmpViews = sys_get_temp_dir() . '/civis_test_views';
            if (!is_dir($tmpViews)) {
                mkdir($tmpViews, 0777, true);
            }
            config(['view.compiled' => $tmpViews]);
        }
    }
}
