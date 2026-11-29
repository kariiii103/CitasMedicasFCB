-- Tablas del Sistema
SET NAMES utf8mb4;

CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    rol_id INT NOT NULL,
    activo BOOLEAN DEFAULT 1,
    tkRef VARCHAR(255),
    FOREIGN KEY (rol_id) REFERENCES roles(id)
);

CREATE TABLE pacientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT, -- Vinculado para login
    cedula VARCHAR(20) NOT NULL UNIQUE,
    nombre_completo VARCHAR(150) NOT NULL,
    fecha_nacimiento DATE NOT NULL,    
    telefono VARCHAR(20),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

CREATE TABLE especialidades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL
);

CREATE TABLE medicos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL, -- Vinculado para login
    especialidad_id INT NOT NULL,
    nombre_completo VARCHAR(150) NOT NULL,
    licencia VARCHAR(50) NOT NULL UNIQUE,
    telefono VARCHAR(20),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (especialidad_id) REFERENCES especialidades(id)
);

CREATE TABLE administradores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT, -- Vinculado para login
    nombre_completo VARCHAR(150) NOT NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

CREATE TABLE citas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    paciente_id INT NOT NULL,
    medico_id INT NOT NULL,
    fecha_hora DATETIME NOT NULL,
    estado ENUM('Programada', 'Completada', 'Cancelada') DEFAULT 'Programada',
    motivo VARCHAR(500),
    -- 1 solo cuando la cita está Programada; NULL en otro caso (UNIQUE admite varios NULL),
    -- así un horario cancelado o completado puede volver a agendarse
    slot_activo TINYINT GENERATED ALWAYS AS (IF(estado = 'Programada', 1, NULL)) STORED,
    FOREIGN KEY (paciente_id) REFERENCES pacientes(id),
    FOREIGN KEY (medico_id) REFERENCES medicos(id),
    -- evita dos citas programadas del mismo médico a la misma hora (incluso con peticiones simultáneas)
    UNIQUE KEY uq_cita_medico_horario (medico_id, fecha_hora, slot_activo),
    UNIQUE KEY uq_cita_paciente_horario (paciente_id, fecha_hora, slot_activo)
);

-- Procedimiento Almacenado: Agendar Cita con validación
DELIMITER //
CREATE PROCEDURE sp_crear_cita(
    IN p_paciente_id INT,
    IN p_medico_id INT,
    IN p_fecha_hora DATETIME,
    IN p_motivo VARCHAR(500),
    OUT p_resultado VARCHAR(100)
)
BEGIN
    DECLARE v_existe INT;
    DECLARE v_existe_paciente INT;

    -- Verificar que el médico no tenga otra cita en esa hora exacta
    SELECT COUNT(*) INTO v_existe 
    FROM citas 
    WHERE medico_id = p_medico_id 
      AND fecha_hora = p_fecha_hora 
      AND estado = 'Programada';

    SELECT COUNT(*) INTO v_existe_paciente 
    FROM citas 
    WHERE paciente_id = p_paciente_id 
      AND fecha_hora = p_fecha_hora 
      AND estado = 'Programada';

    IF v_existe > 0 THEN
        SET p_resultado = 'Error: El médico ya tiene una cita en ese horario.';
    ELSEIF v_existe_paciente > 0 THEN
        SET p_resultado = 'Error: El paciente ya tiene una cita en ese horario.';
    ELSE
        INSERT INTO citas (paciente_id, medico_id, fecha_hora, motivo)
        VALUES (p_paciente_id, p_medico_id, p_fecha_hora, p_motivo);
        SET p_resultado = 'Cita agendada exitosamente.';
    END IF;
END //

-- SP para obtener citas de un paciente
CREATE PROCEDURE sp_obtener_citas_paciente(
    IN p_paciente_id INT
)
BEGIN
    SELECT c.id, c.fecha_hora, c.estado, c.motivo, m.nombre_completo AS medico, e.nombre AS especialidad
    FROM citas c
    INNER JOIN medicos m ON c.medico_id = m.id
    INNER JOIN especialidades e ON m.especialidad_id = e.id
    WHERE c.paciente_id = p_paciente_id
    ORDER BY c.fecha_hora DESC;
