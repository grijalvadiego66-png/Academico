DROP DATABASE IF EXISTS ce_nextgen_dev_school;
CREATE DATABASE ce_nextgen_dev_school;
USE ce_nextgen_dev_school;

CREATE TABLE carreras (
    id_carrera INT PRIMARY KEY AUTO_INCREMENT,
    nombre_carrera VARCHAR(100) NOT NULL,
    duracion_ciclos INT NOT NULL
);

CREATE TABLE ciclos (
    id_ciclo INT PRIMARY KEY AUTO_INCREMENT,
    nombre_ciclo VARCHAR(20) NOT NULL UNIQUE, 
    estado ENUM('activo', 'cerrado') DEFAULT 'activo'
);

CREATE TABLE usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nombre_completo VARCHAR(100),
    username VARCHAR(30) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    rol ENUM('admin', 'docente', 'estudiante') DEFAULT 'estudiante'
);

CREATE TABLE materias (
    id_materia INT PRIMARY KEY AUTO_INCREMENT,
    nombre_materia VARCHAR(100) NOT NULL,
    nivel VARCHAR(50),
    id_carrera INT,
    FOREIGN KEY(id_carrera) REFERENCES carreras(id_carrera) ON DELETE RESTRICT 
);

CREATE TABLE docentes (
    id_docente INT PRIMARY KEY AUTO_INCREMENT,
    nombre_docente VARCHAR(100),
    apellido_docente VARCHAR(100),
    contacto VARCHAR(100),
    especialidad VARCHAR(100),
    id_usuario INT UNIQUE, 
    FOREIGN KEY(id_usuario) REFERENCES usuarios(id_usuario)
);


CREATE TABLE estudiantes (
    id_estudiante INT PRIMARY KEY AUTO_INCREMENT,
    nie VARCHAR(15) UNIQUE, 
    nombre_estudiante VARCHAR(100),
    apellido_estudiante VARCHAR(100),
    fecha_nacimiento DATE,
    contacto VARCHAR(255),
    id_carrera INT,
    id_usuario INT UNIQUE, 
    FOREIGN KEY(id_carrera) REFERENCES carreras(id_carrera),
    FOREIGN KEY(id_usuario) REFERENCES usuarios(id_usuario)
);


CREATE TABLE grupos (
    id_grupo INT PRIMARY KEY AUTO_INCREMENT,
    id_docente INT,
    id_materia INT,
    id_ciclo INT, 
    nombre_grupo VARCHAR(100) NOT NULL,
    salon VARCHAR(100),
    cupo_maximo INT DEFAULT 30,
    horario VARCHAR(100),
    FOREIGN KEY(id_docente) REFERENCES docentes(id_docente),
    FOREIGN KEY(id_materia) REFERENCES materias(id_materia),
    FOREIGN KEY(id_ciclo) REFERENCES ciclos(id_ciclo),
    UNIQUE KEY unico_grupo_por_ciclo (nombre_grupo, id_ciclo)
);

CREATE TABLE inscripciones (
    id_inscripcion INT PRIMARY KEY AUTO_INCREMENT,
    id_estudiante INT NOT NULL,
    id_grupo INT NOT NULL,
    fecha_inscripcion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    estado ENUM('activo', 'retirado', 'reprobado', 'aprobado') DEFAULT 'activo',
    FOREIGN KEY(id_estudiante) REFERENCES estudiantes(id_estudiante),
    FOREIGN KEY(id_grupo) REFERENCES grupos(id_grupo),
    UNIQUE KEY matricula_unica (id_estudiante, id_grupo)
);

CREATE TABLE calificaciones (
    id_calificacion INT PRIMARY KEY AUTO_INCREMENT,
    id_inscripcion INT UNIQUE NOT NULL, 
    nota1 DECIMAL(4,2) DEFAULT 0,
    nota2 DECIMAL(4,2) DEFAULT 0,
    nota3 DECIMAL(4,2) DEFAULT 0,
    nota_final DECIMAL(4,2) GENERATED ALWAYS AS ((nota1 + nota2 + nota3) / 3) STORED,
    CONSTRAINT fk_inscripcion_calif 
    FOREIGN KEY(id_inscripcion) REFERENCES inscripciones(id_inscripcion) ON DELETE CASCADE
);

CREATE TABLE pagos_colegiatura (
    id_pago INT PRIMARY KEY AUTO_INCREMENT,
    id_estudiante INT NOT NULL,
    id_ciclo INT NOT NULL, 
    mes_pagado VARCHAR(50) NOT NULL,
    monto DECIMAL(10,2) NOT NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY(id_estudiante) REFERENCES estudiantes(id_estudiante),
    FOREIGN KEY(id_ciclo) REFERENCES ciclos(id_ciclo),
    UNIQUE KEY pago_unico (id_estudiante, id_ciclo, mes_pagado)
);

