--
-- PostgreSQL database dump
--

\restrict WRdqAQprhoQdpNx7581JJXResQWL8M2FLGdzIDDffBk0GO6c3MUTlXHCctGgOSU

-- Dumped from database version 18.6
-- Dumped by pg_dump version 18.6

-- Started on 2026-12-03 11:27:06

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

--
-- TOC entry 2 (class 3079 OID 17367)
-- Name: pgcrypto; Type: EXTENSION; Schema: -; Owner: -
--

CREATE EXTENSION IF NOT EXISTS pgcrypto WITH SCHEMA public;


--
-- TOC entry 5208 (class 0 OID 0)
-- Dependencies: 2
-- Name: EXTENSION pgcrypto; Type: COMMENT; Schema: -; Owner: 
--

COMMENT ON EXTENSION pgcrypto IS 'cryptographic functions';


--
-- TOC entry 926 (class 1247 OID 17454)
-- Name: doc_status_enum; Type: TYPE; Schema: public; Owner: postgres
--

CREATE TYPE public.doc_status_enum AS ENUM (
    'PENDING',
    'APPROVED',
    'REJECTED'
);


ALTER TYPE public.doc_status_enum OWNER TO postgres;

--
-- TOC entry 923 (class 1247 OID 17444)
-- Name: doc_type_enum; Type: TYPE; Schema: public; Owner: postgres
--

CREATE TYPE public.doc_type_enum AS ENUM (
    'KTP',
    'KK',
    'BUKU_NIKAH',
    'LAINNYA'
);


ALTER TYPE public.doc_type_enum OWNER TO postgres;

--
-- TOC entry 932 (class 1247 OID 17468)
-- Name: payment_method_enum; Type: TYPE; Schema: public; Owner: postgres
--

CREATE TYPE public.payment_method_enum AS ENUM (
    'QRIS',
    'CASH'
);


ALTER TYPE public.payment_method_enum OWNER TO postgres;

--
-- TOC entry 935 (class 1247 OID 17474)
-- Name: payment_status_enum; Type: TYPE; Schema: public; Owner: postgres
--

CREATE TYPE public.payment_status_enum AS ENUM (
    'PENDING',
    'PAID',
    'REJECTED'
);


ALTER TYPE public.payment_status_enum OWNER TO postgres;

--
-- TOC entry 929 (class 1247 OID 17462)
-- Name: payment_type_enum; Type: TYPE; Schema: public; Owner: postgres
--

CREATE TYPE public.payment_type_enum AS ENUM (
    'FIRST_MONTH',
    'MONTHLY'
);


ALTER TYPE public.payment_type_enum OWNER TO postgres;

--
-- TOC entry 911 (class 1247 OID 17406)
-- Name: role_enum; Type: TYPE; Schema: public; Owner: postgres
--

CREATE TYPE public.role_enum AS ENUM (
    'SUPERADMIN',
    'ADMIN',
    'USER'
);


ALTER TYPE public.role_enum OWNER TO postgres;

--
-- TOC entry 917 (class 1247 OID 17426)
-- Name: room_category_enum; Type: TYPE; Schema: public; Owner: postgres
--

CREATE TYPE public.room_category_enum AS ENUM (
    'PUTRA',
    'PUTRI',
    'KELUARGA',
    'CAMPUR'
);


ALTER TYPE public.room_category_enum OWNER TO postgres;

--
-- TOC entry 920 (class 1247 OID 17436)
-- Name: room_status_enum; Type: TYPE; Schema: public; Owner: postgres
--

CREATE TYPE public.room_status_enum AS ENUM (
    'AVAILABLE',
    'ON_HOLD',
    'OCCUPIED'
);


ALTER TYPE public.room_status_enum OWNER TO postgres;

--
-- TOC entry 938 (class 1247 OID 17482)
-- Name: ticket_status_enum; Type: TYPE; Schema: public; Owner: postgres
--

CREATE TYPE public.ticket_status_enum AS ENUM (
    'OPEN',
    'IN_PROGRESS',
    'RESOLVED'
);


ALTER TYPE public.ticket_status_enum OWNER TO postgres;

--
-- TOC entry 914 (class 1247 OID 17414)
-- Name: user_status_enum; Type: TYPE; Schema: public; Owner: postgres
--

