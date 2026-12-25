<?php

declare(strict_types=1);

namespace App\Domain\Quality\Workflows;

use App\Domain\Quality\Enums\NonConformityStatus as S;
use App\Domain\Shared\Permission;
use App\Domain\Shared\StateMachine\TransitionRule;
use App\Domain\Shared\StateMachine\Workflow;

/**
 * Creation (status Open) is not a transition; it needs Permission::NC_OPEN.
 * For Investigating -> Resolved the "reason" of the context is the mandatory
 * resolution text.
 */
final class NonConformityWorkflow extends Workflow
{
    public static function rules(): array
    {
        return [
            new TransitionRule(S::Open, S::Investigating, [Permission::NC_INVESTIGATE]),
            new TransitionRule(S::Investigating, S::Resolved, [Permission::NC_RESOLVE], true),
            new TransitionRule(S::Resolved, S::Closed, [Permission::NC_CLOSE]),
        ];
    }
}