END //

-- SP para obtener citas de un paciente
CREATE PROCEDURE sp_obtener_citas_medico(
    IN m_medico_id INT
)
BEGIN
    SELECT c.id, c.fecha_hora, c.estado, c.motivo, p.nombre_completo AS paciente
    FROM citas c
    INNER JOIN pacientes p ON c.paciente_id = p.id
    WHERE c.medico_id = m_medico_id
    ORDER BY c.fecha_hora DESC;
END //

DELIMITER ;

-- Esto es temporal

use citas_medicas;

insert into roles (nombre) values ('Administrador');
insert into roles (nombre) values ('Médico');
insert into roles (nombre) values ('Paciente');

insert into especialidades (nombre) values ('Cardiología');
insert into especialidades (nombre) values ('Dermatología');
insert into especialidades (nombre) values ('Pediatría');

insert into usuarios (id, username, password, rol_id) values
(1, 'admin', '$2y$10$SusCmJJf6B109m20VDyDzuL0q8kzFvqkJ0H.fvk.iAl/ZtfNdjmBK', 1),
(2, 'admin2', '$2y$10$SusCmJJf6B109m20VDyDzuL0q8kzFvqkJ0H.fvk.iAl/ZtfNdjmBK', 1),
(3, 'mperez', '$2y$10$sRfzKAC/R5pAiw0vzhoOnOtSlz04GvSvpuYpdjxxY.Pk7U0gn6joa', 2),
(4, 'dlopez', '$2y$10$sRfzKAC/R5pAiw0vzhoOnOtSlz04GvSvpuYpdjxxY.Pk7U0gn6joa', 2),
(5, 'ajimenez', '$2y$10$0Ox89qG3/T1QS1cTNwTxk.YXs7CpK5XuR9gVkhydwgj0iCB3JKFFe', 3),
(6, 'bmora', '$2y$10$0Ox89qG3/T1QS1cTNwTxk.YXs7CpK5XuR9gVkhydwgj0iCB3JKFFe', 3);

insert into administradores (id, usuario_id, nombre_completo) values
(1, 1, 'Ana Rodríguez Solís'),
(2, 2, 'Carlos Vargas Mora');

insert into medicos (id, usuario_id, especialidad_id, nombre_completo, licencia, telefono) values
(1, 3, 1, 'Mario Pérez Castro', 'LIC-10001', '8888-1001'),
(2, 4, 2, 'Diana López Rojas', 'LIC-10002', '8888-1002');

insert into pacientes (id, usuario_id, cedula, nombre_completo, fecha_nacimiento, telefono) values
(1, 5, '701230456', 'Andrea Jiménez Brenes', '1995-04-12', '8777-2001'),
(2, 6, '702340567', 'Bryan Mora Quesada', '1988-09-30', '8777-2002');

insert into citas (paciente_id, medico_id, fecha_hora, estado, motivo) values
(1, 1, DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 3 DAY), '%Y-%m-%d 09:00:00'), 'Programada', 'Control de presión arterial'),
(2, 1, DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 3 DAY), '%Y-%m-%d 10:00:00'), 'Programada', 'Dolor en el pecho'),
(1, 2, DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 7 DAY), '%Y-%m-%d 14:00:00'), 'Programada', NULL),
(2, 2, DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 3 HOUR), '%Y-%m-%d %H:00:00'), 'Programada', 'Revisión de lunar'),
(1, 1, DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 1 DAY), '%Y-%m-%d 08:00:00'), 'Programada', 'Chequeo anual'),
(2, 1, DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 10 DAY), '%Y-%m-%d 11:00:00'), 'Completada', 'Consulta por arritmia'),
(1, 2, DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 5 DAY), '%Y-%m-%d 15:00:00'), 'Cancelada', 'Control de acné'),
(2, 2, DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 5 DAY), '%Y-%m-%d 16:00:00'), 'Cancelada', NULL);
