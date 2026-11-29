# The Missing Motorbike

Conto curto com votação ao vivo por QR code — Produção e Compreensão Oral em Língua Inglesa I (UFT).

- **Turma (QR code):** https://gilmariosantos.github.io/facul/ingles-conto/
- **Apresentador:** https://gilmariosantos.github.io/facul/ingles-conto/presenter.html
- **Roteiro falado:** [ROTEIRO-EN.md](ROTEIRO-EN.md)

## Como funciona
- Os arquivos desta pasta são o site estático (GitHub Pages).
- `hostinger-api/` é a API em PHP + MySQL que roda na Hostinger (`api-conto.gtechsistemas.com`).
  Copie `config.example.php` para `config.php` **só na Hostinger** e preencha senha e banco.
  O `config.php` não vai para o GitHub (está no `.gitignore`).
- O endereço da API fica em `config.js`.

Apelidos: ao escanear o QR code, cada aluno digita um apelido. Os apelidos aparecem ao vivo no slide do QR code (clique num apelido para remover) e, depois de apertar R, aparece quem votou em cada opção.

Barras de votação ao vivo: `LIVE_BARS` em `config.js` (`true` = ao vivo, `false` = só depois de apertar R).

Teclas na apresentação: → avança · ← volta · R mostra resultado · O reabre votação · F tela cheia.
