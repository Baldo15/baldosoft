-- ============================================================
--  Balosoft · Volcado de base de datos (PostgreSQL)
--  Generado con pg_dump. Incluye estructura y datos.
--
--  Despliegue en OTRA base de datos:
--   1) Crear la base (una sola vez), conectado a la base "postgres":
--        CREATE DATABASE balosoft WITH ENCODING 'UTF8' TEMPLATE template0;
--   2) Restaurar este archivo dentro de "balosoft":
--        psql -U postgres -d balosoft -f balosoft.sql
--      (o importarlo desde pgAdmin4 teniendo seleccionada la base balosoft)
--
--  Usuario administrador incluido:  admin / admin123
-- ============================================================

--
-- PostgreSQL database dump
--

\restrict IyKhT5ywz0b4OfUjcOyHbvHEMJzacELiaJJ8DiqeBIClRukNRyOyPiJUUh4vVbM

-- Dumped from database version 18.7
-- Dumped by pg_dump version 18.7

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: animales; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.animales (
    animal_id integer NOT NULL,
    empresa_id integer NOT NULL,
    especie_id integer NOT NULL,
    nombre character varying(120) NOT NULL,
    sexo character(1) NOT NULL,
    fecha_nacimiento date,
    madre_id integer,
    padre character varying(120),
    foto character varying(255),
    estado character varying(10) DEFAULT 'activo'::character varying NOT NULL,
    notas text,
    creado_en timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT animales_estado_check CHECK (((estado)::text = ANY ((ARRAY['activo'::character varying, 'vendido'::character varying, 'muerto'::character varying])::text[]))),
    CONSTRAINT animales_sexo_check CHECK ((sexo = ANY (ARRAY['M'::bpchar, 'H'::bpchar])))
);


--
-- Name: animales_animal_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.animales_animal_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: animales_animal_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.animales_animal_id_seq OWNED BY public.animales.animal_id;


