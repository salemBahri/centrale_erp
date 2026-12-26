<?php

namespace App\Support\Http;

use App\Domain\Shared\Exceptions\DomainRuleException;
use Illuminate\Support\Facades\Lang;

/**
 * The text shown to a person when a business rule refuses something. The
 * interface translates by code (and by reason when the code has several):
 * errors.CODE.reason, then errors.CODE, then the exception's own message.
 */
final class DomainErrorMessage
{
    public static function for(DomainRuleException $e): string
    {
        $context = $e->context();
        $keys = [];

        if (isset($context['reason']) && is_string($context['reason'])) {
            $keys[] = "errors.{$e->errorCode()}.{$context['reason']}";
        }

        $keys[] = "errors.{$e->errorCode()}";

        $replace = [];
        foreach ($context as $name => $value) {
            if (is_scalar($value)) {
                $replace[$name] = (string) $value;
            }
        }

        foreach ($keys as $key) {
            if (Lang::has($key)) {
                $text = __($key, $replace);

                if (is_string($text)) {
                    return $text;
                }
            }
        }

        return $e->getMessage();
    }
}
