-- Migração aditiva para filtros de tipo de audiovisual e temas.
-- Faça um backup do banco antes de aplicar. Os registros antigos da tabela
-- compartilhada ficam sem classificação até serem revisados. O catálogo os
-- mantém visíveis como filmes por compatibilidade; classifique documentários
-- manualmente após conferir os registros.

ALTER TABLE `filmes/documentários`
    ADD COLUMN `tipo_midia` ENUM('filme', 'documentario') NULL DEFAULT NULL;

CREATE TABLE `temas` (
    `id_tema` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nome_tema` VARCHAR(100) NOT NULL,
    PRIMARY KEY (`id_tema`),
    UNIQUE KEY `uk_temas_nome` (`nome_tema`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `livros_temas` (
    `id_liv` INT(11) NOT NULL,
    `id_tema` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`id_liv`, `id_tema`),
    CONSTRAINT `fk_livros_temas_livro` FOREIGN KEY (`id_liv`) REFERENCES `livros` (`id_liv`) ON DELETE CASCADE,
    CONSTRAINT `fk_livros_temas_tema` FOREIGN KEY (`id_tema`) REFERENCES `temas` (`id_tema`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `series_temas` (
    `id_serie` INT(11) NOT NULL,
    `id_tema` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`id_serie`, `id_tema`),
    CONSTRAINT `fk_series_temas_serie` FOREIGN KEY (`id_serie`) REFERENCES `séries` (`id_serie`) ON DELETE CASCADE,
    CONSTRAINT `fk_series_temas_tema` FOREIGN KEY (`id_tema`) REFERENCES `temas` (`id_tema`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `midias_temas` (
    `id_filme` INT(11) NOT NULL,
    `tipo_midia` ENUM('filme', 'documentario') NOT NULL,
    `id_tema` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`id_filme`, `tipo_midia`, `id_tema`),
    KEY `idx_midias_temas_tema` (`id_tema`),
    CONSTRAINT `fk_midias_temas_filme` FOREIGN KEY (`id_filme`) REFERENCES `filmes/documentários` (`id_filme`) ON DELETE CASCADE,
    CONSTRAINT `fk_midias_temas_tema` FOREIGN KEY (`id_tema`) REFERENCES `temas` (`id_tema`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- A migração não cadastra temas: adicione somente temas e associações reais.
-- Para reverter: remova primeiro as três tabelas de associação, depois temas,
-- e por fim execute ALTER TABLE `filmes/documentários` DROP COLUMN `tipo_midia`.