--
-- Name: celo_registros; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.celo_registros (
    celo_id integer NOT NULL,
    animal_id integer NOT NULL,
    fecha date NOT NULL,
    observaciones character varying(255),
    creado_en timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: celo_registros_celo_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.celo_registros_celo_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: celo_registros_celo_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.celo_registros_celo_id_seq OWNED BY public.celo_registros.celo_id;


--
-- Name: cultivo_aplicaciones; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cultivo_aplicaciones (
    aplicacion_id integer NOT NULL,
    cultivo_id integer NOT NULL,
    fecha date NOT NULL,
    tipo character varying(12) NOT NULL,
    producto character varying(150) NOT NULL,
    cantidad character varying(50),
    costo numeric(12,2),
    creado_en timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT cultivo_aplicaciones_tipo_check CHECK (((tipo)::text = ANY ((ARRAY['abono'::character varying, 'fumigacion'::character varying, 'riego'::character varying, 'otro'::character varying])::text[])))
);


--
-- Name: cultivo_aplicaciones_aplicacion_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.cultivo_aplicaciones_aplicacion_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: cultivo_aplicaciones_aplicacion_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.cultivo_aplicaciones_aplicacion_id_seq OWNED BY public.cultivo_aplicaciones.aplicacion_id;


--
-- Name: cultivos; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cultivos (
    cultivo_id integer NOT NULL,
    empresa_id integer NOT NULL,
    especie_id integer NOT NULL,
    nombre character varying(120) NOT NULL,
    fecha_siembra date NOT NULL,
    area numeric(10,2),
    estado character varying(10) DEFAULT 'activo'::character varying NOT NULL,
    notas text,
    creado_en timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT cultivos_estado_check CHECK (((estado)::text = ANY ((ARRAY['activo'::character varying, 'cosechado'::character varying])::text[])))
);


--
-- Name: cultivos_cultivo_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.cultivos_cultivo_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: cultivos_cultivo_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.cultivos_cultivo_id_seq OWNED BY public.cultivos.cultivo_id;


--
-- Name: empresas; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.empresas (
    empresa_id integer NOT NULL,
    nombre character varying(150) NOT NULL,
    nit character varying(30),
    tipo character varying(10) NOT NULL,
    direccion character varying(200),
    telefono character varying(30),
    activo smallint DEFAULT 1 NOT NULL,
    creado_en timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT empresas_tipo_check CHECK (((tipo)::text = ANY ((ARRAY['rural'::character varying, 'urbana'::character varying])::text[])))
);


--
-- Name: empresas_empresa_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.empresas_empresa_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: empresas_empresa_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.empresas_empresa_id_seq OWNED BY public.empresas.empresa_id;


--
-- Name: especies; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.especies (
    especie_id integer NOT NULL,
    empresa_id integer NOT NULL,
    nombre character varying(120) NOT NULL,
    tipo character varying(10) NOT NULL,
    creado_en timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT especies_tipo_check CHECK (((tipo)::text = ANY ((ARRAY['pez'::character varying, 'ganado'::character varying, 'agricola'::character varying])::text[])))
);


--
-- Name: especies_especie_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.especies_especie_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: especies_especie_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.especies_especie_id_seq OWNED BY public.especies.especie_id;


--
-- Name: incidencias; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.incidencias (
    incidencia_id integer NOT NULL,
    animal_id integer NOT NULL,
    fecha date NOT NULL,
    tipo character varying(12) NOT NULL,
    descripcion character varying(255) NOT NULL,
    costo numeric(12,2),
    creado_en timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT incidencias_tipo_check CHECK (((tipo)::text = ANY ((ARRAY['vacuna'::character varying, 'alimento'::character varying, 'salud'::character varying, 'otro'::character varying])::text[])))
);


--
-- Name: incidencias_incidencia_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.incidencias_incidencia_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: incidencias_incidencia_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.incidencias_incidencia_id_seq OWNED BY public.incidencias.incidencia_id;


--
-- Name: lote_pez_registros; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.lote_pez_registros (
    registro_id integer NOT NULL,
    lote_id integer NOT NULL,
    periodo character varying(7) NOT NULL,
    comida_kg numeric(10,2),
    peso_promedio numeric(8,2),
    observaciones character varying(255),
    creado_en timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: lote_pez_registros_registro_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.lote_pez_registros_registro_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: lote_pez_registros_registro_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.lote_pez_registros_registro_id_seq OWNED BY public.lote_pez_registros.registro_id;


--
-- Name: lotes_pez; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.lotes_pez (
    lote_id integer NOT NULL,
    empresa_id integer NOT NULL,
    especie_id integer NOT NULL,
    nombre character varying(120) NOT NULL,
    fecha_siembra date NOT NULL,
    cantidad_inicial integer,
    estado character varying(10) DEFAULT 'activo'::character varying NOT NULL,
    notas text,
    creado_en timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT lotes_pez_estado_check CHECK (((estado)::text = ANY ((ARRAY['activo'::character varying, 'cosechado'::character varying])::text[])))
);


--
-- Name: lotes_pez_lote_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.lotes_pez_lote_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: lotes_pez_lote_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.lotes_pez_lote_id_seq OWNED BY public.lotes_pez.lote_id;


--
-- Name: produccion_leche; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.produccion_leche (
    leche_id integer NOT NULL,
    animal_id integer NOT NULL,
    fecha date NOT NULL,
    litros numeric(8,2) NOT NULL,
    creado_en timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: produccion_leche_leche_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.produccion_leche_leche_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: produccion_leche_leche_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.produccion_leche_leche_id_seq OWNED BY public.produccion_leche.leche_id;


--
-- Name: usuarios; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.usuarios (
    usuario_id integer CONSTRAINT usuarios_id_not_null NOT NULL,
    nombre character varying(120) NOT NULL,
    usuario character varying(60) NOT NULL,
    email character varying(150) NOT NULL,
    password_hash character varying(255) NOT NULL,
    activo smallint DEFAULT 1 NOT NULL,
    ultimo_acceso timestamp without time zone,
    creado_en timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    rol character varying(10) DEFAULT 'operador'::character varying NOT NULL,
    empresa_id integer,
    CONSTRAINT usuarios_rol_check CHECK (((rol)::text = ANY ((ARRAY['admin'::character varying, 'operador'::character varying])::text[])))
);


--
-- Name: usuarios_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.usuarios_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: usuarios_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.usuarios_id_seq OWNED BY public.usuarios.usuario_id;


--
-- Name: ventas; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.ventas (
    venta_id integer NOT NULL,
    empresa_id integer NOT NULL,
    cultivo_id integer,
    lote_id integer,
    fecha date NOT NULL,
    kilos numeric(10,2) NOT NULL,
    valor_kilo numeric(12,2) NOT NULL,
    comprador character varying(150),
    creado_en timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT ventas_check CHECK (((cultivo_id IS NOT NULL) <> (lote_id IS NOT NULL)))
);


--
-- Name: ventas_venta_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.ventas_venta_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: ventas_venta_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.ventas_venta_id_seq OWNED BY public.ventas.venta_id;


--
-- Name: animales animal_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animales ALTER COLUMN animal_id SET DEFAULT nextval('public.animales_animal_id_seq'::regclass);


--
-- Name: celo_registros celo_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.celo_registros ALTER COLUMN celo_id SET DEFAULT nextval('public.celo_registros_celo_id_seq'::regclass);


--
-- Name: cultivo_aplicaciones aplicacion_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cultivo_aplicaciones ALTER COLUMN aplicacion_id SET DEFAULT nextval('public.cultivo_aplicaciones_aplicacion_id_seq'::regclass);


--
-- Name: cultivos cultivo_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cultivos ALTER COLUMN cultivo_id SET DEFAULT nextval('public.cultivos_cultivo_id_seq'::regclass);


--
-- Name: empresas empresa_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.empresas ALTER COLUMN empresa_id SET DEFAULT nextval('public.empresas_empresa_id_seq'::regclass);


--
-- Name: especies especie_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.especies ALTER COLUMN especie_id SET DEFAULT nextval('public.especies_especie_id_seq'::regclass);


--
-- Name: incidencias incidencia_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.incidencias ALTER COLUMN incidencia_id SET DEFAULT nextval('public.incidencias_incidencia_id_seq'::regclass);


--
-- Name: lote_pez_registros registro_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lote_pez_registros ALTER COLUMN registro_id SET DEFAULT nextval('public.lote_pez_registros_registro_id_seq'::regclass);


--
-- Name: lotes_pez lote_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lotes_pez ALTER COLUMN lote_id SET DEFAULT nextval('public.lotes_pez_lote_id_seq'::regclass);


--
-- Name: produccion_leche leche_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.produccion_leche ALTER COLUMN leche_id SET DEFAULT nextval('public.produccion_leche_leche_id_seq'::regclass);


--
-- Name: usuarios usuario_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.usuarios ALTER COLUMN usuario_id SET DEFAULT nextval('public.usuarios_id_seq'::regclass);


--
-- Name: ventas venta_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ventas ALTER COLUMN venta_id SET DEFAULT nextval('public.ventas_venta_id_seq'::regclass);


--
-- Data for Name: animales; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.animales (animal_id, empresa_id, especie_id, nombre, sexo, fecha_nacimiento, madre_id, padre, foto, estado, notas, creado_en) FROM stdin;
\.


--
-- Data for Name: celo_registros; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.celo_registros (celo_id, animal_id, fecha, observaciones, creado_en) FROM stdin;
\.


--
-- Data for Name: cultivo_aplicaciones; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.cultivo_aplicaciones (aplicacion_id, cultivo_id, fecha, tipo, producto, cantidad, costo, creado_en) FROM stdin;
\.


--
-- Data for Name: cultivos; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.cultivos (cultivo_id, empresa_id, especie_id, nombre, fecha_siembra, area, estado, notas, creado_en) FROM stdin;
\.


--
-- Data for Name: empresas; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.empresas (empresa_id, nombre, nit, tipo, direccion, telefono, activo, creado_en) FROM stdin;
3	la granja	1	rural	san andres	1	1	2026-11-20 15:22:37.826456
\.


--
-- Data for Name: especies; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.especies (especie_id, empresa_id, nombre, tipo, creado_en) FROM stdin;
\.


--
-- Data for Name: incidencias; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.incidencias (incidencia_id, animal_id, fecha, tipo, descripcion, costo, creado_en) FROM stdin;
\.


--
-- Data for Name: lote_pez_registros; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.lote_pez_registros (registro_id, lote_id, periodo, comida_kg, peso_promedio, observaciones, creado_en) FROM stdin;
\.


--
-- Data for Name: lotes_pez; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.lotes_pez (lote_id, empresa_id, especie_id, nombre, fecha_siembra, cantidad_inicial, estado, notas, creado_en) FROM stdin;
\.


--
-- Data for Name: produccion_leche; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.produccion_leche (leche_id, animal_id, fecha, litros, creado_en) FROM stdin;
\.


--
-- Data for Name: usuarios; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.usuarios (usuario_id, nombre, usuario, email, password_hash, activo, ultimo_acceso, creado_en, rol, empresa_id) FROM stdin;
1	Administrador	admin	admin@balosoft.local	$2y$12$Up8TlM2Fjwlg6EvG4nM/x.bM6yLA6l7lbzoZs4fFb8CsccJutqBKS	1	2026-11-20 16:11:20.379612	2026-11-20 14:41:22.293706	admin	\N
\.


--
-- Data for Name: ventas; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.ventas (venta_id, empresa_id, cultivo_id, lote_id, fecha, kilos, valor_kilo, comprador, creado_en) FROM stdin;
\.


--
-- Name: animales_animal_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.animales_animal_id_seq', 3, true);


--
-- Name: celo_registros_celo_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.celo_registros_celo_id_seq', 1, true);


--
-- Name: cultivo_aplicaciones_aplicacion_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.cultivo_aplicaciones_aplicacion_id_seq', 2, true);


--
-- Name: cultivos_cultivo_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.cultivos_cultivo_id_seq', 2, true);


--
-- Name: empresas_empresa_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.empresas_empresa_id_seq', 5, true);


--
-- Name: especies_especie_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.especies_especie_id_seq', 6, true);


--
-- Name: incidencias_incidencia_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.incidencias_incidencia_id_seq', 2, true);


--
-- Name: lote_pez_registros_registro_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.lote_pez_registros_registro_id_seq', 3, true);


--
-- Name: lotes_pez_lote_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.lotes_pez_lote_id_seq', 2, true);


--
-- Name: produccion_leche_leche_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.produccion_leche_leche_id_seq', 2, true);


--
-- Name: usuarios_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.usuarios_id_seq', 3, true);


--
-- Name: ventas_venta_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.ventas_venta_id_seq', 4, true);


--
-- Name: animales animales_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animales
    ADD CONSTRAINT animales_pkey PRIMARY KEY (animal_id);


--
-- Name: celo_registros celo_registros_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.celo_registros
    ADD CONSTRAINT celo_registros_pkey PRIMARY KEY (celo_id);


--
-- Name: cultivo_aplicaciones cultivo_aplicaciones_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cultivo_aplicaciones
    ADD CONSTRAINT cultivo_aplicaciones_pkey PRIMARY KEY (aplicacion_id);


--
-- Name: cultivos cultivos_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cultivos
    ADD CONSTRAINT cultivos_pkey PRIMARY KEY (cultivo_id);


--
-- Name: empresas empresas_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.empresas
    ADD CONSTRAINT empresas_pkey PRIMARY KEY (empresa_id);


--
-- Name: especies especies_empresa_id_nombre_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.especies
    ADD CONSTRAINT especies_empresa_id_nombre_key UNIQUE (empresa_id, nombre);


--
-- Name: especies especies_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.especies
    ADD CONSTRAINT especies_pkey PRIMARY KEY (especie_id);


--
-- Name: incidencias incidencias_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.incidencias
    ADD CONSTRAINT incidencias_pkey PRIMARY KEY (incidencia_id);


--
-- Name: lote_pez_registros lote_pez_registros_lote_id_periodo_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lote_pez_registros
    ADD CONSTRAINT lote_pez_registros_lote_id_periodo_key UNIQUE (lote_id, periodo);


--
-- Name: lote_pez_registros lote_pez_registros_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lote_pez_registros
    ADD CONSTRAINT lote_pez_registros_pkey PRIMARY KEY (registro_id);


--
-- Name: lotes_pez lotes_pez_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lotes_pez
    ADD CONSTRAINT lotes_pez_pkey PRIMARY KEY (lote_id);


--
-- Name: produccion_leche produccion_leche_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.produccion_leche
    ADD CONSTRAINT produccion_leche_pkey PRIMARY KEY (leche_id);


--
-- Name: usuarios usuarios_email_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.usuarios
    ADD CONSTRAINT usuarios_email_key UNIQUE (email);


--
-- Name: usuarios usuarios_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.usuarios
    ADD CONSTRAINT usuarios_pkey PRIMARY KEY (usuario_id);


--
-- Name: usuarios usuarios_usuario_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.usuarios
    ADD CONSTRAINT usuarios_usuario_key UNIQUE (usuario);


--
-- Name: ventas ventas_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ventas
    ADD CONSTRAINT ventas_pkey PRIMARY KEY (venta_id);


--
-- Name: animales animales_empresa_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animales
    ADD CONSTRAINT animales_empresa_id_fkey FOREIGN KEY (empresa_id) REFERENCES public.empresas(empresa_id) ON DELETE CASCADE;


--
-- Name: animales animales_especie_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animales
    ADD CONSTRAINT animales_especie_id_fkey FOREIGN KEY (especie_id) REFERENCES public.especies(especie_id);


--
-- Name: animales animales_madre_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animales
    ADD CONSTRAINT animales_madre_id_fkey FOREIGN KEY (madre_id) REFERENCES public.animales(animal_id) ON DELETE SET NULL;


--
-- Name: celo_registros celo_registros_animal_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.celo_registros
    ADD CONSTRAINT celo_registros_animal_id_fkey FOREIGN KEY (animal_id) REFERENCES public.animales(animal_id) ON DELETE CASCADE;


--
-- Name: cultivo_aplicaciones cultivo_aplicaciones_cultivo_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cultivo_aplicaciones
    ADD CONSTRAINT cultivo_aplicaciones_cultivo_id_fkey FOREIGN KEY (cultivo_id) REFERENCES public.cultivos(cultivo_id) ON DELETE CASCADE;


--
-- Name: cultivos cultivos_empresa_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cultivos
    ADD CONSTRAINT cultivos_empresa_id_fkey FOREIGN KEY (empresa_id) REFERENCES public.empresas(empresa_id) ON DELETE CASCADE;


--
-- Name: cultivos cultivos_especie_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cultivos
    ADD CONSTRAINT cultivos_especie_id_fkey FOREIGN KEY (especie_id) REFERENCES public.especies(especie_id);


--
-- Name: especies especies_empresa_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.especies
    ADD CONSTRAINT especies_empresa_id_fkey FOREIGN KEY (empresa_id) REFERENCES public.empresas(empresa_id) ON DELETE CASCADE;


--
-- Name: incidencias incidencias_animal_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.incidencias
    ADD CONSTRAINT incidencias_animal_id_fkey FOREIGN KEY (animal_id) REFERENCES public.animales(animal_id) ON DELETE CASCADE;


--
-- Name: lote_pez_registros lote_pez_registros_lote_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lote_pez_registros
    ADD CONSTRAINT lote_pez_registros_lote_id_fkey FOREIGN KEY (lote_id) REFERENCES public.lotes_pez(lote_id) ON DELETE CASCADE;


--
-- Name: lotes_pez lotes_pez_empresa_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lotes_pez
    ADD CONSTRAINT lotes_pez_empresa_id_fkey FOREIGN KEY (empresa_id) REFERENCES public.empresas(empresa_id) ON DELETE CASCADE;


--
-- Name: lotes_pez lotes_pez_especie_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lotes_pez
    ADD CONSTRAINT lotes_pez_especie_id_fkey FOREIGN KEY (especie_id) REFERENCES public.especies(especie_id);


--
-- Name: produccion_leche produccion_leche_animal_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.produccion_leche
    ADD CONSTRAINT produccion_leche_animal_id_fkey FOREIGN KEY (animal_id) REFERENCES public.animales(animal_id) ON DELETE CASCADE;


--
-- Name: usuarios usuarios_empresa_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.usuarios
    ADD CONSTRAINT usuarios_empresa_id_fkey FOREIGN KEY (empresa_id) REFERENCES public.empresas(empresa_id) ON DELETE SET NULL;


--
-- Name: ventas ventas_cultivo_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ventas
    ADD CONSTRAINT ventas_cultivo_id_fkey FOREIGN KEY (cultivo_id) REFERENCES public.cultivos(cultivo_id) ON DELETE CASCADE;


--
-- Name: ventas ventas_empresa_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ventas
    ADD CONSTRAINT ventas_empresa_id_fkey FOREIGN KEY (empresa_id) REFERENCES public.empresas(empresa_id) ON DELETE CASCADE;


--
-- Name: ventas ventas_lote_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ventas
    ADD CONSTRAINT ventas_lote_id_fkey FOREIGN KEY (lote_id) REFERENCES public.lotes_pez(lote_id) ON DELETE CASCADE;


--
-- PostgreSQL database dump complete
--

\unrestrict IyKhT5ywz0b4OfUjcOyHbvHEMJzacELiaJJ8DiqeBIClRukNRyOyPiJUUh4vVbM

