<?php

declare(strict_types=1);

namespace App\Domain\Sales\Workflows;

use App\Domain\Sales\Enums\QuoteStatus as S;
use App\Domain\Shared\Permission;
use App\Domain\Shared\StateMachine\TransitionRule;
use App\Domain\Shared\StateMachine\Workflow;

final class QuoteWorkflow extends Workflow
{
    public const FACT_HAS_LINES = 'has_lines';
    public const FACT_ALL_LINES_PRICED = 'all_lines_priced';

    public static function rules(): array
    {
        return [
            new TransitionRule(S::Draft, S::Sent, [Permission::QUOTE_MANAGE], false, [self::FACT_HAS_LINES, self::FACT_ALL_LINES_PRICED]),
            new TransitionRule(S::Sent, S::Accepted, [Permission::QUOTE_ACCEPT]),
            new TransitionRule(S::Sent, S::Rejected, [Permission::QUOTE_MANAGE]),
            // system: validity date passed
            new TransitionRule(S::Sent, S::Expired),
        ];
    }
}
