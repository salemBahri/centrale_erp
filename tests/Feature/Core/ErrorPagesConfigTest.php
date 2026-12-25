<?php

namespace Tests\Feature\Core;

use Tests\TestCase;

class ErrorPagesConfigTest extends TestCase
{
    public function test_friendly_error_pages_are_off_in_the_testing_environment(): void
    {
        $this->assertSame('testing', app()->environment());
        $this->assertFalse(config('rabt.error_pages'));
    }
}
