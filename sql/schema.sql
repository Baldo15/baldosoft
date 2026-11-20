-- ============================================================
--  Balosoft · Esquema de base de datos (PostgreSQL)
--
--  1) Crear la base (una sola vez), conectado a la base "postgres":
--        CREATE DATABASE balosoft WITH ENCODING 'UTF8' TEMPLATE template0;
--
--  2) Conectarse a "balosoft" y ejecutar este archivo:
--        psql -U postgres -d balosoft -f sql/schema.sql
--     (o abrirlo y ejecutarlo desde pgAdmin4 sobre la base balosoft)
-- ============================================================

-- ------------------------------------------------------------
--  Usuarios del sistema
-- ------------------------------------------------------------
-- rol: 'admin' (todo) u 'operador' (asignado a una finca).
-- empresa_id: finca asignada al operador (la FK se agrega tras crear empresas).
CREATE TABLE IF NOT EXISTS usuarios (
    usuario_id     SERIAL        PRIMARY KEY,
    nombre         VARCHAR(120)  NOT NULL,
    usuario        VARCHAR(60)   NOT NULL UNIQUE,
    email          VARCHAR(150)  NOT NULL UNIQUE,
    password_hash  VARCHAR(255)  NOT NULL,
    activo         SMALLINT      NOT NULL DEFAULT 1,
    rol            VARCHAR(10)   NOT NULL DEFAULT 'operador' CHECK (rol IN ('admin', 'operador')),
    empresa_id     INT           NULL,
    ultimo_acceso  TIMESTAMP     NULL,
    creado_en      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Usuario administrador por defecto.
-- Credenciales:  usuario = admin   /   contraseña = admin123
-- (El hash fue generado con password_hash() y PASSWORD_DEFAULT / bcrypt.)
-- ¡Cambia la contraseña después del primer inicio de sesión!
INSERT INTO usuarios (nombre, usuario, email, password_hash, activo, rol)
VALUES (
    'Administrador',
    'admin',
    'admin@balosoft.local',
    '$2y$12$Up8TlM2Fjwlg6EvG4nM/x.bM6yLA6l7lbzoZs4fFb8CsccJutqBKS',
    1,
    'admin'
)
ON CONFLICT (usuario) DO NOTHING;

-- ------------------------------------------------------------
--  Empresas (rurales o urbanas)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS empresas (
    empresa_id  SERIAL        PRIMARY KEY,
    nombre      VARCHAR(150)  NOT NULL,
    nit         VARCHAR(30)   NULL,
    tipo        VARCHAR(10)   NOT NULL CHECK (tipo IN ('rural', 'urbana')),
    direccion   VARCHAR(200)  NULL,
    telefono    VARCHAR(30)   NULL,
    activo      SMALLINT      NOT NULL DEFAULT 1,
    creado_en   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- FK de usuarios.empresa_id -> empresas (se agrega aquí porque empresas se crea después).
DO $$ BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'usuarios_empresa_fk') THEN
        ALTER TABLE usuarios
            ADD CONSTRAINT usuarios_empresa_fk FOREIGN KEY (empresa_id)
            REFERENCES empresas(empresa_id) ON DELETE SET NULL;
    END IF;
END $$;

-- ------------------------------------------------------------
--  Fincas (empresas rurales): especies y ganado
-- ------------------------------------------------------------

-- Catálogo de especies por finca (pez / ganado / agrícola).
CREATE TABLE IF NOT EXISTS especies (
    especie_id  SERIAL        PRIMARY KEY,
    empresa_id  INT           NOT NULL REFERENCES empresas(empresa_id) ON DELETE CASCADE,
    nombre      VARCHAR(120)  NOT NULL,
    tipo        VARCHAR(10)   NOT NULL CHECK (tipo IN ('pez', 'ganado', 'agricola')),
    creado_en   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, nombre)
);

