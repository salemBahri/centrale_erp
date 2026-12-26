<?php

return [
    'INVALID_ITEM' => [
        'no_name' => 'Saisissez un nom dans au moins une langue.',
        'name_too_long' => 'Un nom peut avoir 150 caractères au maximum.',
        'negative_amount' => 'Un montant ne peut pas être négatif.',
        'unit_inactive' => "L'unité :unit n'est plus utilisée.",
    ],
    'UNKNOWN_UNIT' => "L'unité :unit n'existe pas.",
    'SETTING_MISSING' => 'Un paramètre nécessaire à la création du code est absent. Demandez à un administrateur de vérifier les paramètres.',
    'INVALID_UNIT_DEFINITION' => [
        'factor' => 'Saisissez un nombre positif avec 8 décimales au maximum.',
        'base_factor' => "Le facteur d'une unité de base est toujours 1.",
        'duplicate' => 'Ce code est déjà utilisé.',
        'no_name' => 'Saisissez un nom dans au moins une langue.',
        'name_too_long' => 'Un nom peut avoir 100 caractères au maximum.',
        'bad_symbol' => 'Saisissez un symbole de 16 caractères au maximum, sans espaces.',
        'base_unit_inactive' => 'Une unité de base ne peut pas être désactivée.',
        'two_bases' => 'Cette catégorie a déjà une unité de base.',
        'no_base' => "Cette catégorie n'a pas d'unité de base.",
    ],
    'UNIT_IN_USE' => 'Le facteur ne peut plus être modifié car :items article(s) utilisent déjà cette unité.',
];
