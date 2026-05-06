-- =====================================================================
-- SQL de creación de tablas y secuencias para módulo de configuración
-- automática de reportes (e_monitor11, e_monitor71, e_monitor11_1).
-- Motor: PostgreSQL.
-- =====================================================================

-- ---------------------------------------------------------------------
-- Secuencias
-- ---------------------------------------------------------------------
CREATE SEQUENCE IF NOT EXISTS seq_e_monitor11_idmnt_rpt
    START WITH 1
    INCREMENT BY 1
    NO MAXVALUE
    NO MINVALUE
    CACHE 1;

CREATE SEQUENCE IF NOT EXISTS seq_e_monitor11_1_idgen
    START WITH 1
    INCREMENT BY 1
    NO MAXVALUE
    NO MINVALUE
    CACHE 1;

-- ---------------------------------------------------------------------
-- Tabla maestra de reportes disponibles (catálogo)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS e_monitor71 (
    codigo_rpt   VARCHAR(20)  PRIMARY KEY,
    nombre_rpt   VARCHAR(150) NOT NULL,
    cmdexe_rpt   TEXT         NOT NULL
);

-- ---------------------------------------------------------------------
-- Tabla principal de configuración de generación automática
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS e_monitor11 (
    idmnt_rpt    INTEGER      PRIMARY KEY DEFAULT nextval('seq_e_monitor11_idmnt_rpt'),
    codigo_rpt   VARCHAR(20)  NOT NULL,
    fregen_rpt   SMALLINT     NOT NULL CHECK (fregen_rpt IN (1,2,3,4)),
    diagen_rpt   VARCHAR(50),
    horgen_rpt   VARCHAR(5)   NOT NULL,
    fecreg_rpt   TIMESTAMP    NOT NULL DEFAULT now(),
    codest_rpt   SMALLINT     NOT NULL DEFAULT 1 CHECK (codest_rpt IN (1,2)),
    cod_usuari   VARCHAR(30)  NOT NULL,
    CONSTRAINT fk_e_monitor11_codigo
        FOREIGN KEY (codigo_rpt) REFERENCES e_monitor71 (codigo_rpt)
);

CREATE INDEX IF NOT EXISTS idx_e_monitor11_estado ON e_monitor11 (codest_rpt);
CREATE INDEX IF NOT EXISTS idx_e_monitor11_codigo ON e_monitor11 (codigo_rpt);

-- ---------------------------------------------------------------------
-- Tabla de bitácora de generación de reportes
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS e_monitor11_1 (
    idgen        INTEGER     PRIMARY KEY DEFAULT nextval('seq_e_monitor11_1_idgen'),
    idmnt_rpt    INTEGER     NOT NULL,
    fecgen_rpt   TIMESTAMP   NOT NULL DEFAULT now(),
    rutgen_rpt   TEXT,
    stagen_rpt   SMALLINT    NOT NULL CHECK (stagen_rpt IN (1,2)),
    obsgen_rpt   TEXT,
    CONSTRAINT fk_e_monitor11_1_cfg
        FOREIGN KEY (idmnt_rpt) REFERENCES e_monitor11 (idmnt_rpt)
);

CREATE INDEX IF NOT EXISTS idx_e_monitor11_1_idmnt ON e_monitor11_1 (idmnt_rpt);
CREATE INDEX IF NOT EXISTS idx_e_monitor11_1_fecha ON e_monitor11_1 (fecgen_rpt);

-- ---------------------------------------------------------------------
-- Datos de ejemplo (catálogo de reportes)
-- ---------------------------------------------------------------------
INSERT INTO e_monitor71 (codigo_rpt, nombre_rpt, cmdexe_rpt) VALUES
    ('RPT001', 'Reporte de Producción',  'php /var/www/reportes/generar_rpt001.php'),
    ('RPT002', 'Reporte de Facturación', 'php /var/www/reportes/generar_rpt002.php'),
    ('RPT003', 'Reporte de Usuarios',    'php /var/www/reportes/generar_rpt003.php')
ON CONFLICT (codigo_rpt) DO NOTHING;
