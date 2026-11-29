-- Opcional: a API cria estas tabelas sozinha na primeira chamada.
-- Use este arquivo só se preferir criar pelo phpMyAdmin.

CREATE TABLE IF NOT EXISTS conto_state (
  id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
  active VARCHAR(20) NULL,
  is_open TINYINT(1) NOT NULL DEFAULT 0,
  reveal TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS conto_votes (
  poll VARCHAR(20) NOT NULL,
  token VARCHAR(64) NOT NULL,
  opt TINYINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (poll, token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO conto_state (id) VALUES (1);
