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
    'INVALID_WAREHOUSE' => [
        'bad_code' => 'Utilisez de 2 à 10 lettres ou chiffres.',
        'duplicate_code' => 'Ce code est déjà utilisé.',
        'no_name' => 'Saisissez un nom de 150 caractères au maximum.',
        'name_too_long' => 'Saisissez un nom de 150 caractères au maximum.',
        'default_missing' => "L'entrepôt de réception par défaut n'existe pas. Choisissez-en un autre.",
        'default_inactive' => "Un entrepôt qui n'est plus utilisé ne peut pas être l'entrepôt de réception par défaut.",
        'default_wrong_kind' => "Seul un entrepôt qui contient le stock propre de la société peut être l'entrepôt de réception par défaut.",
        'is_default' => "C'est l'entrepôt de réception par défaut : choisissez-en un autre avant de le désactiver.",
    ],
    'INVALID_PARTY' => [
        'empty' => 'Ce champ est obligatoire.',
        'too_long' => 'Ce texte est trop long.',
        'bad_format' => "Cette valeur n'est pas écrite correctement.",
        'bad_prefix' => 'Le préfixe du code doit avoir de 1 à 6 majuscules ou chiffres. Demandez à un administrateur de vérifier les paramètres.',
        'bad_width' => "La largeur du numéro de code n'est pas valide. Demandez à un administrateur de vérifier les paramètres.",
        'bad_sequence' => "Le numéro de code n'est pas valide. Demandez à un administrateur de vérifier les paramètres.",
    ],
];