-- Ganado: animales individuales.
CREATE TABLE IF NOT EXISTS animales (
    animal_id         SERIAL        PRIMARY KEY,
    empresa_id        INT           NOT NULL REFERENCES empresas(empresa_id) ON DELETE CASCADE,
    especie_id        INT           NOT NULL REFERENCES especies(especie_id),
    nombre            VARCHAR(120)  NOT NULL,
    sexo              CHAR(1)       NOT NULL CHECK (sexo IN ('M', 'H')),
    fecha_nacimiento  DATE          NULL,
    madre_id          INT           NULL REFERENCES animales(animal_id) ON DELETE SET NULL,
    padre             VARCHAR(120)  NULL,
    foto              VARCHAR(255)  NULL,
    estado            VARCHAR(10)   NOT NULL DEFAULT 'activo' CHECK (estado IN ('activo', 'vendido', 'muerto')),
    notas             TEXT          NULL,
    creado_en         TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Ciclo de celo (solo hembras).
CREATE TABLE IF NOT EXISTS celo_registros (
    celo_id        SERIAL        PRIMARY KEY,
    animal_id      INT           NOT NULL REFERENCES animales(animal_id) ON DELETE CASCADE,
    fecha          DATE          NOT NULL,
    observaciones  VARCHAR(255)  NULL,
    creado_en      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Producción de leche.
CREATE TABLE IF NOT EXISTS produccion_leche (
    leche_id    SERIAL        PRIMARY KEY,
    animal_id   INT           NOT NULL REFERENCES animales(animal_id) ON DELETE CASCADE,
    fecha       DATE          NOT NULL,
    litros      NUMERIC(8,2)  NOT NULL,
    creado_en   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Incidencias: todo lo que se le hace al animal (vacunas, comida comprada, salud...).
CREATE TABLE IF NOT EXISTS incidencias (
    incidencia_id  SERIAL        PRIMARY KEY,
    animal_id      INT           NOT NULL REFERENCES animales(animal_id) ON DELETE CASCADE,
    fecha          DATE          NOT NULL,
    tipo           VARCHAR(12)   NOT NULL CHECK (tipo IN ('vacuna', 'alimento', 'salud', 'otro')),
    descripcion    VARCHAR(255)  NOT NULL,
    costo          NUMERIC(12,2) NULL,
    creado_en      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------------------------------------
--  Pescados: lotes y registro mensual
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS lotes_pez (
    lote_id          SERIAL        PRIMARY KEY,
    empresa_id       INT           NOT NULL REFERENCES empresas(empresa_id) ON DELETE CASCADE,
    especie_id       INT           NOT NULL REFERENCES especies(especie_id),
    nombre           VARCHAR(120)  NOT NULL,
    fecha_siembra    DATE          NOT NULL,
    cantidad_inicial INT           NULL,
    estado           VARCHAR(10)   NOT NULL DEFAULT 'activo' CHECK (estado IN ('activo', 'cosechado')),
    notas            TEXT          NULL,
    creado_en        TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Registro mensual de cada lote: comida dada y peso promedio por pez.
CREATE TABLE IF NOT EXISTS lote_pez_registros (
    registro_id    SERIAL        PRIMARY KEY,
    lote_id        INT           NOT NULL REFERENCES lotes_pez(lote_id) ON DELETE CASCADE,
    periodo        VARCHAR(7)    NOT NULL,                   -- 'YYYY-MM'
    comida_kg      NUMERIC(10,2) NULL,
    peso_promedio  NUMERIC(8,2)  NULL,
    observaciones  VARCHAR(255)  NULL,
    creado_en      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (lote_id, periodo)
);

-- ------------------------------------------------------------
--  Cultivos agrícolas y sus aplicaciones (abonos, etc.)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS cultivos (
    cultivo_id     SERIAL        PRIMARY KEY,
    empresa_id     INT           NOT NULL REFERENCES empresas(empresa_id) ON DELETE CASCADE,
    especie_id     INT           NOT NULL REFERENCES especies(especie_id),
    nombre         VARCHAR(120)  NOT NULL,
    fecha_siembra  DATE          NOT NULL,
    area           NUMERIC(10,2) NULL,                       -- hectáreas
    estado         VARCHAR(10)   NOT NULL DEFAULT 'activo' CHECK (estado IN ('activo', 'cosechado')),
    notas          TEXT          NULL,
    creado_en      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS cultivo_aplicaciones (
    aplicacion_id  SERIAL        PRIMARY KEY,
    cultivo_id     INT           NOT NULL REFERENCES cultivos(cultivo_id) ON DELETE CASCADE,
    fecha          DATE          NOT NULL,
    tipo           VARCHAR(12)   NOT NULL CHECK (tipo IN ('abono', 'fumigacion', 'riego', 'otro')),
    producto       VARCHAR(150)  NOT NULL,
    cantidad       VARCHAR(50)   NULL,
    costo          NUMERIC(12,2) NULL,
    creado_en      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------------------------------------
--  Ventas por kilos (de un cultivo O de un lote de pescado)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS ventas (
    venta_id    SERIAL        PRIMARY KEY,
    empresa_id  INT           NOT NULL REFERENCES empresas(empresa_id) ON DELETE CASCADE,
    cultivo_id  INT           NULL REFERENCES cultivos(cultivo_id) ON DELETE CASCADE,
    lote_id     INT           NULL REFERENCES lotes_pez(lote_id) ON DELETE CASCADE,
    fecha       DATE          NOT NULL,
    kilos       NUMERIC(10,2) NOT NULL,
    valor_kilo  NUMERIC(12,2) NOT NULL,
    comprador   VARCHAR(150)  NULL,
    creado_en   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK ((cultivo_id IS NOT NULL) <> (lote_id IS NOT NULL))
);
