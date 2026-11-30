# The Missing Motorbike

Conto curto com votação ao vivo por QR code — Produção e Compreensão Oral em Língua Inglesa I (UFT).

- **Turma (QR code):** https://gilmariosantos.github.io/facul/ingles-conto/
- **Apresentador:** https://gilmariosantos.github.io/facul/ingles-conto/presenter.html
- **Editor de slides:** https://gilmariosantos.github.io/facul/ingles-conto/editor.html
- **Manual rápido (para o dia):** https://gilmariosantos.github.io/facul/ingles-conto/manual.html
- **Roteiro falado:** [ROTEIRO-EN.md](ROTEIRO-EN.md)

## Editor de slides
Entre com a senha do apresentador. Dá para arrastar e mudar a ordem, editar o texto das cenas, trocar a ilustração, criar slides de texto/vocabulário, criar ou editar quizzes e votações (marcando a resposta certa), editar a capa e apagar ou duplicar slides, com prévia ao vivo. **Salvar** guarda tudo no banco da Hostinger; a apresentação e os celulares passam a usar a versão editada (recarregue com Ctrl+F5). **Restaurar padrão** volta para a versão original. Formatação: `**negrito**` e “aspas” para as falas.

## Como funciona
- Os arquivos desta pasta são o site estático (GitHub Pages).
- `hostinger-api/` é a API em PHP + MySQL que roda na Hostinger (`api-conto.gtechsistemas.com`).
  Copie `config.example.php` para `config.php` **só na Hostinger** e preencha senha e banco.
  O `config.php` não vai para o GitHub (está no `.gitignore`).
- O endereço da API fica em `config.js`.

Apelidos: ao escanear o QR code, cada aluno digita um apelido. **Zerar votos** começa uma partida nova: todos os celulares saem e pedem o apelido de novo. Os apelidos aparecem ao vivo no slide do QR code (clique num apelido para remover) e, depois de apertar R, aparece quem votou em cada opção.

Quiz e ranking:
- Perguntas e respostas certas ficam em `hostinger-api/polls.php` (`'correct'` = índice da resposta certa; sem `'correct'` = pergunta de opinião, não vale ponto).
- Resposta certa vale de **500 a 1000 pontos**: quanto mais rápido, mais pontos.
- Ao revelar, a resposta certa fica verde no telão e cada celular mostra "Correct! +pontos" ou "Wrong answer".
- No final, o slide **Final ranking** mostra o pódio (3º, 2º e 1º com suspense) e os próximos colocados; cada celular mostra a posição do aluno.

Modo game (sons gerados no navegador, sem arquivos de áudio):
- **Slide do QR code:** música de fundo 8 bits e um "plim" a cada aluno que entra.
- **Pergunta:** fanfarra ao abrir, cronômetro na tela com tique a cada segundo (mais agudo nos últimos 5 s), som a cada voto.
- **Tempo esgotado:** buzina e, em seguida, rufar de tambor + "ta-dá" com o resultado (automático).
- **Cenas:** "whoosh" na troca de slide; fanfarra no final.
- **Celulares:** som e vibração ao entrar, quando a pergunta aparece, ao votar, quando o tempo acaba e no resultado; barra de tempo na pergunta.
- **M** liga/desliga o som. O navegador só libera o áudio depois do primeiro clique ou tecla.
- Ajustes em `config.js`: `POLL_SECONDS` (tempo da votação), `AUTO_REVEAL`, `LOBBY_MUSIC`.

Barras de votação ao vivo: `LIVE_BARS` em `config.js` (`true` = ao vivo, `false` = só depois de apertar R).

Atualização automática dos celulares: a página da turma confere `version.json` a cada 30 s (e quando o celular volta da tela apagada). Se mudou, recarrega sozinha, mantendo apelido e partida. Antes de cada commit que mude o `index.html`, rode `./bump-version.sh`.

Tela do apresentador: tecla **N** (ou botão no rodapé) abre uma segunda janela com o roteiro do slide atual, o próximo slide, a situação da votação, o cronômetro da apresentação e botões para controlar tudo. Deixe-a no notebook e a apresentação no projetor (mesmo navegador). As notas de cada slide são editáveis no editor.

Texto das cenas: tecla **T** oculta/mostra (padrão: mostrando). Oculto, a turma só ouve e o quiz testa compreensão oral.

Exportar resultado: tecla **E** baixa uma planilha (CSV, abre no Excel) com ranking, a resposta de cada aluno em cada pergunta e o resumo por pergunta.

Versão offline em PowerPoint: tecla **P** (ou botão "Baixar .pptx") gera um .pptx com todos os slides atuais (inclusive os editados): cenas com ilustração e texto, vocabulário, cada pergunta com opções A/B/C/D para responder levantando a mão e, nos quizzes, um slide seguinte com a resposta certa em verde. O roteiro de cada slide vai nas anotações do apresentador. Gere com a senha (para incluir as respostas certas) e guarde no notebook/pen drive como plano B sem internet.

Confete: no pódio do ranking, no celular de quem acerta o quiz e no celular dos 3 primeiros.

Idiomas: bandeira no canto superior direito (ou tecla **L**) troca entre 🇺🇸 inglês, 🇧🇷 português e 🇪🇸 espanhol: cenas, vocabulário, títulos, balões das ilustrações, perguntas e mensagens dos celulares (que acompanham a apresentação) e o .pptx. As traduções padrão vêm prontas; no editor, o seletor "Editando: tradução PT/ES" edita cada idioma. As traduções das perguntas ficam em `hostinger-api/polls.php` (`i18n`).

Conto em PDF: quando o ranking aparece, cada celular mostra o botão "📖 Baixar o conto completo (PDF)" no idioma da apresentação, com links para as outras versões (`conto-en.pdf`, `conto-pt.pdf`, `conto-es.pdf`: capa, palavras-chave e as 8 cenas ilustradas). Os PDFs são arquivos fixos: se o texto do conto mudar no editor, é preciso gerá-los de novo.

Modo claro/escuro: tecla **C** (ou botão no rodapé); a escolha fica salva no navegador. O claro ajuda em sala muito iluminada ou projetor fraco.

Teclas na apresentação: Home volta ao início · → avança · ← volta · R mostra resultado · O reabre votação (com tempo novo) · M som · F tela cheia.
