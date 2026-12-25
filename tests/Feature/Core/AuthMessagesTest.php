<?php

namespace Tests\Feature\Core;

use Tests\TestCase;

class AuthMessagesTest extends TestCase
{
    public function test_the_php_translation_files_exist_for_french_and_arabic(): void
    {
        foreach (['fr', 'ar'] as $locale) {
            $this->assertFileExists(lang_path("{$locale}/auth.php"));
        }
    }

    public function test_the_auth_messages_are_translated(): void
    {
        app()->setLocale('fr');
        $this->assertSame('Ces identifiants ne correspondent pas à nos enregistrements.', trans('auth.failed'));

        app()->setLocale('ar');
        $this->assertSame('بيانات الاعتماد هذه لا تتطابق مع سجلاتنا.', trans('auth.failed'));
    }
}