-- 1. CARRERAS
INSERT INTO carreras (id_carrera, nombre_carrera, duracion_ciclos) VALUES 
(1, 'Desarrollo de Software', 6), 
(2, 'Sistemas Informáticos', 4), 
(3, 'Diseño Gráfico Digital', 6);

-- 2. CICLOS
INSERT INTO ciclos (id_ciclo, nombre_ciclo, estado) VALUES 
(1, 'Ciclo 01-2026', 'activo');

-- 3. MATERIAS
INSERT INTO materias (id_materia, nombre_materia, nivel, id_carrera) VALUES 
(1, 'Programación PHP', 'Nivel 1', 1), 
(2, 'Bases de Datos SQL', 'Nivel 1', 1), 
(3, 'Sistemas Operativos', 'Nivel 1', 2), -- Ajustada para coincidir con Carrera 2
(4, 'Ilustración Digital', 'Nivel 1', 3);

-- 4. USUARIOS (Admin, Docentes y Estudiantes)
INSERT INTO usuarios (id_usuario, nombre_completo, username, password_hash, rol) VALUES 
(1, 'Admin Salarrué', 'admin', '$2y$10$xyz', 'admin'),
(8, 'Ricardo Flores', 'rflores', '$2y$10$xyz', 'docente'),
(9, 'Beatriz Solis', 'bsolis', '$2y$10$xyz', 'docente'),
(10, 'Nelson Amaya', 'namaya', '$2y$10$xyz', 'docente'),
(11, 'Gloria Quintanilla', 'gquinta', '$2y$10$xyz', 'docente'),
(12, 'Héctor Canales', 'hcanales', '$2y$10$xyz', 'docente'),
(13, 'Ana Beltrán', 'abeltran', '$2y$10$xyz', 'estudiante'),
(14, 'Kevin Rivera', 'krivera', '$2y$10$xyz', 'estudiante'),
(15, 'Sofía Castro', 'scastro', '$2y$10$xyz', 'estudiante'),
(16, 'Diego Mejía', 'dmejia', '$2y$10$xyz', 'estudiante'),
(17, 'Valeria Ortiz', 'vortiz', '$2y$10$xyz', 'estudiante'),
(18, 'Andrés Guzmán', 'aguzman', '$2y$10$xyz', 'estudiante'),
(19, 'Camila Peña', 'cpena', '$2y$10$xyz', 'estudiante'),
(20, 'Fernando Rivas', 'frivas', '$2y$10$xyz', 'estudiante'),
(21, 'Gabriela Meléndez', 'gmelen', '$2y$10$xyz', 'estudiante'),
(22, 'Josué Hernández', 'jhernan', '$2y$10$xyz', 'estudiante'),
(23, 'Mariana Alfaro', 'malfaro', '$2y$10$xyz', 'estudiante'),
(24, 'Samuel Ticas', 'sticas', '$2y$10$xyz', 'estudiante'),
(25, 'Fátima Zelaya', 'fzelaya', '$2y$10$xyz', 'estudiante'),
(26, 'Mateo Aguilar', 'maguilar', '$2y$10$xyz', 'estudiante'),
(27, 'Jimena Orellana', 'jorellan', '$2y$10$xyz', 'estudiante'),
(28, 'Daniel Portillo', 'dportillo', '$2y$10$xyz', 'estudiante'),
(29, 'Paola Menjívar', 'pmenjivar', '$2y$10$xyz', 'estudiante'),
(30, 'Luis Arévalo', 'larevalo', '$2y$10$xyz', 'estudiante'),
(31, 'Tatiana Huezo', 'thuezo', '$2y$10$xyz', 'estudiante'),
(32, 'Bryan Mendoza', 'bmendoza', '$2y$10$xyz', 'estudiante'),
(33, 'Katherine Molina', 'kmolina', '$2y$10$xyz', 'estudiante'),
(34, 'Oscar Valencia', 'ovalencia', '$2y$10$xyz', 'estudiante'),
(35, 'Adriana Guardado', 'aguardado', '$2y$10$xyz', 'estudiante'),
(36, 'Marcos Alas', 'malas', '$2y$10$xyz', 'estudiante'),
(37, 'Rocío Lemus', 'rlemus', '$2y$10$xyz', 'estudiante'),
(38, 'Diego Admin', 'diego', '1234', 'admin');

-- 5. DOCENTES (Relacionados con Usuarios 8 al 12)
INSERT INTO docentes (id_docente, nombre_docente, apellido_docente, id_usuario) VALUES 
(1, 'Ricardo', 'Flores', 8), 
(2, 'Beatriz', 'Solis', 9), 
(3, 'Nelson', 'Amaya', 10), 
(4, 'Gloria', 'Quintanilla', 11), 
(5, 'Héctor', 'Canales', 12);