CREATE TYPE public.user_status_enum AS ENUM (
    'GUEST',
    'PENDING_VERIFICATION',
    'PAYMENT_PENDING',
    'TENANT',
    'INACTIVE'
);


ALTER TYPE public.user_status_enum OWNER TO postgres;

SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- TOC entry 226 (class 1259 OID 17548)
-- Name: admin_kosan_access; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.admin_kosan_access (
    id_user integer NOT NULL,
    id_kosan integer NOT NULL
);


ALTER TABLE public.admin_kosan_access OWNER TO postgres;

--
-- TOC entry 237 (class 1259 OID 17669)
-- Name: email_outbox; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.email_outbox (
    id_email integer NOT NULL,
    id_user integer,
    to_email character varying(100) NOT NULL,
    subject character varying(200) NOT NULL,
    body_html text NOT NULL,
    sent boolean DEFAULT false NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE public.email_outbox OWNER TO postgres;

--
-- TOC entry 236 (class 1259 OID 17668)
-- Name: email_outbox_id_email_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.email_outbox_id_email_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.email_outbox_id_email_seq OWNER TO postgres;

--
-- TOC entry 5209 (class 0 OID 0)
-- Dependencies: 236
-- Name: email_outbox_id_email_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.email_outbox_id_email_seq OWNED BY public.email_outbox.id_email;


--
-- TOC entry 240 (class 1259 OID 17716)
-- Name: email_reminders; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.email_reminders (
    id_reminder integer NOT NULL,
    id_user integer NOT NULL,
    due_date date NOT NULL,
    reminder_type character varying(10) NOT NULL,
    status character varying(10) NOT NULL,
    attempted_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    sent_at timestamp without time zone,
    error_message text,
    CONSTRAINT email_reminders_reminder_type_check CHECK (((reminder_type)::text = ANY ((ARRAY['H-3'::character varying, 'DUE'::character varying])::text[]))),
    CONSTRAINT email_reminders_status_check CHECK (((status)::text = ANY ((ARRAY['SENDING'::character varying, 'SENT'::character varying, 'FAILED'::character varying])::text[])))
);


ALTER TABLE public.email_reminders OWNER TO postgres;

--
-- TOC entry 241 (class 1259 OID 17730)
-- Name: email_reminders_id_reminder_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.email_reminders_id_reminder_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.email_reminders_id_reminder_seq OWNER TO postgres;

--
-- TOC entry 5210 (class 0 OID 0)
-- Dependencies: 241
-- Name: email_reminders_id_reminder_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.email_reminders_id_reminder_seq OWNED BY public.email_reminders.id_reminder;


--
-- TOC entry 228 (class 1259 OID 17566)
-- Name: facilities; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.facilities (
    id_facility integer NOT NULL,
    nama_fasilitas character varying(50) NOT NULL
);


ALTER TABLE public.facilities OWNER TO postgres;

--
-- TOC entry 227 (class 1259 OID 17565)
-- Name: facilities_id_facility_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.facilities_id_facility_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.facilities_id_facility_seq OWNER TO postgres;

--
-- TOC entry 5211 (class 0 OID 0)
-- Dependencies: 227
-- Name: facilities_id_facility_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.facilities_id_facility_seq OWNED BY public.facilities.id_facility;


--
-- TOC entry 221 (class 1259 OID 17490)
-- Name: kosan; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.kosan (
    id_kosan integer NOT NULL,
    nama_kos character varying(100) NOT NULL,
    kategori public.room_category_enum NOT NULL,
    deskripsi text,
    lokasi text NOT NULL,
    qris_path character varying(255)
);


ALTER TABLE public.kosan OWNER TO postgres;

--
-- TOC entry 220 (class 1259 OID 17489)
-- Name: kosan_id_kosan_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.kosan_id_kosan_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.kosan_id_kosan_seq OWNER TO postgres;

--
-- TOC entry 5212 (class 0 OID 0)
-- Dependencies: 220
-- Name: kosan_id_kosan_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.kosan_id_kosan_seq OWNED BY public.kosan.id_kosan;


--
-- TOC entry 233 (class 1259 OID 17615)
-- Name: payments; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.payments (
    id_payment integer NOT NULL,
    id_user integer NOT NULL,
    id_kosan integer,
    nomor_kamar character varying(20),
    amount numeric(12,2) NOT NULL,
    payment_type public.payment_type_enum NOT NULL,
    payment_method public.payment_method_enum NOT NULL,
    payment_proof_path character varying(255),
    payment_status public.payment_status_enum DEFAULT 'PENDING'::public.payment_status_enum NOT NULL,
    catatan text,
    due_date date NOT NULL,
    paid_at timestamp without time zone,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE public.payments OWNER TO postgres;

--
-- TOC entry 232 (class 1259 OID 17614)
-- Name: payments_id_payment_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.payments_id_payment_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.payments_id_payment_seq OWNER TO postgres;

--
-- TOC entry 5213 (class 0 OID 0)
-- Dependencies: 232
-- Name: payments_id_payment_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.payments_id_payment_seq OWNED BY public.payments.id_payment;


--
-- TOC entry 229 (class 1259 OID 17576)
-- Name: room_facilities; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.room_facilities (
    id_room integer NOT NULL,
    id_facility integer NOT NULL
);


ALTER TABLE public.room_facilities OWNER TO postgres;

--
-- TOC entry 223 (class 1259 OID 17503)
-- Name: rooms; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.rooms (
    id_room integer NOT NULL,
    id_kosan integer NOT NULL,
    nomor_kamar character varying(20) NOT NULL,
    harga_per_bulan numeric(12,2) NOT NULL,
    status_kamar public.room_status_enum DEFAULT 'AVAILABLE'::public.room_status_enum NOT NULL,
    foto_kamar text,
    hold_expires_at timestamp without time zone,
    hold_reminder_sent_at timestamp without time zone
);


ALTER TABLE public.rooms OWNER TO postgres;

--
-- TOC entry 222 (class 1259 OID 17502)
-- Name: rooms_id_room_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.rooms_id_room_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.rooms_id_room_seq OWNER TO postgres;

--
-- TOC entry 5214 (class 0 OID 0)
-- Dependencies: 222
-- Name: rooms_id_room_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.rooms_id_room_seq OWNED BY public.rooms.id_room;


--
-- TOC entry 239 (class 1259 OID 17693)
-- Name: ticket_progress; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.ticket_progress (
    id_progress integer NOT NULL,
    id_ticket integer NOT NULL,
    id_user integer,
    catatan text NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE public.ticket_progress OWNER TO postgres;

--
-- TOC entry 238 (class 1259 OID 17692)
-- Name: ticket_progress_id_progress_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.ticket_progress_id_progress_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.ticket_progress_id_progress_seq OWNER TO postgres;

--
-- TOC entry 5215 (class 0 OID 0)
-- Dependencies: 238
-- Name: ticket_progress_id_progress_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.ticket_progress_id_progress_seq OWNED BY public.ticket_progress.id_progress;


--
-- TOC entry 235 (class 1259 OID 17643)
-- Name: tickets; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.tickets (
    id_ticket integer NOT NULL,
    id_user integer NOT NULL,
    id_kosan integer,
    subject character varying(150) NOT NULL,
    description text NOT NULL,
    ticket_proof_path text,
    status public.ticket_status_enum DEFAULT 'OPEN'::public.ticket_status_enum NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE public.tickets OWNER TO postgres;

--
-- TOC entry 234 (class 1259 OID 17642)
-- Name: tickets_id_ticket_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.tickets_id_ticket_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.tickets_id_ticket_seq OWNER TO postgres;

--
-- TOC entry 5216 (class 0 OID 0)
-- Dependencies: 234
-- Name: tickets_id_ticket_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.tickets_id_ticket_seq OWNED BY public.tickets.id_ticket;


--
-- TOC entry 231 (class 1259 OID 17594)
-- Name: user_documents; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.user_documents (
    id_document integer NOT NULL,
    id_user integer NOT NULL,
    document_type public.doc_type_enum NOT NULL,
    file_path character varying(255) NOT NULL,
    status public.doc_status_enum DEFAULT 'PENDING'::public.doc_status_enum NOT NULL,
    catatan text,
    uploaded_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE public.user_documents OWNER TO postgres;

--
-- TOC entry 230 (class 1259 OID 17593)
-- Name: user_documents_id_document_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.user_documents_id_document_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.user_documents_id_document_seq OWNER TO postgres;

--
-- TOC entry 5217 (class 0 OID 0)
-- Dependencies: 230
-- Name: user_documents_id_document_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.user_documents_id_document_seq OWNED BY public.user_documents.id_document;


--
-- TOC entry 225 (class 1259 OID 17525)
-- Name: users; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.users (
    id_user integer NOT NULL,
    id_room integer,
    nama_lengkap character varying(100) NOT NULL,
    email character varying(100) NOT NULL,
    password_hash character varying(255) NOT NULL,
    role public.role_enum DEFAULT 'USER'::public.role_enum NOT NULL,
    user_status public.user_status_enum DEFAULT 'GUEST'::public.user_status_enum NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE public.users OWNER TO postgres;

--
-- TOC entry 224 (class 1259 OID 17524)
-- Name: users_id_user_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.users_id_user_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.users_id_user_seq OWNER TO postgres;

--
-- TOC entry 5218 (class 0 OID 0)
-- Dependencies: 224
-- Name: users_id_user_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.users_id_user_seq OWNED BY public.users.id_user;


--
-- TOC entry 4994 (class 2604 OID 17672)
-- Name: email_outbox id_email; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.email_outbox ALTER COLUMN id_email SET DEFAULT nextval('public.email_outbox_id_email_seq'::regclass);


--
-- TOC entry 4999 (class 2604 OID 17731)
-- Name: email_reminders id_reminder; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.email_reminders ALTER COLUMN id_reminder SET DEFAULT nextval('public.email_reminders_id_reminder_seq'::regclass);


--
-- TOC entry 4984 (class 2604 OID 17569)
-- Name: facilities id_facility; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.facilities ALTER COLUMN id_facility SET DEFAULT nextval('public.facilities_id_facility_seq'::regclass);


--
-- TOC entry 4977 (class 2604 OID 17493)
-- Name: kosan id_kosan; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kosan ALTER COLUMN id_kosan SET DEFAULT nextval('public.kosan_id_kosan_seq'::regclass);


--
-- TOC entry 4988 (class 2604 OID 17618)
-- Name: payments id_payment; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.payments ALTER COLUMN id_payment SET DEFAULT nextval('public.payments_id_payment_seq'::regclass);


--
-- TOC entry 4978 (class 2604 OID 17506)
-- Name: rooms id_room; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.rooms ALTER COLUMN id_room SET DEFAULT nextval('public.rooms_id_room_seq'::regclass);


--
-- TOC entry 4997 (class 2604 OID 17696)
-- Name: ticket_progress id_progress; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.ticket_progress ALTER COLUMN id_progress SET DEFAULT nextval('public.ticket_progress_id_progress_seq'::regclass);


--
-- TOC entry 4991 (class 2604 OID 17646)
-- Name: tickets id_ticket; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.tickets ALTER COLUMN id_ticket SET DEFAULT nextval('public.tickets_id_ticket_seq'::regclass);


--
-- TOC entry 4985 (class 2604 OID 17597)
-- Name: user_documents id_document; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.user_documents ALTER COLUMN id_document SET DEFAULT nextval('public.user_documents_id_document_seq'::regclass);


--
-- TOC entry 4980 (class 2604 OID 17528)
-- Name: users id_user; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.users ALTER COLUMN id_user SET DEFAULT nextval('public.users_id_user_seq'::regclass);


--
-- TOC entry 5017 (class 2606 OID 17554)
-- Name: admin_kosan_access admin_kosan_access_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.admin_kosan_access
    ADD CONSTRAINT admin_kosan_access_pkey PRIMARY KEY (id_user, id_kosan);


--
-- TOC entry 5033 (class 2606 OID 17683)
-- Name: email_outbox email_outbox_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.email_outbox
    ADD CONSTRAINT email_outbox_pkey PRIMARY KEY (id_email);


--
-- TOC entry 5038 (class 2606 OID 17735)
-- Name: email_reminders email_reminders_id_user_due_date_reminder_type_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.email_reminders
    ADD CONSTRAINT email_reminders_id_user_due_date_reminder_type_key UNIQUE (id_user, due_date, reminder_type);


--
-- TOC entry 5040 (class 2606 OID 17733)
-- Name: email_reminders email_reminders_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.email_reminders
    ADD CONSTRAINT email_reminders_pkey PRIMARY KEY (id_reminder);


--
-- TOC entry 5019 (class 2606 OID 17575)
-- Name: facilities facilities_nama_fasilitas_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.facilities
    ADD CONSTRAINT facilities_nama_fasilitas_key UNIQUE (nama_fasilitas);


--
-- TOC entry 5021 (class 2606 OID 17573)
-- Name: facilities facilities_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.facilities
    ADD CONSTRAINT facilities_pkey PRIMARY KEY (id_facility);


--
-- TOC entry 5004 (class 2606 OID 17501)
-- Name: kosan kosan_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kosan
    ADD CONSTRAINT kosan_pkey PRIMARY KEY (id_kosan);


--
-- TOC entry 5028 (class 2606 OID 17631)
-- Name: payments payments_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.payments
    ADD CONSTRAINT payments_pkey PRIMARY KEY (id_payment);


--
-- TOC entry 5023 (class 2606 OID 17582)
-- Name: room_facilities room_facilities_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.room_facilities
    ADD CONSTRAINT room_facilities_pkey PRIMARY KEY (id_room, id_facility);


--
-- TOC entry 5008 (class 2606 OID 17518)
-- Name: rooms rooms_id_kosan_nomor_kamar_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.rooms
    ADD CONSTRAINT rooms_id_kosan_nomor_kamar_key UNIQUE (id_kosan, nomor_kamar);


--
-- TOC entry 5010 (class 2606 OID 17516)
-- Name: rooms rooms_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.rooms
    ADD CONSTRAINT rooms_pkey PRIMARY KEY (id_room);


--
-- TOC entry 5036 (class 2606 OID 17704)
-- Name: ticket_progress ticket_progress_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.ticket_progress
    ADD CONSTRAINT ticket_progress_pkey PRIMARY KEY (id_progress);


--
-- TOC entry 5031 (class 2606 OID 17657)
-- Name: tickets tickets_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.tickets
    ADD CONSTRAINT tickets_pkey PRIMARY KEY (id_ticket);


--
-- TOC entry 5025 (class 2606 OID 17608)
-- Name: user_documents user_documents_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.user_documents
    ADD CONSTRAINT user_documents_pkey PRIMARY KEY (id_document);


--
-- TOC entry 5013 (class 2606 OID 17541)
-- Name: users users_email_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_email_key UNIQUE (email);


--
-- TOC entry 5015 (class 2606 OID 17539)
-- Name: users users_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id_user);


--
-- TOC entry 5026 (class 1259 OID 17690)
-- Name: idx_payments_kosan; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_payments_kosan ON public.payments USING btree (id_kosan, payment_status);


--
-- TOC entry 5005 (class 1259 OID 17741)
-- Name: idx_rooms_hold_expires; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_rooms_hold_expires ON public.rooms USING btree (hold_expires_at) WHERE (status_kamar = 'ON_HOLD'::public.room_status_enum);


--
-- TOC entry 5006 (class 1259 OID 17689)
-- Name: idx_rooms_kosan; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_rooms_kosan ON public.rooms USING btree (id_kosan);


--
-- TOC entry 5034 (class 1259 OID 17715)
-- Name: idx_ticket_progress_ticket; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_ticket_progress_ticket ON public.ticket_progress USING btree (id_ticket);


--
-- TOC entry 5029 (class 1259 OID 17691)
-- Name: idx_tickets_kosan; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_tickets_kosan ON public.tickets USING btree (id_kosan, status);


--
-- TOC entry 5011 (class 1259 OID 17547)
-- Name: uq_users_room; Type: INDEX; Schema: public; Owner: postgres
--

CREATE UNIQUE INDEX uq_users_room ON public.users USING btree (id_room) WHERE (id_room IS NOT NULL);


--
-- TOC entry 5043 (class 2606 OID 17560)
-- Name: admin_kosan_access admin_kosan_access_id_kosan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.admin_kosan_access
    ADD CONSTRAINT admin_kosan_access_id_kosan_fkey FOREIGN KEY (id_kosan) REFERENCES public.kosan(id_kosan) ON DELETE CASCADE;


--
-- TOC entry 5044 (class 2606 OID 17555)
-- Name: admin_kosan_access admin_kosan_access_id_user_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.admin_kosan_access
    ADD CONSTRAINT admin_kosan_access_id_user_fkey FOREIGN KEY (id_user) REFERENCES public.users(id_user) ON DELETE CASCADE;


--
-- TOC entry 5052 (class 2606 OID 17684)
-- Name: email_outbox email_outbox_id_user_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.email_outbox
    ADD CONSTRAINT email_outbox_id_user_fkey FOREIGN KEY (id_user) REFERENCES public.users(id_user) ON DELETE CASCADE;


--
-- TOC entry 5055 (class 2606 OID 17736)
-- Name: email_reminders email_reminders_id_user_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.email_reminders
    ADD CONSTRAINT email_reminders_id_user_fkey FOREIGN KEY (id_user) REFERENCES public.users(id_user) ON DELETE CASCADE;


--
-- TOC entry 5048 (class 2606 OID 17637)
-- Name: payments payments_id_kosan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.payments
    ADD CONSTRAINT payments_id_kosan_fkey FOREIGN KEY (id_kosan) REFERENCES public.kosan(id_kosan) ON DELETE SET NULL;


--
-- TOC entry 5049 (class 2606 OID 17632)
-- Name: payments payments_id_user_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.payments
    ADD CONSTRAINT payments_id_user_fkey FOREIGN KEY (id_user) REFERENCES public.users(id_user) ON DELETE CASCADE;


--
-- TOC entry 5045 (class 2606 OID 17588)
-- Name: room_facilities room_facilities_id_facility_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.room_facilities
    ADD CONSTRAINT room_facilities_id_facility_fkey FOREIGN KEY (id_facility) REFERENCES public.facilities(id_facility) ON DELETE CASCADE;


--
-- TOC entry 5046 (class 2606 OID 17583)
-- Name: room_facilities room_facilities_id_room_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.room_facilities
    ADD CONSTRAINT room_facilities_id_room_fkey FOREIGN KEY (id_room) REFERENCES public.rooms(id_room) ON DELETE CASCADE;


--
-- TOC entry 5041 (class 2606 OID 17519)
-- Name: rooms rooms_id_kosan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.rooms
    ADD CONSTRAINT rooms_id_kosan_fkey FOREIGN KEY (id_kosan) REFERENCES public.kosan(id_kosan) ON DELETE CASCADE;


--
-- TOC entry 5053 (class 2606 OID 17705)
-- Name: ticket_progress ticket_progress_id_ticket_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.ticket_progress
    ADD CONSTRAINT ticket_progress_id_ticket_fkey FOREIGN KEY (id_ticket) REFERENCES public.tickets(id_ticket) ON DELETE CASCADE;


--
-- TOC entry 5054 (class 2606 OID 17710)
-- Name: ticket_progress ticket_progress_id_user_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.ticket_progress
    ADD CONSTRAINT ticket_progress_id_user_fkey FOREIGN KEY (id_user) REFERENCES public.users(id_user);


--
-- TOC entry 5050 (class 2606 OID 17663)
-- Name: tickets tickets_id_kosan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.tickets
    ADD CONSTRAINT tickets_id_kosan_fkey FOREIGN KEY (id_kosan) REFERENCES public.kosan(id_kosan) ON DELETE SET NULL;


--
-- TOC entry 5051 (class 2606 OID 17658)
-- Name: tickets tickets_id_user_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.tickets
    ADD CONSTRAINT tickets_id_user_fkey FOREIGN KEY (id_user) REFERENCES public.users(id_user) ON DELETE CASCADE;


--
-- TOC entry 5047 (class 2606 OID 17609)
-- Name: user_documents user_documents_id_user_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.user_documents
    ADD CONSTRAINT user_documents_id_user_fkey FOREIGN KEY (id_user) REFERENCES public.users(id_user) ON DELETE CASCADE;


--
-- TOC entry 5042 (class 2606 OID 17542)
-- Name: users users_id_room_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_id_room_fkey FOREIGN KEY (id_room) REFERENCES public.rooms(id_room) ON DELETE SET NULL;


-- Completed on 2026-12-03 11:27:06

--
-- PostgreSQL database dump complete
--

\unrestrict WRdqAQprhoQdpNx7581JJXResQWL8M2FLGdzIDDffBk0GO6c3MUTlXHCctGgOSU

