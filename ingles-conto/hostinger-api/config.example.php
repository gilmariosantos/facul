<?php
declare(strict_types=1);

/* ============================================================
 * CONFIGURAÇÃO DA API (Hostinger) — edite só este arquivo
 * ============================================================ */

// Senha do apresentador (a mesma que você digita no presenter.html)
const PRESENTER_KEY = 'troque-esta-senha';

// Endereço do seu GitHub Pages (sem barra no final).
// Ex.: 'https://gilmario.github.io'  — use '*' só para testes.
const ALLOWED_ORIGIN = 'https://gilmariosantos.github.io';

// Banco MySQL/MariaDB da Hostinger (hPanel → Bancos de dados → MySQL)
// Deixe DB_NAME vazio para salvar num arquivo JSON em vez do banco.
const DB_HOST = 'localhost';
const DB_NAME = '';            // ex.: 'u123456789_conto'
const DB_USER = '';            // ex.: 'u123456789_conto'
const DB_PASS = '';

// Votações (os ids q1/q2 são usados nos slides)
const POLLS = [
    'q1' => [
        'question' => 'What happened to the motorbike?',
        'options'  => ['Someone stole it', 'The police took it', 'Marcos forgot something', 'Aliens took it'],
    ],
    'q2' => [
        'question' => 'Have you ever forgotten something like this?',
        'options'  => ['Yes', 'No', 'Every week!'],
    ],
];

// Usado só se DB_NAME estiver vazio
const DATA_FILE = __DIR__ . '/data/state.json';
