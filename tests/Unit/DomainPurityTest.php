<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * app/Domain is pure PHP: no framework, no Eloquent, no facades, no clock,
 * no configuration lookups. Rules receive everything as arguments.
 */
final class DomainPurityTest extends TestCase
{
    public function test_the_domain_layer_does_not_depend_on_the_framework(): void
    {
        $root = dirname(__DIR__, 2) . '/app/Domain';
        $this->assertDirectoryExists($root);

        $checked = 0;

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $code = file_get_contents($file->getPathname());
            $name = str_replace('\\', '/', substr($file->getPathname(), strlen($root)));
            $checked++;

            $this->assertDoesNotMatchRegularExpression(
                '/^use (Illuminate|Carbon|App\\\\Models|App\\\\Http|App\\\\Actions|Database|Tests)\\\\/m',
                $code,
                "{$name} imports something outside the domain layer.",
            );
            $this->assertDoesNotMatchRegularExpression(
                '/\b(DB|Auth|Cache|Log|Config|Request|Session|Storage|Hash|Str|Arr|Carbon|Route|Gate|Event|Queue|Mail|Validator)::/',
                $code,
                "{$name} uses a facade or a framework helper class.",
            );
            $this->assertDoesNotMatchRegularExpression(
                '/\b(now|today|env|config|app|auth|request|session|cache|logger|abort|dispatch|event|resolve|report|rescue|tap)\(/',
                $code,
                "{$name} calls a global framework helper.",
            );
        }

        $this->assertGreaterThan(50, $checked);
    }
}
