/* ============================================================
 * CONFIGURAÇÃO DO SITE (GitHub Pages) — edite só este arquivo
 * ============================================================ */
window.APP = {
  // Endereço da API na Hostinger
  API_URL: 'https://api-conto.gtechsistemas.com/api.php',

  // Endereço que vai no QR code. Vazio = detecta sozinho (recomendado).
  JOIN_URL: '',

  // true = barras sobem ao vivo enquanto a turma vota
  // false = barras escondidas ("?") até apertar R (suspense)
  LIVE_BARS: true,

  // Tempo de cada votação em segundos (0 = sem cronômetro)
  POLL_SECONDS: 25,

  // true = ao acabar o tempo, mostra o resultado sozinho
  AUTO_REVEAL: true,

  // Música de fundo estilo game no slide do QR code
  LOBBY_MUSIC: true,

  // Capa
  COVER: {
    title:      'THE MISSING MOTORBIKE',
    university: 'Universidade Federal do Tocantins — Câmpus de Porto Nacional',
    course:     'Produção e Compreensão Oral em Língua Inglesa I',
    teacher:    'Daniella Corcioli A. Rocha',
    student:    'Gilmário Batista dos Santos',
    class:      'Letras — Noturno',
  },
};
