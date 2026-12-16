-- Migração aditiva: vínculo privado entre usuário e obra, com status exclusivo
-- e favorito independente. Não altera nem apaga dados existentes.
-- Execute uma vez no banco biblioteca_virtual após fazer backup.

CREATE TABLE `estante_obras` (
    `id_cliente` INT(11) NOT NULL,
    `tipo_midia` ENUM('livro', 'filme', 'serie', 'documentario') NOT NULL,
    `id_obra` INT(11) NOT NULL,
    `status` ENUM('quero_estudar', 'estudando', 'estudado') DEFAULT NULL,
    `favorito` TINYINT(1) NOT NULL DEFAULT 0,
    `adicionada_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `atualizada_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_cliente`, `tipo_midia`, `id_obra`),
    KEY `idx_estante_status` (`id_cliente`, `status`),
    KEY `idx_estante_favorito` (`id_cliente`, `favorito`),
    CONSTRAINT `fk_estante_usuario` FOREIGN KEY (`id_cliente`)
        REFERENCES `cadastro` (`id_cliente`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- `id_obra` é validado contra a tabela correspondente na aplicação porque o
-- catálogo mantém livros, séries e audiovisuais em tabelas distintas; o tipo
-- faz parte da chave para evitar colisões de identificadores entre tabelas.
