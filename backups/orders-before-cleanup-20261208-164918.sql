--
-- PostgreSQL database dump
--

-- Dumped from database version 16.4 (Debian 16.4-1.pgdg110+2)
-- Dumped by pg_dump version 16.4 (Debian 16.4-1.pgdg110+2)

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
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
-- Name: sek_broadcast_job; Type: TABLE; Schema: public; Owner: cmsuser_sekitarin
--

CREATE TABLE public.sek_broadcast_job (
    job_id bigint NOT NULL,
    kind character varying(16) DEFAULT 'ride'::character varying NOT NULL,
    order_id bigint,
    requester_user_id bigint NOT NULL,
    requester_account_id bigint,
    pickup_label character varying(255),
    pickup_lat double precision NOT NULL,
    pickup_lng double precision NOT NULL,
    drop_label character varying(255),
    drop_lat double precision NOT NULL,
    drop_lng double precision NOT NULL,
    distance_m integer DEFAULT 0 NOT NULL,
    duration_s integer DEFAULT 0 NOT NULL,
    price numeric(14,2),
    currency_code character(3) DEFAULT 'IDR'::bpchar NOT NULL,
    status character varying(16) DEFAULT 'mencari'::character varying NOT NULL,
    held_by_user_id bigint,
    held_by_account_id bigint,
    hold_expires_at timestamp(0) without time zone,
    driver_user_id bigint,
    driver_account_id bigint,
    broadcast_round smallint DEFAULT 1 NOT NULL,
    expires_at timestamp(0) without time zone NOT NULL,
    picked_at timestamp(0) without time zone,
    completed_at timestamp(0) without time zone,
    cancel_code character varying(32),
    created_at timestamp(0) without time zone NOT NULL,
    updated_at timestamp(0) without time zone NOT NULL,
    vehicle character varying(16) DEFAULT 'motor'::character varying NOT NULL,
    rating smallint,
    rating_body character varying(500),
    rated_at timestamp(0) without time zone,
    payment_method character varying(16) DEFAULT 'cash'::character varying NOT NULL,
    payment_status character varying(16) DEFAULT 'unpaid'::character varying NOT NULL,
    paid_at timestamp(0) without time zone
);


ALTER TABLE public.sek_broadcast_job OWNER TO cmsuser_sekitarin;

--
-- Name: sek_broadcast_job_job_id_seq; Type: SEQUENCE; Schema: public; Owner: cmsuser_sekitarin
--

CREATE SEQUENCE public.sek_broadcast_job_job_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.sek_broadcast_job_job_id_seq OWNER TO cmsuser_sekitarin;

--
-- Name: sek_broadcast_job_job_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: cmsuser_sekitarin
--

ALTER SEQUENCE public.sek_broadcast_job_job_id_seq OWNED BY public.sek_broadcast_job.job_id;


--
-- Name: sek_chat_order; Type: TABLE; Schema: public; Owner: cmsuser_sekitarin
--

CREATE TABLE public.sek_chat_order (
    order_id bigint NOT NULL,
    conversation_id bigint NOT NULL,
    requester_user_id bigint NOT NULL,
    requester_account_id bigint NOT NULL,
    driver_account_id bigint NOT NULL,
    start_label character varying(255),
    start_lat numeric(10,7) NOT NULL,
    start_lng numeric(10,7) NOT NULL,
    start_mode character varying(7) DEFAULT 'picked'::character varying NOT NULL,
    end_label character varying(255),
    end_lat numeric(10,7) NOT NULL,
    end_lng numeric(10,7) NOT NULL,
    distance_m integer DEFAULT 0 NOT NULL,
    duration_s integer DEFAULT 0 NOT NULL,
    currency_code character(3) DEFAULT 'IDR'::bpchar NOT NULL,
    expires_at timestamp(0) without time zone,
    requester_price bigint,
    driver_price bigint,
    price_locked smallint DEFAULT 0 NOT NULL,
    last_offer_by character varying(9),
    status character varying(13) DEFAULT 'mengirim'::character varying NOT NULL,
    trip_phase character varying(10),
    cancel_reason character varying(255),
    cancelled_by character varying(9),
    created_at timestamp(0) without time zone NOT NULL,
    updated_at timestamp(0) without time zone NOT NULL,
    accepted_at timestamp(0) without time zone,
    finished_at timestamp(0) without time zone,
    rating smallint,
    rating_body character varying(500),
    rated_at timestamp(0) without time zone,
    client_distance_m integer,
    route_mismatch smallint DEFAULT 0 NOT NULL,
    destination_reported smallint DEFAULT 0 NOT NULL,
    payment_status character varying(16) DEFAULT 'unpaid'::character varying NOT NULL,
    paid_at timestamp(0) without time zone,
    platform_fee bigint DEFAULT 0 NOT NULL,
    payout_status character varying(16) DEFAULT 'pending'::character varying NOT NULL,
    settled_at timestamp(0) without time zone,
    CONSTRAINT sek_chat_order_cancelled_by_check CHECK (((cancelled_by)::text = ANY ((ARRAY['driver'::character varying, 'requester'::character varying, 'system'::character varying])::text[]))),
    CONSTRAINT sek_chat_order_last_offer_by_check CHECK (((last_offer_by)::text = ANY ((ARRAY['requester'::character varying, 'driver'::character varying])::text[]))),
    CONSTRAINT sek_chat_order_start_mode_check CHECK (((start_mode)::text = ANY ((ARRAY['current'::character varying, 'picked'::character varying])::text[]))),
    CONSTRAINT sek_chat_order_status_check CHECK (((status)::text = ANY ((ARRAY['mengirim'::character varying, 'terkirim'::character varying, 'ditawar'::character varying, 'disetujui'::character varying, 'batal_diminta'::character varying, 'dibatalkan'::character varying, 'selesai'::character varying])::text[]))),
    CONSTRAINT sek_chat_order_trip_phase_check CHECK (((trip_phase)::text = ANY ((ARRAY['pickup'::character varying, 'delivering'::character varying])::text[])))
);


ALTER TABLE public.sek_chat_order OWNER TO cmsuser_sekitarin;

--
-- Name: sek_chat_order_order_id_seq; Type: SEQUENCE; Schema: public; Owner: cmsuser_sekitarin
--

