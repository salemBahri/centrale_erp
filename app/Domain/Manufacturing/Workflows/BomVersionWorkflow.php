<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Workflows;

use App\Domain\Manufacturing\Enums\BomVersionStatus as S;
use App\Domain\Shared\Permission;
use App\Domain\Shared\StateMachine\TransitionRule;
use App\Domain\Shared\StateMachine\Workflow;

final class BomVersionWorkflow extends Workflow
{
    public const FACT_HAS_LINES = 'has_lines';

    public static function rules(): array
    {
        return [
            new TransitionRule(S::Draft, S::Approved, [Permission::BOM_APPROVE], false, [self::FACT_HAS_LINES]),
            new TransitionRule(S::Approved, S::Archived, [Permission::BOM_APPROVE]),
        ];
    }
}
