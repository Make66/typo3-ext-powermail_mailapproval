<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'Powermail Mail Approval',
    'description' => 'Backend module for approving powermail submissions before they appear in the frontend',
    'category' => 'plugin',
    'author' => 'Taketool',
    'author_email' => '',
    'state' => 'stable',
    'version' => '13.0.1',
    'constraints' => [
        'depends' => [
            'typo3' => '13.4.0-13.4.99',
            'powermail' => '13.4.0-13.99.99',
        ],
        'conflicts' => [],
        'suggests' => [],
    ],
];
