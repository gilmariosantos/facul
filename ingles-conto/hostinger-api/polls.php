<?php
/* ============================================================
 * PERGUNTAS — os ids (q1, q2...) são usados nos slides.
 * 'correct' = índice da resposta certa (0 = primeira opção).
 * Sem 'correct' = pergunta de opinião (não vale pontos).
 * Pontos: resposta certa vale de 500 a 1000 (quanto mais rápido, mais pontos).
 * ============================================================ */
return [
    'q1' => [
        'question' => 'What happened to the motorbike?',
        'options'  => ['Someone stole it', 'The police took it', 'Marcos forgot something', 'Aliens took it'],
        'correct'  => 2,
    ],
    'q2' => [
        'question' => 'Have you ever forgotten something like this?',
        'options'  => ['Yes', 'No', 'Every week!'],
    ],
    'q3' => [
        'question' => 'How many classmates helped Marcos?',
        'options'  => ['Four', 'Eight', 'Twelve', 'Twenty'],
        'correct'  => 1,
    ],
    'q4' => [
        'question' => 'How long did they look for the motorbike?',
        'options'  => ['Five minutes', 'Twenty minutes', 'One hour', 'All night'],
        'correct'  => 1,
    ],
    'q5' => [
        'question' => 'Where was the motorbike?',
        'options'  => ['Under the tree', 'At the police station', 'At the mechanic’s', 'At the RU'],
        'correct'  => 2,
    ],
];
