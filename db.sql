-- Base de datos y tablas
CREATE DATABASE IF NOT EXISTS halloween CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE halloween;

CREATE TABLE IF NOT EXISTS usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(50) NOT NULL UNIQUE,
  clave TEXT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS disfraces (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(50) NOT NULL,
  descripcion TEXT NOT NULL,
  votos INT NOT NULL DEFAULT 0,
  foto VARCHAR(255) NOT NULL,
  foto_blob LONGBLOB NULL,
  eliminado INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS votos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_usuario INT NOT NULL,
  id_disfraz INT NOT NULL,
  CONSTRAINT fk_voto_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE,
  CONSTRAINT fk_voto_disfraz FOREIGN KEY (id_disfraz) REFERENCES disfraces(id) ON DELETE CASCADE,
  CONSTRAINT uq_voto UNIQUE (id_usuario, id_disfraz)
) ENGINE=InnoDB;
