DROP DATABASE IF EXISTS itic_hub;
CREATE DATABASE itic_hub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE itic_hub;

-- 1. Tabla de Usuarios (Soporta 2 roles)
CREATE TABLE usuaris (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    rol ENUM('estandar', 'admin') DEFAULT 'estandar',
    data_registre TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Tabla de Elementos Multimedia (Juegos, Películas, Series)
CREATE TABLE media (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titol VARCHAR(100) NOT NULL,
    tipus ENUM('joc', 'pelicula', 'serie') NOT NULL,
    sinopsi TEXT,
    caratula VARCHAR(255),
    data_llansament DATE
);

-- 3. Tabla de Reseñas / Publicaciones (CRUD 2)
CREATE TABLE resenyes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuari_id INT NOT NULL,
    media_id INT NOT NULL,
    comentari TEXT NOT NULL,
    valoracio TINYINT CHECK (valoracio BETWEEN 1 AND 5),
    captura VARCHAR(255),
    data_publicacio DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuari_id) REFERENCES usuaris(id) ON DELETE CASCADE,
    FOREIGN KEY (media_id) REFERENCES media(id) ON DELETE CASCADE
);

-- 4. Tabla de Comentarios en Reseñas (Para completar las relaciones de la BD)
CREATE TABLE comentaris (
    id INT AUTO_INCREMENT PRIMARY KEY,
    resenya_id INT NOT NULL,
    usuari_id INT NOT NULL,
    text_comentari TEXT NOT NULL,
    data_comentari DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (resenya_id) REFERENCES resenyes(id) ON DELETE CASCADE,
    FOREIGN KEY (usuari_id) REFERENCES usuaris(id) ON DELETE CASCADE
);

-- INSERCIÓN DE DATOS DE EJEMPLO (Mínimo 10 registros repartidos)
-- Usuarios (Contraseña por defecto para todos: "12345678" hasheada con password_hash)
INSERT INTO usuaris (nom, email, password, rol) VALUES
('Admin ITIC', 'admin@itic.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Compañero 1', 'usuari1@itic.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'estandar'),
('Compañero 2', 'usuari2@itic.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'estandar');

-- Multimedia (Juegos y Películas)
INSERT INTO media (titol, tipus, sinopsi, caratula, data_llansament) VALUES
('Clash Royale', 'joc', 'Juego de estrategia en tiempo real de Supercell.', 'clash_royale.jpg', '2016-03-02'),
('Clash of Clans', 'joc', 'Juego de estrategia épico para móviles.', 'clash_of_clans.jpg', '2012-08-02'),
('God of War Ragnarök', 'joc', 'Aventura épica de Kratos y Atreus en la mitología nórdica.', 'gow_ragnarok.jpg', '2022-11-09'),
('Interstellar', 'pelicula', 'Viaje espacial en busca de un nuevo hogar para la humanidad.', 'interstellar.jpg', '2014-11-07'),
('Breaking Bad', 'serie', 'Profesor de química se convierte en narcotraficante.', 'breaking_bad.jpg', '2008-01-20');

-- Reseñas
INSERT INTO resenyes (usuari_id, media_id, comentari, valoracio, captura) VALUES
(2, 1, '¡Me ha costado muchísimo subir a Arena Legendaria, qué rabia!', 4, 'partida1.jpg'),
(3, 3, 'El combate contra el jefe final es brutal de difícil.', 5, 'gow_boss.jpg'),
(2, 4, 'La mejor banda sonora de la historia del cine.', 5, 'interstellar.jpg'),
(3, 2, 'Llevo 3 años con mi aldea al máximo nivel.', 4, 'clash_village.jpg');

-- Comentarios
INSERT INTO comentaris (resenya_id, usuari_id, text_comentari) VALUES
(1, 1, '¡Agrega a mi clan cuando quieras!'),
(2, 2, 'Totalmente de acuerdo, tardé 3 intentos.');