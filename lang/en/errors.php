<?php

return [
    'INVALID_ITEM' => [
        'no_name' => 'Enter a name in at least one language.',
        'name_too_long' => 'A name can have at most 150 characters.',
        'negative_amount' => 'An amount cannot be negative.',
        'unit_inactive' => 'The unit :unit is no longer in use.',
    ],
    'UNKNOWN_UNIT' => 'The unit :unit does not exist.',
    'SETTING_MISSING' => 'A setting needed to create the code is missing. Ask an administrator to check the settings.',
    'INVALID_UNIT_DEFINITION' => [
        'factor' => 'Enter a positive number with up to 8 decimals.',
        'base_factor' => 'The factor of a base unit is always 1.',
        'duplicate' => 'This code is already used.',
        'no_name' => 'Enter a name in at least one language.',
        'name_too_long' => 'A name can have at most 100 characters.',
        'bad_symbol' => 'Enter a symbol of up to 16 characters, without spaces.',
        'base_unit_inactive' => 'A base unit cannot be switched off.',
        'two_bases' => 'This category already has a base unit.',
        'no_base' => 'This category has no base unit.',
    ],
    'UNIT_IN_USE' => 'The factor cannot be changed because :items item(s) already use this unit.',
];
