-- Extensão aditiva dos campos usados pelas APIs no catálogo existente.
-- Preserve os dados atuais: a migração não apaga nem substitui obras.

ALTER TABLE `livros`
    MODIFY `nome_liv` VARCHAR(255) NOT NULL,
    MODIFY `autor_liv` VARCHAR(255) NULL,
    MODIFY `paginas` INT UNSIGNED NULL,
    MODIFY `editora` VARCHAR(160) NULL,
    MODIFY `gênero_liv` VARCHAR(120) NULL,
    ADD COLUMN `ano_publicacao` SMALLINT UNSIGNED NULL,
    ADD COLUMN `sinopse` MEDIUMTEXT NULL,
    ADD COLUMN `imagem_url` VARCHAR(1000) NULL,
    ADD COLUMN `imagem_credito` VARCHAR(255) NULL,
    ADD COLUMN `licenca_imagem` VARCHAR(100) NULL,
    ADD COLUMN `imagem_fonte_url` VARCHAR(1000) NULL,
    ADD COLUMN `idioma` VARCHAR(12) NULL,
    ADD COLUMN `url_fonte` VARCHAR(1000) NULL,
    ADD COLUMN `fonte_dados` VARCHAR(40) NULL,
    ADD COLUMN `id_externo` VARCHAR(100) NULL,
    ADD UNIQUE KEY `uk_livros_fonte_externo` (`fonte_dados`, `id_externo`);

ALTER TABLE `séries`
    MODIFY `nome_serie` VARCHAR(255) NOT NULL,
    MODIFY `genero_serie` VARCHAR(120) NULL,
    MODIFY `temporadas_serie` SMALLINT UNSIGNED NULL,
    MODIFY `diretor_serie` VARCHAR(255) NULL,
    MODIFY `streaming_serie` VARCHAR(120) NULL,
    ADD COLUMN `ano_lancamento` SMALLINT UNSIGNED NULL,
    ADD COLUMN `sinopse` MEDIUMTEXT NULL,
    ADD COLUMN `imagem_url` VARCHAR(1000) NULL,
    ADD COLUMN `imagem_credito` VARCHAR(255) NULL,
    ADD COLUMN `licenca_imagem` VARCHAR(100) NULL,
    ADD COLUMN `imagem_fonte_url` VARCHAR(1000) NULL,
    ADD COLUMN `idioma` VARCHAR(12) NULL,
    ADD COLUMN `url_fonte` VARCHAR(1000) NULL,
    ADD COLUMN `fonte_dados` VARCHAR(40) NULL,
    ADD COLUMN `id_externo` VARCHAR(100) NULL,
    ADD UNIQUE KEY `uk_series_fonte_externo` (`fonte_dados`, `id_externo`);

ALTER TABLE `filmes/documentários`
    MODIFY `nome_filme` VARCHAR(255) NOT NULL,
    MODIFY `genero` VARCHAR(120) NULL,
    MODIFY `duracao` VARCHAR(30) NULL,
    ADD COLUMN `direcao` VARCHAR(255) NULL,
    ADD COLUMN `ano_lancamento` SMALLINT UNSIGNED NULL,
    ADD COLUMN `sinopse` MEDIUMTEXT NULL,
    ADD COLUMN `imagem_url` VARCHAR(1000) NULL,
    ADD COLUMN `imagem_credito` VARCHAR(255) NULL,
    ADD COLUMN `licenca_imagem` VARCHAR(100) NULL,
    ADD COLUMN `imagem_fonte_url` VARCHAR(1000) NULL,
    ADD COLUMN `idioma` VARCHAR(12) NULL,
    ADD COLUMN `url_fonte` VARCHAR(1000) NULL,
    ADD COLUMN `fonte_dados` VARCHAR(40) NULL,
    ADD COLUMN `id_externo` VARCHAR(100) NULL,
    ADD UNIQUE KEY `uk_midias_fonte_externo_tipo` (`fonte_dados`, `id_externo`, `tipo_midia`);
