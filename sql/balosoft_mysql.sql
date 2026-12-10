-- ============================================================
--  Balosoft · Esquema + datos para MySQL / MariaDB
--  (convertido desde el volcado PostgreSQL sql/balosoft.sql)
--
--  Uso en InfinityFree / hosting compartido:
--    phpMyAdmin → selecciona tu base → Importar → este archivo.
--  Uso local (XAMPP):
--    crea la base "balosoft" (utf8mb4) y luego importa este archivo.
--
--  Requiere MySQL 8.0.16+ o MariaDB 10.2+ para que se apliquen los CHECK
--  (en versiones anteriores se ignoran sin error).
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET time_zone = '+00:00';

DROP TABLE IF EXISTS ventas, usuarios, produccion_leche, lote_pez_registros,
    lotes_pez, incidencias, cultivo_aplicaciones, cultivos, celo_registros,
    animales, especies, empresas;

-- ------------------------------------------------------------
--  Empresas / fincas
-- ------------------------------------------------------------
CREATE TABLE empresas (
    empresa_id  INT           NOT NULL AUTO_INCREMENT,
    nombre      VARCHAR(150)  NOT NULL,
    nit         VARCHAR(30)   NULL,
    tipo        VARCHAR(10)   NOT NULL,
    direccion   VARCHAR(200)  NULL,
    telefono    VARCHAR(30)   NULL,
    activo      SMALLINT      NOT NULL DEFAULT 1,
    creado_en   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (empresa_id),
    CONSTRAINT empresas_tipo_check CHECK (tipo IN ('rural', 'urbana'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  Usuarios del sistema
-- ------------------------------------------------------------
CREATE TABLE usuarios (
    usuario_id     INT           NOT NULL AUTO_INCREMENT,
    nombre         VARCHAR(120)  NOT NULL,
    usuario        VARCHAR(60)   NOT NULL,
    email          VARCHAR(150)  NOT NULL,
    password_hash  VARCHAR(255)  NOT NULL,
    activo         SMALLINT      NOT NULL DEFAULT 1,
    ultimo_acceso  TIMESTAMP     NULL DEFAULT NULL,
    creado_en      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    rol            VARCHAR(10)   NOT NULL DEFAULT 'operador',
    empresa_id     INT           NULL,
    PRIMARY KEY (usuario_id),
    UNIQUE KEY usuarios_usuario_key (usuario),
    UNIQUE KEY usuarios_email_key (email),
    CONSTRAINT usuarios_rol_check CHECK (rol IN ('admin', 'operador')),
    CONSTRAINT usuarios_empresa_id_fkey FOREIGN KEY (empresa_id)
        REFERENCES empresas (empresa_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  Especies (pez / ganado / agrícola) por finca
-- ------------------------------------------------------------
CREATE TABLE especies (
    especie_id  INT           NOT NULL AUTO_INCREMENT,
    empresa_id  INT           NOT NULL,
    nombre      VARCHAR(120)  NOT NULL,
    tipo        VARCHAR(10)   NOT NULL,
    creado_en   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (especie_id),
    UNIQUE KEY especies_empresa_id_nombre_key (empresa_id, nombre),
    CONSTRAINT especies_tipo_check CHECK (tipo IN ('pez', 'ganado', 'agricola')),
    CONSTRAINT especies_empresa_id_fkey FOREIGN KEY (empresa_id)
        REFERENCES empresas (empresa_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  Ganado
-- ------------------------------------------------------------
CREATE TABLE animales (
    animal_id         INT           NOT NULL AUTO_INCREMENT,
    empresa_id        INT           NOT NULL,
    especie_id        INT           NOT NULL,
    nombre            VARCHAR(120)  NOT NULL,
    sexo              CHAR(1)       NOT NULL,
    fecha_nacimiento  DATE          NULL,
    madre_id          INT           NULL,
    padre             VARCHAR(120)  NULL,
    foto              VARCHAR(255)  NULL,
    estado            VARCHAR(10)   NOT NULL DEFAULT 'activo',
    notas             TEXT          NULL,
    creado_en         TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (animal_id),
    CONSTRAINT animales_estado_check CHECK (estado IN ('activo', 'vendido', 'muerto')),
    CONSTRAINT animales_sexo_check CHECK (sexo IN ('M', 'H')),
    CONSTRAINT animales_empresa_id_fkey FOREIGN KEY (empresa_id)
        REFERENCES empresas (empresa_id) ON DELETE CASCADE,
    CONSTRAINT animales_especie_id_fkey FOREIGN KEY (especie_id)
        REFERENCES especies (especie_id),
    CONSTRAINT animales_madre_id_fkey FOREIGN KEY (madre_id)
        REFERENCES animales (animal_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE celo_registros (
    celo_id        INT           NOT NULL AUTO_INCREMENT,
    animal_id      INT           NOT NULL,
    fecha          DATE          NOT NULL,
    observaciones  VARCHAR(255)  NULL,
    creado_en      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (celo_id),
    CONSTRAINT celo_registros_animal_id_fkey FOREIGN KEY (animal_id)
        REFERENCES animales (animal_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE produccion_leche (
    leche_id   INT           NOT NULL AUTO_INCREMENT,
    animal_id  INT           NOT NULL,
    fecha      DATE          NOT NULL,
    litros     DECIMAL(8,2)  NOT NULL,
    creado_en  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (leche_id),
    CONSTRAINT produccion_leche_animal_id_fkey FOREIGN KEY (animal_id)
        REFERENCES animales (animal_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE incidencias (
    incidencia_id  INT            NOT NULL AUTO_INCREMENT,
    animal_id      INT            NOT NULL,
    fecha          DATE           NOT NULL,
    tipo           VARCHAR(12)    NOT NULL,
    descripcion    VARCHAR(255)   NOT NULL,
    costo          DECIMAL(12,2)  NULL,
    creado_en      TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (incidencia_id),
    CONSTRAINT incidencias_tipo_check CHECK (tipo IN ('vacuna', 'alimento', 'salud', 'otro')),
    CONSTRAINT incidencias_animal_id_fkey FOREIGN KEY (animal_id)
        REFERENCES animales (animal_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  Cultivos
-- ------------------------------------------------------------
CREATE TABLE cultivos (
    cultivo_id     INT            NOT NULL AUTO_INCREMENT,
    empresa_id     INT            NOT NULL,
    especie_id     INT            NOT NULL,
    nombre         VARCHAR(120)   NOT NULL,
    fecha_siembra  DATE           NOT NULL,
    area           DECIMAL(10,2)  NULL,
    estado         VARCHAR(10)    NOT NULL DEFAULT 'activo',
    notas          TEXT           NULL,
    creado_en      TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (cultivo_id),
    CONSTRAINT cultivos_estado_check CHECK (estado IN ('activo', 'cosechado')),
    CONSTRAINT cultivos_empresa_id_fkey FOREIGN KEY (empresa_id)
        REFERENCES empresas (empresa_id) ON DELETE CASCADE,
    CONSTRAINT cultivos_especie_id_fkey FOREIGN KEY (especie_id)
        REFERENCES especies (especie_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cultivo_aplicaciones (
    aplicacion_id  INT            NOT NULL AUTO_INCREMENT,
    cultivo_id     INT            NOT NULL,
    fecha          DATE           NOT NULL,
    tipo           VARCHAR(12)    NOT NULL,
    producto       VARCHAR(150)   NOT NULL,
    cantidad       VARCHAR(50)    NULL,
    costo          DECIMAL(12,2)  NULL,
    creado_en      TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (aplicacion_id),
    CONSTRAINT cultivo_aplicaciones_tipo_check CHECK (tipo IN ('abono', 'fumigacion', 'riego', 'otro')),
    CONSTRAINT cultivo_aplicaciones_cultivo_id_fkey FOREIGN KEY (cultivo_id)
        REFERENCES cultivos (cultivo_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  Piscicultura
-- ------------------------------------------------------------
CREATE TABLE lotes_pez (
    lote_id           INT           NOT NULL AUTO_INCREMENT,
    empresa_id        INT           NOT NULL,
    especie_id        INT           NOT NULL,
    nombre            VARCHAR(120)  NOT NULL,
    fecha_siembra     DATE          NOT NULL,
    cantidad_inicial  INT           NULL,
    estado            VARCHAR(10)   NOT NULL DEFAULT 'activo',
    notas             TEXT          NULL,
    creado_en         TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (lote_id),
    CONSTRAINT lotes_pez_estado_check CHECK (estado IN ('activo', 'cosechado')),
    CONSTRAINT lotes_pez_empresa_id_fkey FOREIGN KEY (empresa_id)
        REFERENCES empresas (empresa_id) ON DELETE CASCADE,
    CONSTRAINT lotes_pez_especie_id_fkey FOREIGN KEY (especie_id)
        REFERENCES especies (especie_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE lote_pez_registros (
    registro_id    INT            NOT NULL AUTO_INCREMENT,
    lote_id        INT            NOT NULL,
    periodo        VARCHAR(7)     NOT NULL,
    comida_kg      DECIMAL(10,2)  NULL,
    peso_promedio  DECIMAL(8,2)   NULL,
    observaciones  VARCHAR(255)   NULL,
    creado_en      TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (registro_id),
    UNIQUE KEY lote_pez_registros_lote_id_periodo_key (lote_id, periodo),
    CONSTRAINT lote_pez_registros_lote_id_fkey FOREIGN KEY (lote_id)
        REFERENCES lotes_pez (lote_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  Ventas (de un cultivo O de un lote de peces, nunca ambos)
-- ------------------------------------------------------------
CREATE TABLE ventas (
    venta_id    INT            NOT NULL AUTO_INCREMENT,
    empresa_id  INT            NOT NULL,
    cultivo_id  INT            NULL,
    lote_id     INT            NULL,
    fecha       DATE           NOT NULL,
    kilos       DECIMAL(10,2)  NOT NULL,
    valor_kilo  DECIMAL(12,2)  NOT NULL,
    comprador   VARCHAR(150)   NULL,
    creado_en   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (venta_id),
    -- La regla "cultivo_id XOR lote_id" la valida Venta::registrar() en PHP:
    -- MySQL 8 no permite un CHECK sobre columnas con FK ON DELETE CASCADE.
    CONSTRAINT ventas_empresa_id_fkey FOREIGN KEY (empresa_id)
        REFERENCES empresas (empresa_id) ON DELETE CASCADE,
    CONSTRAINT ventas_cultivo_id_fkey FOREIGN KEY (cultivo_id)
        REFERENCES cultivos (cultivo_id) ON DELETE CASCADE,
    CONSTRAINT ventas_lote_id_fkey FOREIGN KEY (lote_id)
        REFERENCES lotes_pez (lote_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  Datos (los del volcado PostgreSQL)
-- ------------------------------------------------------------
INSERT INTO empresas (empresa_id, nombre, nit, tipo, direccion, telefono, activo, creado_en) VALUES
    (3, 'la granja', '1', 'rural', 'san andres', '1', 1, '2026-11-20 15:22:37');

-- Usuario administrador:  usuario = admin   /   contraseña = admin123
-- ¡Cámbiala después del primer inicio de sesión, sobre todo en un hosting público!
INSERT INTO usuarios (usuario_id, nombre, usuario, email, password_hash, activo, ultimo_acceso, creado_en, rol, empresa_id) VALUES
    (1, 'Administrador', 'admin', 'admin@balosoft.local',
     '$2y$12$Up8TlM2Fjwlg6EvG4nM/x.bM6yLA6l7lbzoZs4fFb8CsccJutqBKS',
     1, '2026-11-20 16:11:20', '2026-11-20 14:41:22', 'admin', NULL);

-- Continuar los autoincrementos donde los dejó PostgreSQL.
ALTER TABLE animales             AUTO_INCREMENT = 4;
ALTER TABLE celo_registros       AUTO_INCREMENT = 2;
ALTER TABLE cultivo_aplicaciones AUTO_INCREMENT = 3;
ALTER TABLE cultivos             AUTO_INCREMENT = 3;
ALTER TABLE empresas             AUTO_INCREMENT = 6;
ALTER TABLE especies             AUTO_INCREMENT = 7;
ALTER TABLE incidencias          AUTO_INCREMENT = 3;
ALTER TABLE lote_pez_registros   AUTO_INCREMENT = 4;
ALTER TABLE lotes_pez            AUTO_INCREMENT = 3;
ALTER TABLE produccion_leche     AUTO_INCREMENT = 3;
ALTER TABLE usuarios             AUTO_INCREMENT = 4;
ALTER TABLE ventas               AUTO_INCREMENT = 5;

SET FOREIGN_KEY_CHECKS = 1;
