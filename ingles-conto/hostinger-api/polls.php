<?php
/* ============================================================
 * PERGUNTAS — os ids (q1, q2...) são usados nos slides.
 * 'correct' = índice da resposta certa (0 = primeira opção).
 * Sem 'correct' = pergunta de opinião (não vale pontos).
 * 'i18n' = traduções (pt, es) da pergunta e das opções, na mesma ordem.
 * Pontos: resposta certa vale de 500 a 1000 (quanto mais rápido, mais pontos).
 * ============================================================ */
return [
    'q1' => [
        'question' => 'What happened to the motorbike?',
        'options'  => ['Someone stole it', 'The police took it', 'Marcos forgot something', 'Aliens took it'],
        'correct'  => 2,
        'i18n'     => [
            'pt' => ['question' => 'O que aconteceu com a moto?', 'options' => ['Alguém roubou', 'A polícia levou', 'O Marcos esqueceu algo', 'Os alienígenas levaram']],
            'es' => ['question' => '¿Qué pasó con la moto?', 'options' => ['Alguien la robó', 'La policía se la llevó', 'Marcos olvidó algo', 'Los extraterrestres se la llevaron']],
        ],
    ],
    'q2' => [
        'question' => 'Have you ever forgotten something like this?',
        'options'  => ['Yes', 'No', 'Every week!'],
        'i18n'     => [
            'pt' => ['question' => 'Você já esqueceu algo assim?', 'options' => ['Sim', 'Não', 'Toda semana!']],
            'es' => ['question' => '¿Alguna vez olvidaste algo así?', 'options' => ['Sí', 'No', '¡Cada semana!']],
        ],
    ],
    'q3' => [
        'question' => 'How many classmates helped Marcos?',
        'options'  => ['Four', 'Eight', 'Twelve', 'Twenty'],
        'correct'  => 1,
        'i18n'     => [
            'pt' => ['question' => 'Quantos colegas ajudaram o Marcos?', 'options' => ['Quatro', 'Oito', 'Doze', 'Vinte']],
            'es' => ['question' => '¿Cuántos compañeros ayudaron a Marcos?', 'options' => ['Cuatro', 'Ocho', 'Doce', 'Veinte']],
        ],
    ],
    'q4' => [
        'question' => 'How long did they look for the motorbike?',
        'options'  => ['Five minutes', 'Twenty minutes', 'One hour', 'All night'],
        'correct'  => 1,
        'i18n'     => [
            'pt' => ['question' => 'Por quanto tempo procuraram a moto?', 'options' => ['Cinco minutos', 'Vinte minutos', 'Uma hora', 'A noite toda']],
            'es' => ['question' => '¿Cuánto tiempo buscaron la moto?', 'options' => ['Cinco minutos', 'Veinte minutos', 'Una hora', 'Toda la noche']],
        ],
    ],
    'q5' => [
        'question' => 'Where was the motorbike?',
        'options'  => ['Under the tree', 'At the police station', 'At the mechanic’s', 'At the RU'],
        'correct'  => 2,
        'i18n'     => [
            'pt' => ['question' => 'Onde estava a moto?', 'options' => ['Debaixo da árvore', 'Na delegacia', 'No mecânico', 'No RU']],
            'es' => ['question' => '¿Dónde estaba la moto?', 'options' => ['Debajo del árbol', 'En la comisaría', 'En el mecánico', 'En el RU']],
        ],
    ],
];
