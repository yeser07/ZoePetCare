-- Crear la base de datos
CREATE DATABASE IF NOT EXISTS veterinaria_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE veterinaria_db;

-- 1. Clasificación: Especies
CREATE TABLE especies (
    id_especie INT AUTO_INCREMENT PRIMARY KEY,
    nombre_especie VARCHAR(50) NOT NULL
) ENGINE=InnoDB;

-- 2. Clasificación: Razas
CREATE TABLE razas (
    id_raza INT AUTO_INCREMENT PRIMARY KEY,
    id_especie INT NOT NULL,
    nombre_raza VARCHAR(100) NOT NULL,
    CONSTRAINT fk_razas_especies FOREIGN KEY (id_especie) REFERENCES especies(id_especie) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. Clientes (Dueños)
CREATE TABLE clientes (
    id_cliente INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    apellido VARCHAR(100) NOT NULL,
    telefono VARCHAR(20),
    correo VARCHAR(150),
    direccion TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 4. Mascotas
CREATE TABLE mascotas (
    id_mascota INT AUTO_INCREMENT PRIMARY KEY,
    id_cliente INT NOT NULL,
    id_especie INT NOT NULL,
    id_raza INT NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    fecha_nacimiento DATE,
    sexo ENUM('M', 'F') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_mascotas_clientes FOREIGN KEY (id_cliente) REFERENCES clientes(id_cliente),
    CONSTRAINT fk_mascotas_especies FOREIGN KEY (id_especie) REFERENCES especies(id_especie),
    CONSTRAINT fk_mascotas_razas FOREIGN KEY (id_raza) REFERENCES razas(id_raza)
) ENGINE=InnoDB;

-- 5. Veterinarios
CREATE TABLE veterinarios (
    id_veterinario INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    apellido VARCHAR(100) NOT NULL,
    numero_licencia VARCHAR(50) UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 6. Expedientes (Maestro)
CREATE TABLE expedientes (
    id_expediente INT AUTO_INCREMENT PRIMARY KEY,
    id_mascota INT UNIQUE NOT NULL,
    alergias TEXT,
    notas_cronicas TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_expedientes_mascotas FOREIGN KEY (id_mascota) REFERENCES mascotas(id_mascota)
) ENGINE=InnoDB;

-- 7. Consultas Médicas (Con Signos Vitales)
CREATE TABLE consultas (
    id_consulta INT AUTO_INCREMENT PRIMARY KEY,
    id_mascota INT NOT NULL,
    id_veterinario INT NOT NULL,
    fecha_consulta DATETIME DEFAULT CURRENT_TIMESTAMP,
    peso_kg DECIMAL(5,2),
    temperatura_c DECIMAL(4,1),
    motivo TEXT,
    diagnostico TEXT,
    tratamiento_aplicado TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_consultas_mascotas FOREIGN KEY (id_mascota) REFERENCES mascotas(id_mascota),
    CONSTRAINT fk_consultas_veterinarios FOREIGN KEY (id_veterinario) REFERENCES veterinarios(id_veterinario)
) ENGINE=InnoDB;

-- 8. Recetas
CREATE TABLE recetas (
    id_receta INT AUTO_INCREMENT PRIMARY KEY,
    id_consulta INT NOT NULL,
    indicaciones_generales TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_recetas_consultas FOREIGN KEY (id_consulta) REFERENCES consultas(id_consulta)
) ENGINE=InnoDB;

-- 9. Detalle de Receta
CREATE TABLE detalle_receta (
    id_detalle_receta INT AUTO_INCREMENT PRIMARY KEY,
    id_receta INT NOT NULL,
    medicamento VARCHAR(150) NOT NULL,
    dosis VARCHAR(50),
    frecuencia VARCHAR(100),
    duracion VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_detreceta_recetas FOREIGN KEY (id_receta) REFERENCES recetas(id_receta)
) ENGINE=InnoDB;

-- 10. Jornada de Grooming (Apertura y Cierre Diario)
CREATE TABLE jornada_grooming (
    id_jornada INT AUTO_INCREMENT PRIMARY KEY,
    fecha_operativa DATE NOT NULL,
    estado ENUM('Abierta', 'Cerrada') DEFAULT 'Abierta',
    fecha_apertura DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_cierre DATETIME NULL,
    id_usuario_apertura INT NOT NULL,
    id_usuario_cierre INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_jornada_grooming_fecha UNIQUE (fecha_operativa)
) ENGINE=InnoDB;

-- 11. Grooming (Con Turno por Jornada)
CREATE TABLE grooming (
    id_grooming INT AUTO_INCREMENT PRIMARY KEY,
    id_jornada INT NOT NULL,
    id_mascota INT NOT NULL,
    numero_turno INT NOT NULL,
    tipo_servicio VARCHAR(100),
    notas_estetica TEXT,
    fecha_servicio DATETIME DEFAULT CURRENT_TIMESTAMP,
    estado ENUM('En Proceso', 'Completada', 'Cancelada') DEFAULT 'En Proceso',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_grooming_jornada FOREIGN KEY (id_jornada) REFERENCES jornada_grooming(id_jornada),
    CONSTRAINT fk_grooming_mascotas FOREIGN KEY (id_mascota) REFERENCES mascotas(id_mascota),
    CONSTRAINT uq_grooming_jornada_turno UNIQUE (id_jornada, numero_turno)
) ENGINE=InnoDB;

-- 12. Hospitalizaciones
CREATE TABLE hospitalizaciones (
    id_hospitalizacion INT AUTO_INCREMENT PRIMARY KEY,
    id_mascota INT NOT NULL,
    id_veterinario INT NOT NULL,
    fecha_ingreso DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_alta DATETIME NULL,
    motivo_ingreso TEXT,
    estado ENUM('Internado', 'Alta', 'Observacion') DEFAULT 'Internado',
    cuidados_especiales TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_hosp_mascotas FOREIGN KEY (id_mascota) REFERENCES mascotas(id_mascota),
    CONSTRAINT fk_hosp_veterinarios FOREIGN KEY (id_veterinario) REFERENCES veterinarios(id_veterinario)
) ENGINE=InnoDB;

-- 13. Timeline del Expediente
CREATE TABLE detalle_expediente (
    id_registro INT AUTO_INCREMENT PRIMARY KEY,
    id_expediente INT NOT NULL,
    tipo_evento VARCHAR(50), -- 'Consulta', 'Grooming', 'Hospitalizacion'
    referencia_id INT, 
    resumen_evento TEXT,
    fecha_evento DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_detexp_expediente FOREIGN KEY (id_expediente) REFERENCES expedientes(id_expediente)
) ENGINE=InnoDB;


-- 14. Vacunas (Esencial)
CREATE TABLE vacunas (
    id_vacuna INT AUTO_INCREMENT PRIMARY KEY,
    id_mascota INT NOT NULL,
    id_consulta INT NULL, -- Relación opcional
    nombre_vacuna VARCHAR(100) NOT NULL,
    fecha_aplicacion DATE NOT NULL,
    proxima_dosis DATE, -- Fecha para el recordatorio
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_vacunas_mascotas FOREIGN KEY (id_mascota) REFERENCES mascotas(id_mascota),
    CONSTRAINT fk_vacunas_consultas FOREIGN KEY (id_consulta) REFERENCES consultas(id_consulta) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 15. Desparasitaciones (Esencial)
CREATE TABLE desparasitaciones (
    id_desparasitacion INT AUTO_INCREMENT PRIMARY KEY,
    id_mascota INT NOT NULL,
    id_consulta INT NULL, -- Relación opcional
    tipo ENUM('Interna', 'Externa', 'Ambas') DEFAULT 'Interna',
    producto VARCHAR(100) NOT NULL,
    fecha_aplicacion DATE NOT NULL,
    proxima_aplicacion DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_despa_mascotas FOREIGN KEY (id_mascota) REFERENCES mascotas(id_mascota),
    CONSTRAINT fk_despa_consultas FOREIGN KEY (id_consulta) REFERENCES consultas(id_consulta) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE roles (
    id_rol INT AUTO_INCREMENT PRIMARY KEY,
    nombre_rol VARCHAR(50) NOT NULL UNIQUE,
    descripcion VARCHAR(150) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO roles (nombre_rol, descripcion) VALUES
('Administrador', 'Acceso completo al sistema'),
('Veterinario', 'Acceso a consultas, vacunas, desparasitaciones, hospitalizaciones y recetas'),
('Grooming', 'Acceso exclusivo al modulo de grooming');

CREATE TABLE usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    apellido VARCHAR(100) NOT NULL,
    correo VARCHAR(150) NOT NULL,
    password VARCHAR(255) NOT NULL,
    id_rol INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_usuarios_roles FOREIGN KEY (id_rol) REFERENCES roles(id_rol)
) ENGINE=InnoDB;

CREATE TABLE citas (
    id_cita INT AUTO_INCREMENT PRIMARY KEY,
    id_mascota INT NOT NULL,
    id_veterinario INT NULL, -- Puede ser NULL si es cita general
    fecha_hora DATETIME NOT NULL,
    motivo TEXT,
    estado ENUM('Programada', 'Completada', 'Cancelada') DEFAULT 'Programada',
    id_consulta INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_citas_mascotas FOREIGN KEY (id_mascota) REFERENCES mascotas(id_mascota),
    CONSTRAINT fk_citas_veterinarios FOREIGN KEY (id_veterinario) REFERENCES veterinarios(id_veterinario)
) ENGINE=InnoDB;

CREATE TABLE consultas_archivos (
    id_archivo INT AUTO_INCREMENT PRIMARY KEY,
    id_consulta INT NOT NULL,
    ruta_archivo VARCHAR(500) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_consultas_archivos FOREIGN KEY (id_consulta) REFERENCES consultas(id_consulta) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reserva_grooming (
    id_reserva INT AUTO_INCREMENT PRIMARY KEY,
    id_mascota INT NOT NULL,
    id_grooming INT NULL,
    fecha_hora DATETIME NOT NULL,
    motivo TEXT,
    estado ENUM('Programada', 'Completada', 'Cancelada') DEFAULT 'Programada',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reserva_grooming_mascotas FOREIGN KEY (id_mascota) REFERENCES mascotas(id_mascota),
    CONSTRAINT fk_reserva_grooming_grooming FOREIGN KEY (id_grooming) REFERENCES grooming(id_grooming) ON DELETE SET NULL
) ENGINE=InnoDB;