-- 6. ESTUDIANTES (Relacionados con Usuarios 13 al 37)
INSERT INTO estudiantes (id_estudiante, nie, nombre_estudiante, apellido_estudiante, fecha_nacimiento, contacto, id_carrera, id_usuario) VALUES 
(1, '2026001', 'Ana', 'Beltrán', '2008-05-15', 'ana.beltran@mail.com', 1, 13),
(2, '2026002', 'Kevin', 'Rivera', '2007-11-20', '7700-1122', 1, 14),
(3, '2026003', 'Sofía', 'Castro', '2008-02-10', 'sofia.c@mail.com', 1, 15),
(4, '2026004', 'Diego', 'Mejía', '2007-09-30', '7122-3344', 1, 16),
(5, '2026005', 'Valeria', 'Ortiz', '2008-01-25', 'val.ortiz@mail.com', 1, 17),
(6, '2026006', 'Andrés', 'Guzmán', '2007-04-12', 'andres.g@mail.com', 2, 18),
(7, '2026007', 'Camila', 'Peña', '2008-06-05', '7555-6677', 2, 19),
(8, '2026008', 'Fernando', 'Rivas', '2007-12-14', 'fer.rivas@mail.com', 2, 20),
(9, '2026009', 'Gabriela', 'Meléndez', '2008-03-22', 'gaby.m@mail.com', 2, 21),
(10, '2026010', 'Josué', 'Hernández', '2007-08-08', '7088-9900', 2, 22),
(11, '2026011', 'Mariana', 'Alfaro', '2008-10-10', 'mari.alf@mail.com', 3, 23),
(12, '2026012', 'Samuel', 'Ticas', '2007-05-18', '7211-2233', 3, 24),
(13, '2026013', 'Fátima', 'Zelaya', '2008-07-29', 'fatima.z@mail.com', 3, 25),
(14, '2026014', 'Mateo', 'Aguilar', '2007-01-01', '7899-0011', 3, 26),
(15, '2026015', 'Jimena', 'Orellana', '2008-12-12', 'jime.o@mail.com', 1, 27),
(16, '2026016', 'Daniel', 'Portillo', '2007-03-15', 'dan.port@mail.com', 1, 28),
(17, '2026017', 'Paola', 'Menjívar', '2008-09-04', '7333-4455', 1, 29),
(18, '2026018', 'Luis', 'Arévalo', '2007-06-20', 'luis.a@mail.com', 2, 30),
(19, '2026019', 'Tatiana', 'Huezo', '2008-04-30', 'tati.h@mail.com', 2, 31),
(20, '2026020', 'Bryan', 'Mendoza', '2007-11-11', '7444-5566', 3, 32),
(21, '2026021', 'Katherine', 'Molina', '2008-02-28', 'katy.m@mail.com', 3, 33),
(22, '2026022', 'Oscar', 'Valencia', '2007-07-07', 'oscar.v@mail.com', 1, 34),
(23, '2026023', 'Adriana', 'Guardado', '2008-08-15', 'adri.g@mail.com', 2, 35),
(24, '2026024', 'Marcos', 'Alas', '2007-10-25', 'marcos.a@mail.com', 3, 36),
(25, '2026025', 'Rocío', 'Lemus', '2008-01-10', 'rocio.l@mail.com', 1, 37);

-- 7. GRUPOS
-- Grupo 1: Programación PHP (Materia 1) - Docente 1
-- Grupo 2: Sistemas Operativos (Materia 3) - Docente 2
INSERT INTO grupos (id_grupo, id_docente, id_materia, id_ciclo, nombre_grupo, salon) VALUES 
(1, 1, 1, 1, 'Software-01', 'Lab 1'),
(2, 2, 3, 1, 'Sistemas-01', 'Lab 2');

-- 8. INSCRIPCIONES 
-- Inscribimos alumnos de Desarrollo de Software (Carrera 1) en el Grupo 1 (Materia de Carrera 1)
-- Inscribimos alumnos de Sistemas (Carrera 2) en el Grupo 2 (Materia de Carrera 2)
INSERT INTO inscripciones (id_inscripcion, id_estudiante, id_grupo) VALUES 
(1, 1, 1), (2, 2, 1), (3, 3, 1), (4, 4, 1), (5, 5, 1),
(6, 6, 2), (7, 7, 2), (8, 8, 2), (9, 9, 2), (10, 10, 2);

-- 9. CALIFICACIONES (Se asocian al id_inscripcion)
INSERT INTO calificaciones (id_inscripcion, nota1, nota2, nota3) VALUES 
(1, 8.0, 7.5, 9.0), 
(2, 4.0, 5.0, 3.0), 
(3, 10.0, 9.0, 9.5), 
(4, 5.0, 6.0, 4.5),
(5, 7.0, 7.0, 7.0), 
(6, 8.5, 9.0, 8.0), 
(7, 3.0, 2.5, 4.0), 
(8, 6.0, 6.5, 7.0);