ALTER TABLE public.sek_chat_order ALTER COLUMN order_id ADD GENERATED BY DEFAULT AS IDENTITY (
    SEQUENCE NAME public.sek_chat_order_order_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: sek_order; Type: TABLE; Schema: public; Owner: cmsuser_sekitarin
--

CREATE TABLE public.sek_order (
    order_id bigint NOT NULL,
    code character varying(24) NOT NULL,
    type character varying(7) NOT NULL,
    customer_user_id bigint NOT NULL,
    customer_account_id bigint,
    provider_account_id bigint NOT NULL,
    status character varying(11) DEFAULT 'pending'::character varying NOT NULL,
    subtotal numeric(14,2) DEFAULT 0.00 NOT NULL,
    total numeric(14,2) DEFAULT 0.00 NOT NULL,
    currency character(3) DEFAULT 'IDR'::bpchar NOT NULL,
    payment_method character varying(8) DEFAULT 'cash'::character varying NOT NULL,
    payment_status character varying(8) DEFAULT 'unpaid'::character varying NOT NULL,
    notes character varying(500),
    delivery_address character varying(255),
    delivery_lat numeric(10,7),
    delivery_lng numeric(10,7),
    pickup_address character varying(255),
    pickup_lat numeric(10,7),
    pickup_lng numeric(10,7),
    dropoff_address character varying(255),
    dropoff_lat numeric(10,7),
    dropoff_lng numeric(10,7),
    scheduled_at timestamp(0) without time zone,
    cancel_reason character varying(255),
    created_at timestamp(0) without time zone NOT NULL,
    updated_at timestamp(0) without time zone NOT NULL,
    accepted_at timestamp(0) without time zone,
    started_at timestamp(0) without time zone,
    completed_at timestamp(0) without time zone,
    cancelled_at timestamp(0) without time zone,
    delivery_fee numeric(14,2) DEFAULT 0 NOT NULL,
    cancel_code character varying(32),
    CONSTRAINT sek_order_payment_method_check CHECK (((payment_method)::text = ANY ((ARRAY['cash'::character varying, 'transfer'::character varying])::text[]))),
    CONSTRAINT sek_order_payment_status_check CHECK (((payment_status)::text = ANY ((ARRAY['unpaid'::character varying, 'paid'::character varying, 'refunded'::character varying])::text[]))),
    CONSTRAINT sek_order_status_check CHECK (((status)::text = ANY ((ARRAY['pending'::character varying, 'accepted'::character varying, 'in_progress'::character varying, 'delivering'::character varying, 'completed'::character varying, 'cancelled'::character varying])::text[]))),
    CONSTRAINT sek_order_type_check CHECK (((type)::text = ANY ((ARRAY['food'::character varying, 'service'::character varying, 'ride'::character varying])::text[])))
);


ALTER TABLE public.sek_order OWNER TO cmsuser_sekitarin;

--
-- Name: sek_order_event; Type: TABLE; Schema: public; Owner: cmsuser_sekitarin
--

CREATE TABLE public.sek_order_event (
    event_id bigint NOT NULL,
    order_id bigint NOT NULL,
    status character varying(20) NOT NULL,
    actor_user_id bigint,
    note character varying(255),
    created_at timestamp(0) without time zone NOT NULL
);


ALTER TABLE public.sek_order_event OWNER TO cmsuser_sekitarin;

--
-- Name: sek_order_event_event_id_seq; Type: SEQUENCE; Schema: public; Owner: cmsuser_sekitarin
--

ALTER TABLE public.sek_order_event ALTER COLUMN event_id ADD GENERATED BY DEFAULT AS IDENTITY (
    SEQUENCE NAME public.sek_order_event_event_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: sek_order_item; Type: TABLE; Schema: public; Owner: cmsuser_sekitarin
--

CREATE TABLE public.sek_order_item (
    item_id bigint NOT NULL,
    order_id bigint NOT NULL,
    service_id bigint,
    name character varying(120) NOT NULL,
    price numeric(14,2) NOT NULL,
    quantity smallint DEFAULT 1 NOT NULL,
    subtotal numeric(14,2) NOT NULL
);


ALTER TABLE public.sek_order_item OWNER TO cmsuser_sekitarin;

--
-- Name: sek_order_item_item_id_seq; Type: SEQUENCE; Schema: public; Owner: cmsuser_sekitarin
--

ALTER TABLE public.sek_order_item ALTER COLUMN item_id ADD GENERATED BY DEFAULT AS IDENTITY (
    SEQUENCE NAME public.sek_order_item_item_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: sek_order_order_id_seq; Type: SEQUENCE; Schema: public; Owner: cmsuser_sekitarin
--

ALTER TABLE public.sek_order ALTER COLUMN order_id ADD GENERATED BY DEFAULT AS IDENTITY (
    SEQUENCE NAME public.sek_order_order_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: sek_payment; Type: TABLE; Schema: public; Owner: cmsuser_sekitarin
--

CREATE TABLE public.sek_payment (
    payment_id bigint NOT NULL,
    order_id bigint,
    provider character varying(16) DEFAULT 'duitku'::character varying NOT NULL,
    merchant_order_id character varying(50) NOT NULL,
    channel character varying(8),
    amount bigint DEFAULT 0 NOT NULL,
    fee bigint DEFAULT 0 NOT NULL,
    status character varying(16) DEFAULT 'pending'::character varying NOT NULL,
    provider_reference character varying(64),
    payment_url character varying(255),
    va_number character varying(64),
    qr_string text,
    expires_at timestamp(0) without time zone,
    paid_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone NOT NULL,
    updated_at timestamp(0) without time zone NOT NULL
);


ALTER TABLE public.sek_payment OWNER TO cmsuser_sekitarin;

--
-- Name: sek_payment_payment_id_seq; Type: SEQUENCE; Schema: public; Owner: cmsuser_sekitarin
--

ALTER TABLE public.sek_payment ALTER COLUMN payment_id ADD GENERATED BY DEFAULT AS IDENTITY (
    SEQUENCE NAME public.sek_payment_payment_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: sek_broadcast_job job_id; Type: DEFAULT; Schema: public; Owner: cmsuser_sekitarin
--

ALTER TABLE ONLY public.sek_broadcast_job ALTER COLUMN job_id SET DEFAULT nextval('public.sek_broadcast_job_job_id_seq'::regclass);


--
-- Data for Name: sek_broadcast_job; Type: TABLE DATA; Schema: public; Owner: cmsuser_sekitarin
--

COPY public.sek_broadcast_job (job_id, kind, order_id, requester_user_id, requester_account_id, pickup_label, pickup_lat, pickup_lng, drop_label, drop_lat, drop_lng, distance_m, duration_s, price, currency_code, status, held_by_user_id, held_by_account_id, hold_expires_at, driver_user_id, driver_account_id, broadcast_round, expires_at, picked_at, completed_at, cancel_code, created_at, updated_at, vehicle, rating, rating_body, rated_at, payment_method, payment_status, paid_at) FROM stdin;
2	ride	\N	110	136	Jalan Bintang Agung V	-6.9494964	107.8125216	Rancanilem	-6.9707888	107.7649001	9610	794	24000.00	IDR	kedaluwarsa	\N	\N	\N	\N	\N	1	2026-12-08 14:20:11	\N	\N	\N	2026-12-08 14:10:11	2026-12-08 14:36:52	motor	\N	\N	\N	cash	unpaid	\N
4	ride	\N	110	136	Jalan Bintang Agung V	-6.9494947	107.8125201	Rancanilem	-6.9707888	107.7649001	9610	794	24000.00	IDR	batal	\N	\N	\N	27	39	1	2026-12-08 15:05:59	\N	\N	requester_cancelled	2026-12-08 14:49:12	2026-12-08 15:08:49	motor	\N	\N	\N	cash	unpaid	\N
3	ride	\N	110	136	Jalan Bintang Agung V	-6.9494896	107.8125114	Rancanilem	-6.9707888	107.7649001	9611	794	24000.00	IDR	selesai	\N	\N	\N	27	39	1	2026-12-08 14:53:27	2026-12-08 14:45:11	2026-12-08 14:45:17	\N	2026-12-08 14:42:05	2026-12-08 16:19:49	motor	\N	\N	\N	cash	paid	2026-12-08 16:19:49
5	ride	\N	110	136	Jalan Bintang Agung V	-6.9494956	107.8125221	Rancanilem	-6.9707888	107.7649001	9610	794	24000.00	IDR	menuju_pickup	\N	\N	\N	27	39	1	2026-12-08 15:19:50	\N	\N	\N	2026-12-08 15:09:50	2026-12-08 16:41:27	motor	\N	\N	\N	cash	paid	2026-12-08 16:41:27
\.


--
-- Data for Name: sek_chat_order; Type: TABLE DATA; Schema: public; Owner: cmsuser_sekitarin
--

COPY public.sek_chat_order (order_id, conversation_id, requester_user_id, requester_account_id, driver_account_id, start_label, start_lat, start_lng, start_mode, end_label, end_lat, end_lng, distance_m, duration_s, currency_code, expires_at, requester_price, driver_price, price_locked, last_offer_by, status, trip_phase, cancel_reason, cancelled_by, created_at, updated_at, accepted_at, finished_at, rating, rating_body, rated_at, client_distance_m, route_mismatch, destination_reported, payment_status, paid_at, platform_fee, payout_status, settled_at) FROM stdin;
4	44	110	141	39	\N	-6.9491037	107.8119791	picked	\N	-6.9553087	107.8129318	1090	179	IDR	2026-12-02 13:08:03	\N	10000	0	driver	selesai	\N	\N	\N	2026-12-02 13:03:03	2026-12-02 17:37:56	2026-12-02 13:05:24	2026-12-02 13:06:11	5	\N	2026-12-02 17:37:56	\N	0	0	unpaid	\N	0	pending	\N
5	44	110	141	39	\N	-6.9495038	107.8125177	picked	\N	-6.9542081	107.8113553	673	111	IDR	2026-12-02 13:19:16	\N	5000	1	driver	dibatalkan	\N	\N	\N	2026-12-02 13:14:16	2026-12-02 13:15:42	2026-12-02 13:14:46	\N	\N	\N	\N	\N	0	0	unpaid	\N	0	pending	\N
8	42	110	141	39	\N	-6.9494832	107.8124919	picked	\N	-6.9557956	107.8168155	1452	230	IDR	2026-12-02 13:30:21	10000	\N	0	requester	dibatalkan	\N	\N	\N	2026-12-02 13:25:21	2026-12-02 13:28:15	\N	\N	\N	\N	\N	\N	0	0	unpaid	\N	0	pending	\N
9	42	110	141	39	\N	-6.9495023	107.8125160	picked	\N	-6.9593099	107.8129930	1544	245	IDR	2026-12-02 13:34:51	20000	\N	0	requester	selesai	\N	\N	\N	2026-12-02 13:29:51	2026-12-02 17:37:52	2026-12-02 13:30:48	2026-12-02 13:32:26	5	\N	2026-12-02 17:37:52	\N	0	0	unpaid	\N	0	pending	\N
10	42	110	141	39	\N	-6.9494933	107.8125008	picked	\N	-6.9649577	107.8018913	3552	423	IDR	2026-12-02 13:38:47	\N	15000	1	driver	dibatalkan	\N	\N	\N	2026-12-02 13:33:47	2026-12-02 13:34:45	\N	\N	\N	\N	\N	\N	0	0	unpaid	\N	0	pending	\N
11	42	110	141	39	\N	-6.9494997	107.8125050	picked	\N	-6.9564982	107.8131267	1233	200	IDR	2026-12-02 13:42:08	10000	\N	0	requester	dibatalkan	\N	\N	\N	2026-12-02 13:37:08	2026-12-02 13:41:24	\N	\N	\N	\N	\N	\N	0	0	unpaid	\N	0	pending	\N
12	42	110	141	39	\N	-6.9494818	107.8124887	picked	\N	-6.9547788	107.8159207	1307	209	IDR	2026-12-02 13:51:20	\N	10000	1	driver	selesai	\N	\N	\N	2026-12-02 13:46:20	2026-12-02 13:51:19	2026-12-02 13:51:06	2026-12-02 13:51:14	5	\N	2026-12-02 13:51:19	\N	0	0	unpaid	\N	0	pending	\N
13	42	110	141	39	\N	-6.9495017	107.8125146	picked	\N	-6.9653955	107.8071409	4038	450	IDR	2026-12-02 14:09:35	10000	15000	1	driver	selesai	\N	\N	\N	2026-12-02 14:04:35	2026-12-02 17:37:48	2026-12-02 14:05:21	2026-12-02 14:11:56	5	\N	2026-12-02 17:37:48	\N	0	0	unpaid	\N	0	pending	\N
15	42	110	136	39	\N	-6.9494947	107.8125050	picked	\N	-6.9536792	107.8113255	695	121	IDR	2026-12-02 14:22:54	5000	\N	0	requester	selesai	\N	\N	\N	2026-12-02 14:17:54	2026-12-02 15:04:46	2026-12-02 14:24:13	2026-12-02 14:24:21	5	bagus	2026-12-02 15:04:46	\N	0	0	unpaid	\N	0	pending	\N
16	42	110	136	39	\N	-6.9494916	107.8125032	picked	\N	-6.9545926	107.8108933	740	121	IDR	2026-12-02 14:42:05	5000	\N	0	requester	selesai	\N	\N	\N	2026-12-02 14:37:05	2026-12-02 15:05:32	2026-12-02 14:38:18	2026-12-02 14:39:26	5	\N	2026-12-02 15:05:32	\N	0	0	unpaid	\N	0	pending	\N
17	42	110	136	39	\N	-6.9495039	107.8125184	picked	\N	-6.9536422	107.8100305	782	125	IDR	2026-12-02 17:10:35	16000	13000	0	requester	selesai	pickup	\N	\N	2026-12-02 17:05:35	2026-12-03 14:56:04	2026-12-02 19:21:36	2026-12-02 20:39:48	5	\N	2026-12-03 14:56:04	\N	0	0	unpaid	\N	0	pending	\N
18	42	110	136	39	Jalan Bintang Agung V	-6.9512037	107.8093505	picked	Gunung Kareumbi	-6.9320087	107.8691633	7818	1411	IDR	2026-12-02 21:35:41	150000	150000	1	driver	selesai	pickup	\N	\N	2026-12-02 21:30:41	2026-12-03 14:56:03	2026-12-02 21:44:17	2026-12-02 21:45:04	5	\N	2026-12-03 14:56:03	\N	0	0	unpaid	\N	0	pending	\N
19	42	110	136	39	Jalan Bintang Agung V	-6.9495021	107.8125173	picked	Jalan Garut	-6.9168917	107.6326018	26920	1503	IDR	2026-12-02 21:54:43	100000	110000	0	driver	selesai	delivering	\N	\N	2026-12-02 21:49:43	2026-12-03 14:56:01	2026-12-02 21:50:19	2026-12-02 21:51:25	5	\N	2026-12-03 14:56:01	\N	0	0	unpaid	\N	0	pending	\N
20	42	110	136	39	Jalan Bintang Agung V	-6.9495021	107.8125160	picked	Jalan Bintang Agung V	-6.9542222	107.8151191	1193	195	IDR	2026-12-03 13:08:25	\N	\N	0	\N	dibatalkan	\N	\N	\N	2026-12-03 13:03:25	2026-12-03 13:04:42	\N	\N	\N	\N	\N	\N	0	0	unpaid	\N	0	pending	\N
21	42	110	136	39	Tes awal	-6.9495000	107.8125000	picked	Tes tujuan	-6.9536000	107.8100000	800	120	IDR	2026-12-03 13:10:40	15000	\N	0	requester	dibatalkan	\N	\N	\N	2026-12-03 13:05:40	2026-12-03 13:06:36	\N	\N	\N	\N	\N	\N	0	0	unpaid	\N	0	pending	\N
22	42	110	136	39	Tes awal	-6.9495000	107.8125000	picked	Tes tujuan	-6.9536000	107.8100000	800	120	IDR	2026-12-03 13:11:38	16000	\N	0	requester	dibatalkan	\N	\N	\N	2026-12-03 13:06:38	2026-12-03 13:08:51	\N	\N	\N	\N	\N	\N	0	0	unpaid	\N	0	pending	\N
23	42	110	136	39	Tes awal	-6.9495000	107.8125000	picked	Tes tujuan	-6.9536000	107.8100000	800	120	IDR	2026-12-03 13:13:54	17000	\N	0	requester	dibatalkan	\N	\N	\N	2026-12-03 13:08:54	2026-12-03 13:09:47	\N	\N	\N	\N	\N	\N	0	0	unpaid	\N	0	pending	\N
24	42	110	136	39	\N	-6.9495000	107.8125000	picked	\N	-6.9536000	107.8100000	800	120	IDR	2026-12-03 13:14:49	18000	\N	0	requester	dibatalkan	\N	\N	\N	2026-12-03 13:09:49	2026-12-03 13:10:23	\N	\N	\N	\N	\N	\N	0	0	unpaid	\N	0	pending	\N
25	42	110	136	39	\N	-6.9495000	107.8125000	picked	\N	-6.9536000	107.8100000	800	120	IDR	2026-12-03 13:15:25	19000	\N	0	requester	dibatalkan	\N	\N	\N	2026-12-03 13:10:25	2026-12-03 13:11:39	\N	\N	\N	\N	\N	\N	0	0	unpaid	\N	0	pending	\N
26	42	110	136	39	\N	-6.9495000	107.8125000	picked	\N	-6.9536000	107.8100000	800	120	IDR	2026-12-03 13:16:41	20000	\N	0	requester	dibatalkan	\N	\N	\N	2026-12-03 13:11:41	2026-12-03 13:13:12	\N	\N	\N	\N	\N	\N	0	0	unpaid	\N	0	pending	\N
27	42	110	136	39	\N	-6.9495000	107.8125000	picked	\N	-6.9536000	107.8100000	800	120	IDR	2026-12-03 13:18:14	21000	\N	0	requester	dibatalkan	\N	Tidak menjawab	system	2026-12-03 13:13:14	2026-12-03 13:26:00	\N	\N	\N	\N	\N	\N	0	0	unpaid	\N	0	pending	\N
28	42	110	136	39	\N	-6.9495000	107.8125000	picked	\N	-6.9536000	107.8100000	800	120	IDR	2026-12-03 13:30:55	22000	\N	0	requester	dibatalkan	\N	Tidak menjawab	system	2026-12-03 13:29:24	2026-12-03 13:32:00	\N	\N	\N	\N	\N	\N	0	0	unpaid	\N	0	pending	\N
29	42	110	136	39	Jalan Bintang Agung V	-6.9495008	107.8125152	picked	Jalan Bintang Agung II	-6.9539580	107.8188642	3288	502	IDR	2026-12-03 13:44:37	\N	\N	0	\N	dibatalkan	\N	\N	\N	2026-12-03 13:39:37	2026-12-03 13:41:30	\N	\N	\N	\N	\N	\N	0	0	unpaid	\N	0	pending	\N
30	42	110	136	39	\N	-6.9495000	107.8125000	picked	\N	-6.9536000	107.8100000	800	120	IDR	2026-12-03 13:55:19	23000	\N	0	requester	dibatalkan	\N	\N	\N	2026-12-03 13:50:19	2026-12-03 13:54:24	\N	\N	\N	\N	\N	\N	0	0	unpaid	\N	0	pending	\N
31	42	110	136	39	\N	-6.9495000	107.8125000	picked	\N	-6.9536000	107.8100000	800	120	IDR	2026-12-03 13:59:34	24000	\N	0	requester	dibatalkan	\N	Tidak menjawab	system	2026-12-03 13:54:34	2026-12-03 13:59:35	\N	\N	\N	\N	\N	\N	0	0	unpaid	\N	0	pending	\N
32	42	110	136	39	Jalan Bintang Agung V	-6.9494999	107.8125140	picked	Paramount	-6.9560091	107.8243881	2576	389	IDR	2026-12-03 14:06:02	\N	\N	0	\N	dibatalkan	\N	Tidak menjawab	system	2026-12-03 14:01:02	2026-12-03 14:06:03	\N	\N	\N	\N	\N	\N	0	0	unpaid	\N	0	pending	\N
33	42	110	136	39	\N	-6.9495000	107.8125000	picked	\N	-6.9536000	107.8100000	800	120	IDR	2026-12-03 14:19:59	25000	\N	0	requester	dibatalkan	\N	Terlalu jauh	driver	2026-12-03 14:14:59	2026-12-03 14:14:59	\N	\N	\N	\N	\N	\N	0	0	unpaid	\N	0	pending	\N
34	42	110	136	39	\N	-6.9495000	107.8125000	picked	\N	-6.9536000	107.8100000	800	120	IDR	2026-12-03 14:14:20	26000	\N	0	requester	dibatalkan	\N	Tidak dijawab dalam 5 menit	system	2026-12-03 14:15:20	2026-12-03 14:15:20	\N	\N	\N	\N	\N	\N	0	0	unpaid	\N	0	pending	\N
35	42	110	136	39	Jalan Bintang Agung V	-6.9495007	107.8125140	picked	Paramount	-6.9534722	107.8240337	2728	401	IDR	2026-12-03 14:28:11	\N	\N	0	\N	dibatalkan	\N	Harga tidak cocok	driver	2026-12-03 14:23:11	2026-12-03 14:24:14	\N	\N	\N	\N	\N	\N	0	0	unpaid	\N	0	pending	\N
36	42	110	136	39	Jalan Bintang Agung V	-6.9495025	107.8125163	picked	Paramount	-6.9514828	107.8244529	2951	415	IDR	2026-12-03 14:29:32	\N	\N	0	\N	dibatalkan	\N	Tidak dijawab dalam 5 menit	system	2026-12-03 14:24:32	2026-12-03 14:29:33	\N	\N	\N	\N	\N	\N	0	0	unpaid	\N	0	pending	\N
37	42	110	136	39	Jalan Bintang Agung V	-6.9495007	107.8125133	picked	Paramount	-6.9510063	107.8245272	3005	419	IDR	2026-12-03 15:01:38	\N	\N	0	\N	dibatalkan	\N	Terlalu jauh	driver	2026-12-03 14:56:38	2026-12-03 14:56:54	\N	\N	\N	\N	\N	\N	0	0	unpaid	\N	0	pending	\N
38	42	110	136	39	Jalan Bintang Agung V	-6.9495049	107.8125168	picked	Paramount	-6.9525709	107.8241665	2828	407	IDR	2026-12-03 15:02:21	\N	10000	0	driver	dibatalkan	\N	Tidak dijawab dalam 5 menit	system	2026-12-03 14:57:21	2026-12-03 15:02:22	\N	\N	\N	\N	\N	\N	0	0	unpaid	\N	0	pending	\N
39	42	110	136	39	\N	-6.9495000	107.8125000	picked	\N	-6.9536000	107.8100000	800	120	IDR	2026-12-03 15:22:31	27000	\N	0	requester	dibatalkan	\N	Tidak dijawab dalam 5 menit	system	2026-12-03 15:17:31	2026-12-03 15:22:32	\N	\N	\N	\N	\N	\N	0	0	unpaid	\N	0	pending	\N
40	42	110	136	39	Jalan Bintang Agung V	-6.9495018	107.8125162	picked	Ci Mande	-6.9479159	107.8256103	3379	443	IDR	2026-12-03 15:29:35	\N	10000	0	driver	dibatalkan	\N	Terlalu jauh	driver	2026-12-03 15:24:35	2026-12-03 15:27:48	\N	\N	\N	\N	\N	\N	0	0	unpaid	\N	0	pending	\N
41	42	110	136	39	Jalan Bintang Agung V	-6.9495007	107.8125140	picked	Ci Mande	-6.9484138	107.8252157	3327	447	IDR	2026-12-03 15:45:56	11000	10000	0	requester	selesai	delivering	\N	\N	2026-12-03 15:40:56	2026-12-03 15:42:26	2026-12-03 15:41:40	2026-12-03 15:42:23	5	\N	2026-12-03 15:42:26	\N	0	0	unpaid	\N	0	pending	\N
42	10	27	38	39	\N	-6.9496000	107.8126000	picked	\N	-6.9500000	107.8130000	0	0	IDR	2026-12-04 05:19:51	10000	\N	0	requester	dibatalkan	\N	Tidak dijawab dalam 5 menit	system	2026-12-04 05:14:51	2026-12-04 05:30:02	\N	\N	\N	\N	\N	\N	0	0	unpaid	\N	0	pending	\N
63	53	110	136	152	40394	-6.9699357	107.7649730	picked	Rancanilem	-6.9707888	107.7649001	78	11	IDR	2026-12-05 15:25:34	5000	\N	0	requester	selesai	pickup	\N	\N	2026-12-05 15:20:34	2026-12-05 15:21:16	2026-12-05 15:21:00	2026-12-05 15:21:13	5	\N	2026-12-05 15:21:16	78	0	0	unpaid	\N	100	pending	2026-12-05 15:21:13
56	53	110	136	152	Jalan Bintang Agung V	-6.9495028	107.8125163	picked	Anggrek Bulan	-6.9655249	107.7535938	9725	750	IDR	2026-12-04 19:22:23	25000	\N	0	requester	selesai	pickup	\N	\N	2026-12-04 19:17:23	2026-12-04 21:03:04	2026-12-04 19:17:46	2026-12-04 19:22:09	5	\N	2026-12-04 19:22:12	9725	0	0	failed	\N	2500	pending	2026-12-04 19:22:09
57	53	110	136	152	Jalan Bintang Agung V	-6.9495016	107.8125163	picked	Rancanilem	-6.9707888	107.7649001	9609	794	IDR	2026-12-04 19:46:55	24000	\N	0	requester	selesai	pickup	\N	\N	2026-12-04 19:41:55	2026-12-04 21:15:52	2026-12-04 19:42:11	2026-12-04 20:10:23	5	\N	2026-12-04 21:15:52	9609	0	0	paid	2026-12-04 20:03:52	2400	requested	2026-12-04 20:10:23
43	42	110	136	39	Jalan Bintang Agung V	-6.9494940	107.8125122	picked	Paramount	-6.9552182	107.8242146	2533	388	IDR	2026-12-04 06:17:41	\N	10000	0	driver	selesai	pickup	\N	\N	2026-12-04 06:12:41	2026-12-04 06:14:00	2026-12-04 06:13:26	2026-12-04 06:13:58	5	\N	2026-12-04 06:14:00	\N	0	0	unpaid	\N	0	pending	\N
62	54	47	64	152	40394	-6.9702286	107.7648982	picked	Jalan Raya Cileunyi	-6.9415538	107.7557392	16741	1010	IDR	2026-12-05 12:19:38	37000	40000	0	driver	selesai	delivering	\N	\N	2026-12-05 12:14:38	2026-12-06 12:49:30	2026-12-05 12:15:13	2026-12-05 12:16:33	5	\N	2026-12-06 12:49:30	16741	0	0	unpaid	\N	800	pending	2026-12-05 12:16:33
60	53	110	136	152	Jalan Bintang Agung V	-6.9495016	107.8125138	picked	Rancanilem	-6.9707888	107.7649001	9609	794	IDR	2026-12-04 21:40:19	26000	25000	0	requester	selesai	pickup	\N	\N	2026-12-04 21:35:19	2026-12-04 21:48:34	2026-12-04 21:35:57	2026-12-04 21:37:58	5	\N	2026-12-04 21:38:00	9609	0	0	paid	2026-12-04 21:37:33	250	requested	2026-12-04 21:37:58
44	52	47	64	39	40394	-6.9702453	107.7648518	picked	Jalan Raya Dangdeur	-6.9553260	107.7706632	2872	272	IDR	2026-12-04 08:37:49	9000	10000	0	requester	selesai	delivering	\N	\N	2026-12-04 08:32:49	2026-12-04 08:36:05	2026-12-04 08:35:06	2026-12-04 08:35:54	5	\N	2026-12-04 08:36:05	\N	0	0	unpaid	\N	0	pending	\N
61	42	110	136	39	Jalan Bintang Agung V	-6.9495016	107.8125138	picked	Rancanilem	-6.9707888	107.7649001	9609	794	IDR	2026-12-04 21:50:12	48000	43000	0	requester	selesai	pickup	\N	\N	2026-12-04 21:45:12	2026-12-04 21:54:25	2026-12-04 21:46:21	2026-12-04 21:48:25	5	\N	2026-12-04 21:54:25	9609	0	0	paid	2026-12-04 21:48:12	430	requested	2026-12-04 21:48:25
45	42	110	136	39	Jalan Bintang Agung V	-6.9495059	107.8125156	picked	Rancanilem	-6.9707888	107.7649001	9609	794	IDR	2026-12-04 13:22:32	42000	45000	0	requester	dibatalkan	\N	Harga tidak cocok	driver	2026-12-04 13:17:32	2026-12-04 13:18:34	\N	\N	\N	\N	\N	\N	0	0	unpaid	\N	0	pending	\N
46	42	110	136	39	Jalan Bintang Agung V	-6.9495007	107.8125129	picked	Rancanilem	-6.9707888	107.7649001	9609	794	IDR	2026-12-04 13:24:02	46000	45000	0	requester	dibatalkan	\N	Tidak dijawab dalam 5 menit	system	2026-12-04 13:19:02	2026-12-04 13:24:03	\N	\N	\N	\N	\N	\N	0	0	unpaid	\N	0	pending	\N
47	42	110	136	39	Jalan Bintang Agung V	-6.9494818	107.8124926	picked	Rancanilem	-6.9707888	107.7649001	9611	794	IDR	2026-12-04 14:03:16	40000	42000	0	driver	selesai	delivering	\N	\N	2026-12-04 13:58:16	2026-12-04 13:59:53	2026-12-04 13:58:56	2026-12-04 13:59:51	5	\N	2026-12-04 13:59:53	\N	0	0	unpaid	\N	0	pending	\N
54	53	110	136	152	Jalan Bintang Agung V	-6.9495029	107.8125142	picked	Rancanilem	-6.9707888	107.7649001	9609	794	IDR	2026-12-04 19:14:08	24000	\N	0	requester	selesai	pickup	\N	\N	2026-12-04 19:09:08	2026-12-04 19:12:15	2026-12-04 19:09:23	2026-12-04 19:12:12	5	\N	2026-12-04 19:12:15	9609	0	0	unpaid	\N	2400	pending	2026-12-04 19:12:12
\.


--
-- Data for Name: sek_order; Type: TABLE DATA; Schema: public; Owner: cmsuser_sekitarin
--

COPY public.sek_order (order_id, code, type, customer_user_id, customer_account_id, provider_account_id, status, subtotal, total, currency, payment_method, payment_status, notes, delivery_address, delivery_lat, delivery_lng, pickup_address, pickup_lat, pickup_lng, dropoff_address, dropoff_lat, dropoff_lng, scheduled_at, cancel_reason, created_at, updated_at, accepted_at, started_at, completed_at, cancelled_at, delivery_fee, cancel_code) FROM stdin;
2	ORD-261208-D01BEA	service	27	38	157	completed	150000.00	150000.00	IDR	cash	paid	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-12-08 12:02:34	2026-12-08 12:34:20	2026-12-08 12:02:54	2026-12-08 12:10:12	2026-12-08 12:34:14	\N	0.00	\N
3	ORD-261208-B5981F	service	110	136	161	completed	100000.00	100000.00	IDR	transfer	unpaid	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-12-08 12:46:34	2026-12-08 13:07:56	2026-12-08 12:47:51	2026-12-08 12:47:58	2026-12-08 13:07:56	\N	0.00	\N
4	ORD-261208-B517CC	service	27	38	157	completed	90000.00	90000.00	IDR	cash	paid	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-12-08 13:56:11	2026-12-08 13:58:01	2026-12-08 13:57:07	2026-12-08 13:57:46	2026-12-08 13:57:55	\N	0.00	\N
\.


--
-- Data for Name: sek_order_event; Type: TABLE DATA; Schema: public; Owner: cmsuser_sekitarin
--

COPY public.sek_order_event (event_id, order_id, status, actor_user_id, note, created_at) FROM stdin;
2	2	pending	27	Order dibuat.	2026-12-08 12:02:34
3	2	accepted	110	Order diterima.	2026-12-08 12:02:54
4	2	in_progress	110	Order diproses.	2026-12-08 12:10:12
5	2	completed	110	Order selesai.	2026-12-08 12:34:14
6	3	pending	110	Order dibuat.	2026-12-08 12:46:34
7	3	accepted	27	Order diterima.	2026-12-08 12:47:51
8	3	in_progress	27	Order diproses.	2026-12-08 12:47:58
9	3	completed	27	Order selesai.	2026-12-08 13:07:56
10	4	pending	27	Order dibuat.	2026-12-08 13:56:11
11	4	accepted	110	Order diterima.	2026-12-08 13:57:07
12	4	in_progress	110	Order diproses.	2026-12-08 13:57:46
13	4	completed	110	Order selesai.	2026-12-08 13:57:55
\.


--
-- Data for Name: sek_order_item; Type: TABLE DATA; Schema: public; Owner: cmsuser_sekitarin
--

COPY public.sek_order_item (item_id, order_id, service_id, name, price, quantity, subtotal) FROM stdin;
2	2	11	Pijat 2 Jam	150000.00	1	150000.00
3	3	12	Service AC	100000.00	1	100000.00
4	4	2	Pijat 1 Jam	90000.00	1	90000.00
\.


--
-- Data for Name: sek_payment; Type: TABLE DATA; Schema: public; Owner: cmsuser_sekitarin
--

COPY public.sek_payment (payment_id, order_id, provider, merchant_order_id, channel, amount, fee, status, provider_reference, payment_url, va_number, qr_string, expires_at, paid_at, created_at, updated_at) FROM stdin;
5	56	duitku	SKT56261204191753433b	OV	25000	0	failed	DS3908626ZEPYWVJH3SFQWCL	https://sandbox.duitku.com/topup/topupdirectv2.aspx?ref=OV2643RWTU87BQO08YB	\N	\N	2026-12-04 20:17:54	\N	2026-12-04 19:17:54	2026-12-04 19:18:44
7	57	duitku	SKT572612041942167350X1	OV	24000	0	failed	DS3908626MTW3F0BL2NWQR5S	https://sandbox.duitku.com/topup/topupdirectv2.aspx?ref=OV26C55OTLN4GMOHPMA	\N	\N	2026-12-04 20:42:27	\N	2026-12-04 19:42:27	2026-12-04 19:43:54
6	56	duitku	SKT5626120419193153e8X1	OV	25000	0	failed	DS3908626Z5ZO4GAT8LM6W5L	https://sandbox.duitku.com/topup/topupdirectv2.aspx?ref=OV26ECSEJ54IEC7K3CO	\N	\N	2026-12-04 20:19:41	\N	2026-12-04 19:19:41	2026-12-04 19:49:01
8	57	duitku	SKT57261204195944a96b	BC	24000	0	paid	DS3908626VDV5EPJ3OMKV3DG	https://sandbox.duitku.com/topup/topupdirectv2.aspx?ref=BC26O7TSFEIC6R4H2HL	7007014007795294	\N	2026-12-04 20:59:45	2026-12-04 20:03:52	2026-12-04 19:59:45	2026-12-04 20:03:52
10	60	duitku	SKT602612042136234c63	BC	25000	0	paid	DS3908626CBM6SDUJAQLT43H	https://sandbox.duitku.com/topup/topupdirectv2.aspx?ref=BC26YO30WWW0MKMKG0Q	7007014008130520	\N	2026-12-04 22:36:24	2026-12-04 21:37:32	2026-12-04 21:36:24	2026-12-04 21:37:32
11	61	duitku	SKT61261204214637ba8a	BC	43000	0	paid	DS39086261NSS1J1W8BLZSSO	https://sandbox.duitku.com/topup/topupdirectv2.aspx?ref=BC26WHZ8PHK6XJDVKGP	7007014004533981	\N	2026-12-04 22:46:41	2026-12-04 21:48:12	2026-12-04 21:46:41	2026-12-04 21:48:12
\.


--
-- Name: sek_broadcast_job_job_id_seq; Type: SEQUENCE SET; Schema: public; Owner: cmsuser_sekitarin
--

SELECT pg_catalog.setval('public.sek_broadcast_job_job_id_seq', 5, true);


--
-- Name: sek_chat_order_order_id_seq; Type: SEQUENCE SET; Schema: public; Owner: cmsuser_sekitarin
--

SELECT pg_catalog.setval('public.sek_chat_order_order_id_seq', 63, true);


--
-- Name: sek_order_event_event_id_seq; Type: SEQUENCE SET; Schema: public; Owner: cmsuser_sekitarin
--

SELECT pg_catalog.setval('public.sek_order_event_event_id_seq', 13, true);


--
-- Name: sek_order_item_item_id_seq; Type: SEQUENCE SET; Schema: public; Owner: cmsuser_sekitarin
--

SELECT pg_catalog.setval('public.sek_order_item_item_id_seq', 4, true);


--
-- Name: sek_order_order_id_seq; Type: SEQUENCE SET; Schema: public; Owner: cmsuser_sekitarin
--

SELECT pg_catalog.setval('public.sek_order_order_id_seq', 4, true);


--
-- Name: sek_payment_payment_id_seq; Type: SEQUENCE SET; Schema: public; Owner: cmsuser_sekitarin
--

SELECT pg_catalog.setval('public.sek_payment_payment_id_seq', 11, true);


--
-- Name: sek_broadcast_job sek_broadcast_job_pkey; Type: CONSTRAINT; Schema: public; Owner: cmsuser_sekitarin
--

ALTER TABLE ONLY public.sek_broadcast_job
    ADD CONSTRAINT sek_broadcast_job_pkey PRIMARY KEY (job_id);


--
-- Name: sek_chat_order sek_chat_order_pkey; Type: CONSTRAINT; Schema: public; Owner: cmsuser_sekitarin
--

ALTER TABLE ONLY public.sek_chat_order
    ADD CONSTRAINT sek_chat_order_pkey PRIMARY KEY (order_id);


--
-- Name: sek_order_event sek_order_event_pkey; Type: CONSTRAINT; Schema: public; Owner: cmsuser_sekitarin
--

ALTER TABLE ONLY public.sek_order_event
    ADD CONSTRAINT sek_order_event_pkey PRIMARY KEY (event_id);


--
-- Name: sek_order_item sek_order_item_pkey; Type: CONSTRAINT; Schema: public; Owner: cmsuser_sekitarin
--

ALTER TABLE ONLY public.sek_order_item
    ADD CONSTRAINT sek_order_item_pkey PRIMARY KEY (item_id);


--
-- Name: sek_order sek_order_pkey; Type: CONSTRAINT; Schema: public; Owner: cmsuser_sekitarin
--

ALTER TABLE ONLY public.sek_order
    ADD CONSTRAINT sek_order_pkey PRIMARY KEY (order_id);


--
-- Name: sek_order sek_order_uk_sek_order_code_key; Type: CONSTRAINT; Schema: public; Owner: cmsuser_sekitarin
--

ALTER TABLE ONLY public.sek_order
    ADD CONSTRAINT sek_order_uk_sek_order_code_key UNIQUE (code);


--
-- Name: sek_payment sek_payment_pkey; Type: CONSTRAINT; Schema: public; Owner: cmsuser_sekitarin
--

ALTER TABLE ONLY public.sek_payment
    ADD CONSTRAINT sek_payment_pkey PRIMARY KEY (payment_id);


--
-- Name: sek_payment uk_sek_payment_merchant_order; Type: CONSTRAINT; Schema: public; Owner: cmsuser_sekitarin
--

ALTER TABLE ONLY public.sek_payment
    ADD CONSTRAINT uk_sek_payment_merchant_order UNIQUE (merchant_order_id);


--
-- Name: idx_sek_payment_order; Type: INDEX; Schema: public; Owner: cmsuser_sekitarin
--

CREATE INDEX idx_sek_payment_order ON public.sek_payment USING btree (order_id);


--
-- Name: idx_sek_payment_status; Type: INDEX; Schema: public; Owner: cmsuser_sekitarin
--

CREATE INDEX idx_sek_payment_status ON public.sek_payment USING btree (status);


--
-- Name: sek_broadcast_job_driver_idx; Type: INDEX; Schema: public; Owner: cmsuser_sekitarin
--

CREATE INDEX sek_broadcast_job_driver_idx ON public.sek_broadcast_job USING btree (driver_user_id, status);


--
-- Name: sek_broadcast_job_hold_idx; Type: INDEX; Schema: public; Owner: cmsuser_sekitarin
--

CREATE INDEX sek_broadcast_job_hold_idx ON public.sek_broadcast_job USING btree (held_by_user_id, status);


--
-- Name: sek_broadcast_job_one_active_driver; Type: INDEX; Schema: public; Owner: cmsuser_sekitarin
--

CREATE UNIQUE INDEX sek_broadcast_job_one_active_driver ON public.sek_broadcast_job USING btree (driver_user_id) WHERE (((status)::text = ANY ((ARRAY['ditugaskan'::character varying, 'menuju_pickup'::character varying, 'diambil'::character varying, 'mengantar'::character varying])::text[])) AND (driver_user_id IS NOT NULL));


--
-- Name: sek_broadcast_job_one_holder; Type: INDEX; Schema: public; Owner: cmsuser_sekitarin
--

CREATE UNIQUE INDEX sek_broadcast_job_one_holder ON public.sek_broadcast_job USING btree (held_by_user_id) WHERE (((status)::text = 'ditahan'::text) AND (held_by_user_id IS NOT NULL));


--
-- Name: sek_broadcast_job_status_idx; Type: INDEX; Schema: public; Owner: cmsuser_sekitarin
--

CREATE INDEX sek_broadcast_job_status_idx ON public.sek_broadcast_job USING btree (status, expires_at);


--
-- Name: sek_chat_order_fk_sek_chat_order_requester; Type: INDEX; Schema: public; Owner: cmsuser_sekitarin
--

CREATE INDEX sek_chat_order_fk_sek_chat_order_requester ON public.sek_chat_order USING btree (requester_account_id);


--
-- Name: sek_chat_order_idx_sek_chat_order_conv; Type: INDEX; Schema: public; Owner: cmsuser_sekitarin
--

CREATE INDEX sek_chat_order_idx_sek_chat_order_conv ON public.sek_chat_order USING btree (conversation_id, created_at);


--
-- Name: sek_chat_order_idx_sek_chat_order_driver; Type: INDEX; Schema: public; Owner: cmsuser_sekitarin
--

CREATE INDEX sek_chat_order_idx_sek_chat_order_driver ON public.sek_chat_order USING btree (driver_account_id, status);


--
-- Name: sek_chat_order_idx_sek_chat_order_requester; Type: INDEX; Schema: public; Owner: cmsuser_sekitarin
--

CREATE INDEX sek_chat_order_idx_sek_chat_order_requester ON public.sek_chat_order USING btree (requester_user_id, status);


--
-- Name: sek_order_event_fk_sek_order_event_actor; Type: INDEX; Schema: public; Owner: cmsuser_sekitarin
--

CREATE INDEX sek_order_event_fk_sek_order_event_actor ON public.sek_order_event USING btree (actor_user_id);


--
-- Name: sek_order_event_idx_sek_order_event_order; Type: INDEX; Schema: public; Owner: cmsuser_sekitarin
--

CREATE INDEX sek_order_event_idx_sek_order_event_order ON public.sek_order_event USING btree (order_id, event_id);


--
-- Name: sek_order_fk_sek_order_customer_account; Type: INDEX; Schema: public; Owner: cmsuser_sekitarin
--

CREATE INDEX sek_order_fk_sek_order_customer_account ON public.sek_order USING btree (customer_account_id);


--
-- Name: sek_order_idx_sek_order_customer; Type: INDEX; Schema: public; Owner: cmsuser_sekitarin
--

CREATE INDEX sek_order_idx_sek_order_customer ON public.sek_order USING btree (customer_user_id, created_at);


--
-- Name: sek_order_idx_sek_order_provider; Type: INDEX; Schema: public; Owner: cmsuser_sekitarin
--

CREATE INDEX sek_order_idx_sek_order_provider ON public.sek_order USING btree (provider_account_id, status, created_at);


--
-- Name: sek_order_item_fk_sek_order_item_service; Type: INDEX; Schema: public; Owner: cmsuser_sekitarin
--

CREATE INDEX sek_order_item_fk_sek_order_item_service ON public.sek_order_item USING btree (service_id);


--
-- Name: sek_order_item_idx_sek_order_item_order; Type: INDEX; Schema: public; Owner: cmsuser_sekitarin
--

CREATE INDEX sek_order_item_idx_sek_order_item_order ON public.sek_order_item USING btree (order_id);


--
-- Name: sek_chat_order fk_sek_chat_order_conv; Type: FK CONSTRAINT; Schema: public; Owner: cmsuser_sekitarin
--

ALTER TABLE ONLY public.sek_chat_order
    ADD CONSTRAINT fk_sek_chat_order_conv FOREIGN KEY (conversation_id) REFERENCES public.sek_conversation(conversation_id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: sek_chat_order fk_sek_chat_order_driver; Type: FK CONSTRAINT; Schema: public; Owner: cmsuser_sekitarin
--

ALTER TABLE ONLY public.sek_chat_order
    ADD CONSTRAINT fk_sek_chat_order_driver FOREIGN KEY (driver_account_id) REFERENCES public.sek_account(account_id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: sek_chat_order fk_sek_chat_order_requester; Type: FK CONSTRAINT; Schema: public; Owner: cmsuser_sekitarin
--

ALTER TABLE ONLY public.sek_chat_order
    ADD CONSTRAINT fk_sek_chat_order_requester FOREIGN KEY (requester_account_id) REFERENCES public.sek_account(account_id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: sek_order fk_sek_order_customer; Type: FK CONSTRAINT; Schema: public; Owner: cmsuser_sekitarin
--

ALTER TABLE ONLY public.sek_order
    ADD CONSTRAINT fk_sek_order_customer FOREIGN KEY (customer_user_id) REFERENCES public.sek_user(user_id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: sek_order fk_sek_order_customer_account; Type: FK CONSTRAINT; Schema: public; Owner: cmsuser_sekitarin
--

ALTER TABLE ONLY public.sek_order
    ADD CONSTRAINT fk_sek_order_customer_account FOREIGN KEY (customer_account_id) REFERENCES public.sek_account(account_id) ON UPDATE CASCADE ON DELETE SET NULL;


--
-- Name: sek_order_event fk_sek_order_event_actor; Type: FK CONSTRAINT; Schema: public; Owner: cmsuser_sekitarin
--

ALTER TABLE ONLY public.sek_order_event
    ADD CONSTRAINT fk_sek_order_event_actor FOREIGN KEY (actor_user_id) REFERENCES public.sek_user(user_id) ON UPDATE CASCADE ON DELETE SET NULL;


--
-- Name: sek_order_event fk_sek_order_event_order; Type: FK CONSTRAINT; Schema: public; Owner: cmsuser_sekitarin
--

ALTER TABLE ONLY public.sek_order_event
    ADD CONSTRAINT fk_sek_order_event_order FOREIGN KEY (order_id) REFERENCES public.sek_order(order_id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: sek_order_item fk_sek_order_item_order; Type: FK CONSTRAINT; Schema: public; Owner: cmsuser_sekitarin
--

ALTER TABLE ONLY public.sek_order_item
    ADD CONSTRAINT fk_sek_order_item_order FOREIGN KEY (order_id) REFERENCES public.sek_order(order_id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: sek_order_item fk_sek_order_item_service; Type: FK CONSTRAINT; Schema: public; Owner: cmsuser_sekitarin
--

ALTER TABLE ONLY public.sek_order_item
    ADD CONSTRAINT fk_sek_order_item_service FOREIGN KEY (service_id) REFERENCES public.sek_service(service_id) ON UPDATE CASCADE ON DELETE SET NULL;


--
-- Name: sek_order fk_sek_order_provider; Type: FK CONSTRAINT; Schema: public; Owner: cmsuser_sekitarin
--

ALTER TABLE ONLY public.sek_order
    ADD CONSTRAINT fk_sek_order_provider FOREIGN KEY (provider_account_id) REFERENCES public.sek_account(account_id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- PostgreSQL database dump complete
--

