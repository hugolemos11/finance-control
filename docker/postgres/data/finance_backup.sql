--
-- PostgreSQL database dump
--

\restrict Pkp1DUp21XpLV0hD0QryMrNqWIBdCZs4x4osgWP1Xnv9FOYP3AIrtX9I0nRoHzW

-- Dumped from database version 16.14
-- Dumped by pg_dump version 16.14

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
-- Name: bank_accounts; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.bank_accounts (
    id bigint NOT NULL,
    user_id bigint NOT NULL,
    nordigen_account_id character varying(255),
    nordigen_requisition_id character varying(255),
    name character varying(255) NOT NULL,
    iban character varying(255),
    bank_name character varying(255),
    currency character(3) DEFAULT 'EUR'::bpchar NOT NULL,
    balance numeric(15,2) DEFAULT '0'::numeric NOT NULL,
    balance_updated_at timestamp(0) without time zone,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    is_manual boolean DEFAULT false NOT NULL,
    type character varying(255) DEFAULT 'checking'::character varying NOT NULL,
    interest_rate numeric(5,2),
    maturity_date date,
    start_date date
);


ALTER TABLE public.bank_accounts OWNER TO postgres;

--
-- Name: bank_accounts_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.bank_accounts_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.bank_accounts_id_seq OWNER TO postgres;

--
-- Name: bank_accounts_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.bank_accounts_id_seq OWNED BY public.bank_accounts.id;


--
-- Name: budgets; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.budgets (
    id bigint NOT NULL,
    user_id bigint NOT NULL,
    category_id bigint NOT NULL,
    amount numeric(15,2) NOT NULL,
    period character varying(255) NOT NULL,
    start_date date NOT NULL,
    end_date date,
    notify_at_percent integer DEFAULT 80 NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT budgets_period_check CHECK (((period)::text = ANY ((ARRAY['monthly'::character varying, 'yearly'::character varying])::text[])))
);


ALTER TABLE public.budgets OWNER TO postgres;

--
-- Name: budgets_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.budgets_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.budgets_id_seq OWNER TO postgres;

--
-- Name: budgets_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.budgets_id_seq OWNED BY public.budgets.id;


--
-- Name: cache; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.cache (
    key character varying(255) NOT NULL,
    value text NOT NULL,
    expiration bigint NOT NULL
);


ALTER TABLE public.cache OWNER TO postgres;

--
-- Name: cache_locks; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.cache_locks (
    key character varying(255) NOT NULL,
    owner character varying(255) NOT NULL,
    expiration bigint NOT NULL
);


ALTER TABLE public.cache_locks OWNER TO postgres;

--
-- Name: categories; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.categories (
    id bigint NOT NULL,
    user_id bigint NOT NULL,
    parent_id bigint,
    name character varying(255) NOT NULL,
    icon character varying(255),
    color character varying(255),
    type character varying(255) NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT categories_type_check CHECK (((type)::text = ANY ((ARRAY['income'::character varying, 'expense'::character varying, 'both'::character varying])::text[])))
);


ALTER TABLE public.categories OWNER TO postgres;

--
-- Name: categories_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.categories_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.categories_id_seq OWNER TO postgres;

--
-- Name: categories_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.categories_id_seq OWNED BY public.categories.id;


--
-- Name: category_rules; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.category_rules (
    id bigint NOT NULL,
    user_id bigint NOT NULL,
    category_id bigint NOT NULL,
    field character varying(255) NOT NULL,
    operator character varying(255) NOT NULL,
    value character varying(255) NOT NULL,
    priority integer DEFAULT 0 NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT category_rules_field_check CHECK (((field)::text = ANY ((ARRAY['description'::character varying, 'merchant_name'::character varying])::text[]))),
    CONSTRAINT category_rules_operator_check CHECK (((operator)::text = ANY ((ARRAY['contains'::character varying, 'starts_with'::character varying, 'equals'::character varying])::text[])))
);


ALTER TABLE public.category_rules OWNER TO postgres;

--
-- Name: category_rules_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.category_rules_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.category_rules_id_seq OWNER TO postgres;

--
-- Name: category_rules_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.category_rules_id_seq OWNED BY public.category_rules.id;


--
-- Name: debts; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.debts (
    id bigint NOT NULL,
    user_id bigint NOT NULL,
    name character varying(255) NOT NULL,
    type character varying(255) NOT NULL,
    principal numeric(15,2) NOT NULL,
    current_balance numeric(15,2) NOT NULL,
    interest_rate numeric(6,4) NOT NULL,
    monthly_payment numeric(10,2) NOT NULL,
    start_date date NOT NULL,
    end_date date,
    bank_account_id bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT debts_type_check CHECK (((type)::text = ANY ((ARRAY['mortgage'::character varying, 'car'::character varying, 'personal'::character varying, 'credit_card'::character varying, 'other'::character varying])::text[])))
);


ALTER TABLE public.debts OWNER TO postgres;

--
-- Name: debts_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.debts_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.debts_id_seq OWNER TO postgres;

--
-- Name: debts_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.debts_id_seq OWNED BY public.debts.id;


--
-- Name: failed_jobs; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.failed_jobs (
    id bigint NOT NULL,
    uuid character varying(255) NOT NULL,
    connection character varying(255) NOT NULL,
    queue character varying(255) NOT NULL,
    payload text NOT NULL,
    exception text NOT NULL,
    failed_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


ALTER TABLE public.failed_jobs OWNER TO postgres;

--
-- Name: failed_jobs_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.failed_jobs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.failed_jobs_id_seq OWNER TO postgres;

--
-- Name: failed_jobs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.failed_jobs_id_seq OWNED BY public.failed_jobs.id;


--
-- Name: investment_transactions; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.investment_transactions (
    id bigint NOT NULL,
    user_id bigint NOT NULL,
    investment_id bigint NOT NULL,
    type character varying(255) NOT NULL,
    units numeric(15,6) NOT NULL,
    price numeric(15,4) NOT NULL,
    fees numeric(10,2) DEFAULT '0'::numeric NOT NULL,
    transacted_at date NOT NULL,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT investment_transactions_type_check CHECK (((type)::text = ANY ((ARRAY['buy'::character varying, 'sell'::character varying, 'dividend'::character varying])::text[])))
);


ALTER TABLE public.investment_transactions OWNER TO postgres;

--
-- Name: investment_transactions_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.investment_transactions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.investment_transactions_id_seq OWNER TO postgres;

--
-- Name: investment_transactions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.investment_transactions_id_seq OWNED BY public.investment_transactions.id;


--
-- Name: investments; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.investments (
    id bigint NOT NULL,
    user_id bigint NOT NULL,
    name character varying(255) NOT NULL,
    ticker character varying(255),
    type character varying(255) NOT NULL,
    units numeric(15,6) DEFAULT '0'::numeric NOT NULL,
    avg_buy_price numeric(15,4) DEFAULT '0'::numeric NOT NULL,
    currency character(3) DEFAULT 'EUR'::bpchar NOT NULL,
    current_price numeric(15,4),
    price_updated_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    interest_rate numeric(5,4),
    CONSTRAINT investments_type_check CHECK (((type)::text = ANY ((ARRAY['stock'::character varying, 'etf'::character varying, 'bond'::character varying, 'crypto'::character varying, 'ppr'::character varying, 'other'::character varying])::text[])))
);


ALTER TABLE public.investments OWNER TO postgres;

--
-- Name: investments_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.investments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.investments_id_seq OWNER TO postgres;

--
-- Name: investments_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.investments_id_seq OWNED BY public.investments.id;


--
-- Name: job_batches; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.job_batches (
    id character varying(255) NOT NULL,
    name character varying(255) NOT NULL,
    total_jobs integer NOT NULL,
    pending_jobs integer NOT NULL,
    failed_jobs integer NOT NULL,
    failed_job_ids text NOT NULL,
    options text,
    cancelled_at integer,
    created_at integer NOT NULL,
    finished_at integer
);


ALTER TABLE public.job_batches OWNER TO postgres;

--
-- Name: jobs; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.jobs (
    id bigint NOT NULL,
    queue character varying(255) NOT NULL,
    payload text NOT NULL,
    attempts smallint NOT NULL,
    reserved_at integer,
    available_at integer NOT NULL,
    created_at integer NOT NULL
);


ALTER TABLE public.jobs OWNER TO postgres;

--
-- Name: jobs_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.jobs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.jobs_id_seq OWNER TO postgres;

--
-- Name: jobs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.jobs_id_seq OWNED BY public.jobs.id;


--
-- Name: migrations; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.migrations (
    id integer NOT NULL,
    migration character varying(255) NOT NULL,
    batch integer NOT NULL
);


ALTER TABLE public.migrations OWNER TO postgres;

--
-- Name: migrations_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.migrations_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.migrations_id_seq OWNER TO postgres;

--
-- Name: migrations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.migrations_id_seq OWNED BY public.migrations.id;


--
-- Name: nordigen_connections; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.nordigen_connections (
    id bigint NOT NULL,
    user_id bigint NOT NULL,
    requisition_id character varying(255) NOT NULL,
    institution_id character varying(255) NOT NULL,
    institution_name character varying(255) NOT NULL,
    status character varying(255) NOT NULL,
    access_token text NOT NULL,
    refresh_token text,
    token_expires_at timestamp(0) without time zone NOT NULL,
    linked_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT nordigen_connections_status_check CHECK (((status)::text = ANY ((ARRAY['pending'::character varying, 'linked'::character varying, 'expired'::character varying, 'error'::character varying])::text[])))
);


ALTER TABLE public.nordigen_connections OWNER TO postgres;

--
-- Name: nordigen_connections_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.nordigen_connections_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.nordigen_connections_id_seq OWNER TO postgres;

--
-- Name: nordigen_connections_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.nordigen_connections_id_seq OWNED BY public.nordigen_connections.id;


--
-- Name: password_reset_tokens; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.password_reset_tokens (
    email character varying(255) NOT NULL,
    token character varying(255) NOT NULL,
    created_at timestamp(0) without time zone
);


ALTER TABLE public.password_reset_tokens OWNER TO postgres;

--
-- Name: sessions; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.sessions (
    id character varying(255) NOT NULL,
    user_id bigint,
    ip_address character varying(45),
    user_agent text,
    payload text NOT NULL,
    last_activity integer NOT NULL
);


ALTER TABLE public.sessions OWNER TO postgres;

--
-- Name: transactions; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.transactions (
    id bigint NOT NULL,
    user_id bigint NOT NULL,
    bank_account_id bigint NOT NULL,
    category_id bigint,
    nordigen_transaction_id character varying(255),
    amount numeric(15,2) NOT NULL,
    currency character(3) NOT NULL,
    description character varying(255) NOT NULL,
    merchant_name character varying(255),
    booked_at date NOT NULL,
    type character varying(255) NOT NULL,
    is_reconciled boolean DEFAULT false NOT NULL,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    debt_id bigint,
    CONSTRAINT transactions_type_check CHECK (((type)::text = ANY ((ARRAY['income'::character varying, 'expense'::character varying, 'transfer'::character varying])::text[])))
);


ALTER TABLE public.transactions OWNER TO postgres;

--
-- Name: transactions_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.transactions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.transactions_id_seq OWNER TO postgres;

--
-- Name: transactions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.transactions_id_seq OWNED BY public.transactions.id;


--
-- Name: users; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.users (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    email character varying(255) NOT NULL,
    email_verified_at timestamp(0) without time zone,
    password character varying(255) NOT NULL,
    remember_token character varying(100),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.users OWNER TO postgres;

--
-- Name: users_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.users_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.users_id_seq OWNER TO postgres;

--
-- Name: users_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.users_id_seq OWNED BY public.users.id;


--
-- Name: bank_accounts id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.bank_accounts ALTER COLUMN id SET DEFAULT nextval('public.bank_accounts_id_seq'::regclass);


--
-- Name: budgets id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.budgets ALTER COLUMN id SET DEFAULT nextval('public.budgets_id_seq'::regclass);


--
-- Name: categories id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.categories ALTER COLUMN id SET DEFAULT nextval('public.categories_id_seq'::regclass);


--
-- Name: category_rules id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.category_rules ALTER COLUMN id SET DEFAULT nextval('public.category_rules_id_seq'::regclass);


--
-- Name: debts id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.debts ALTER COLUMN id SET DEFAULT nextval('public.debts_id_seq'::regclass);


--
-- Name: failed_jobs id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.failed_jobs ALTER COLUMN id SET DEFAULT nextval('public.failed_jobs_id_seq'::regclass);


--
-- Name: investment_transactions id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.investment_transactions ALTER COLUMN id SET DEFAULT nextval('public.investment_transactions_id_seq'::regclass);


--
-- Name: investments id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.investments ALTER COLUMN id SET DEFAULT nextval('public.investments_id_seq'::regclass);


--
-- Name: jobs id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.jobs ALTER COLUMN id SET DEFAULT nextval('public.jobs_id_seq'::regclass);


--
-- Name: migrations id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.migrations ALTER COLUMN id SET DEFAULT nextval('public.migrations_id_seq'::regclass);


--
-- Name: nordigen_connections id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.nordigen_connections ALTER COLUMN id SET DEFAULT nextval('public.nordigen_connections_id_seq'::regclass);


--
-- Name: transactions id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.transactions ALTER COLUMN id SET DEFAULT nextval('public.transactions_id_seq'::regclass);


--
-- Name: users id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.users ALTER COLUMN id SET DEFAULT nextval('public.users_id_seq'::regclass);


--
-- Data for Name: bank_accounts; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.bank_accounts (id, user_id, nordigen_account_id, nordigen_requisition_id, name, iban, bank_name, currency, balance, balance_updated_at, is_active, created_at, updated_at, is_manual, type, interest_rate, maturity_date, start_date) FROM stdin;
4	1	\N	\N	Revolut plano de investimento	\N	\N	EUR	1001.06	2026-06-24 11:56:42	t	2026-06-24 11:54:11	2026-06-24 11:56:42	t	savings	1.75	\N	2026-06-24
1	1	6b88e6ca-fb9f-4bc2-8774-b57cf7b4b6a2	state_6a294d03c7e761.72992691	Hugo Domingos Oliveira Lemos	PT50356000019001867447160	Revolut	EUR	0.00	2026-07-03 21:00:04	t	2026-06-10 11:40:17	2026-07-03 21:00:04	f	checking	\N	\N	\N
2	1	8cc3a325-7634-4727-9095-597cee0f1894	state_6a294d2d353855.28624574	HUGO DOMINGOS OLIVEIRA LEMOS	PT50003520420002456473059	Caixa Geral de Depósitos	EUR	5091.53	2026-07-03 21:00:07	t	2026-06-10 11:41:31	2026-07-03 21:00:07	f	checking	\N	\N	\N
\.


--
-- Data for Name: budgets; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.budgets (id, user_id, category_id, amount, period, start_date, end_date, notify_at_percent, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: cache; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.cache (key, value, expiration) FROM stdin;
\.


--
-- Data for Name: cache_locks; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.cache_locks (key, owner, expiration) FROM stdin;
\.


--
-- Data for Name: categories; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.categories (id, user_id, parent_id, name, icon, color, type, created_at, updated_at) FROM stdin;
1	1	\N	Supermercado	🛒	#10B981	expense	2026-06-10 11:36:13	2026-06-10 11:36:13
2	1	\N	Restaurantes & Café	🍔	#F59E0B	expense	2026-06-10 11:36:13	2026-06-10 11:36:13
3	1	\N	Combustível	⛽	#EF4444	expense	2026-06-10 11:36:13	2026-06-10 11:36:13
4	1	\N	Saúde & Médicos	🩺	#3B82F6	expense	2026-06-10 11:36:13	2026-06-10 11:36:13
5	1	\N	Farmácia	💊	#60A5FA	expense	2026-06-10 11:36:13	2026-06-10 11:36:13
6	1	\N	Telecomunicações	📱	#8B5CF6	expense	2026-06-10 11:36:13	2026-06-10 11:36:13
7	1	\N	Electricidade	⚡	#FCD34D	expense	2026-06-10 11:36:13	2026-06-10 11:36:13
8	1	\N	Água	💧	#93C5FD	expense	2026-06-10 11:36:13	2026-06-10 11:36:13
9	1	\N	Gás	🔥	#F97316	expense	2026-06-10 11:36:13	2026-06-10 11:36:13
10	1	\N	Renda / Hipoteca	🏠	#6B7280	expense	2026-06-10 11:36:13	2026-06-10 11:36:13
11	1	\N	Transportes Públicos	🎫	#06B6D4	expense	2026-06-10 11:36:13	2026-06-10 11:36:13
12	1	\N	Lazer & Cinema	🎬	#EC4899	expense	2026-06-10 11:36:13	2026-06-10 11:36:13
13	1	\N	Viagens	✈️	#14B8A6	expense	2026-06-10 11:36:13	2026-06-10 11:36:13
14	1	\N	Vestuário & Moda	👕	#F43F5E	expense	2026-06-10 11:36:13	2026-06-10 11:36:13
15	1	\N	Educação	📚	#6366F1	expense	2026-06-10 11:36:13	2026-06-10 11:36:13
16	1	\N	Seguros	🛡️	#34D399	expense	2026-06-10 11:36:13	2026-06-10 11:36:13
17	1	\N	Carro & Manutenção	🔧	#4B5563	expense	2026-06-10 11:36:13	2026-06-10 11:36:13
18	1	\N	Prendas & Donativos	🎁	#F472B6	expense	2026-06-10 11:36:13	2026-06-10 11:36:13
19	1	\N	Animais de Estimação	🐱	#D97706	expense	2026-06-10 11:36:13	2026-06-10 11:36:13
20	1	\N	Assinaturas	📺	#A78BFA	expense	2026-06-10 11:36:13	2026-06-10 11:36:13
21	1	\N	Casa & Decoração	🛋️	#9CA3AF	expense	2026-06-10 11:36:13	2026-06-10 11:36:13
22	1	\N	Impostos & Estado	🏛️	#64748B	expense	2026-06-10 11:36:13	2026-06-10 11:36:13
23	1	\N	Salário	💼	#059669	income	2026-06-10 11:36:13	2026-06-10 11:36:13
24	1	\N	Investimentos	📈	#2563EB	income	2026-06-10 11:36:13	2026-06-10 11:36:13
25	1	\N	Freelance & Vendas	💻	#7C3AED	income	2026-06-10 11:36:13	2026-06-10 11:36:13
26	1	\N	Subsídios & Apoios	🏛️	#4B5563	income	2026-06-10 11:36:13	2026-06-10 11:36:13
27	1	\N	Rendas Recebidas	🏘️	#0EA5E9	income	2026-06-10 11:36:13	2026-06-10 11:36:13
28	1	\N	Transferências	🔄	#6B7280	both	2026-06-10 11:36:13	2026-06-10 11:36:13
29	1	\N	Outros	📝	#9CA3AF	both	2026-06-10 11:36:13	2026-06-10 11:36:13
30	1	\N	Hospital	🏥	#0042a9	expense	2026-06-24 15:42:23	2026-06-24 15:42:23
\.


--
-- Data for Name: category_rules; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.category_rules (id, user_id, category_id, field, operator, value, priority, created_at, updated_at) FROM stdin;
1	1	16	description	contains	Allianz	20	2026-06-24 11:49:21	2026-06-24 11:49:21
2	1	30	description	contains	hosp	20	2026-06-24 15:42:50	2026-06-24 15:42:50
3	1	13	description	contains	via verde	20	2026-06-28 16:32:21	2026-06-28 16:32:21
\.


--
-- Data for Name: debts; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.debts (id, user_id, name, type, principal, current_balance, interest_rate, monthly_payment, start_date, end_date, bank_account_id, created_at, updated_at) FROM stdin;
1	1	SEAT	car	20000.00	18385.39	0.0580	220.00	2025-07-09	2035-07-09	2	2026-06-10 11:42:56	2026-06-10 11:43:06
\.


--
-- Data for Name: failed_jobs; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.failed_jobs (id, uuid, connection, queue, payload, exception, failed_at) FROM stdin;
1	c4c31980-ceae-4b8c-8916-20ef0cd98cb8	redis	default	{"uuid":"c4c31980-ceae-4b8c-8916-20ef0cd98cb8","timeout":null,"maxExceptions":null,"id":"qKAnduR0FvlmDXdhRZlcwmPR43FSNrQO","displayName":"App\\\\Jobs\\\\SyncBankAccountJob","backoff":null,"job":"Illuminate\\\\Queue\\\\CallQueuedHandler@call","maxTries":null,"createdAt":1782421200,"failOnTimeout":false,"deleteWhenMissingModels":false,"retryUntil":null,"data":{"command":"O:27:\\"App\\\\Jobs\\\\SyncBankAccountJob\\":1:{s:10:\\"\\u0000*\\u0000account\\";O:45:\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\":5:{s:5:\\"class\\";s:22:\\"App\\\\Models\\\\BankAccount\\";s:2:\\"id\\";i:2;s:9:\\"relations\\";a:0:{}s:10:\\"connection\\";s:5:\\"pgsql\\";s:15:\\"collectionClass\\";N;}}","commandName":"App\\\\Jobs\\\\SyncBankAccountJob","batchId":null},"delay":null,"attempts":2}	Exception: Enable Banking API request failed with status 429: {"code":429,"message":"The access on the account has been exceeding the consented multiplicity per day.","detail":{"message":"The access on the account has been exceeding the consented multiplicity per day.","error_name":"RateLimitException","error_data":{}},"error":"ASPSP_RATE_LIMIT_EXCEEDED"} in /var/www/html/app/Services/EnableBankingService.php:239\nStack trace:\n#0 /var/www/html/app/Services/EnableBankingService.php(180): App\\Services\\EnableBankingService->request('GET', '/accounts/8cc3a...')\n#1 /var/www/html/app/Jobs/SyncBankAccountJob.php(53): App\\Services\\EnableBankingService->getAccountBalances('8cc3a325-7634-4...')\n#2 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/BoundMethod.php(36): App\\Jobs\\SyncBankAccountJob->handle(Object(App\\Services\\EnableBankingService))\n#3 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/Util.php(43): Illuminate\\Container\\BoundMethod::{closure:Illuminate\\Container\\BoundMethod::call():35}()\n#4 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/BoundMethod.php(96): Illuminate\\Container\\Util::unwrapIfClosure(Object(Closure))\n#5 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/BoundMethod.php(35): Illuminate\\Container\\BoundMethod::callBoundMethod(Object(Illuminate\\Foundation\\Application), Array, Object(Closure))\n#6 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/Container.php(799): Illuminate\\Container\\BoundMethod::call(Object(Illuminate\\Foundation\\Application), Array, Array, NULL)\n#7 /var/www/html/vendor/laravel/framework/src/Illuminate/Bus/Dispatcher.php(136): Illuminate\\Container\\Container->call(Array)\n#8 /var/www/html/vendor/laravel/framework/src/Illuminate/Pipeline/Pipeline.php(180): Illuminate\\Bus\\Dispatcher->{closure:Illuminate\\Bus\\Dispatcher::dispatchNow():133}(Object(App\\Jobs\\SyncBankAccountJob))\n#9 /var/www/html/vendor/laravel/framework/src/Illuminate/Pipeline/Pipeline.php(137): Illuminate\\Pipeline\\Pipeline->{closure:Illuminate\\Pipeline\\Pipeline::prepareDestination():178}(Object(App\\Jobs\\SyncBankAccountJob))\n#10 /var/www/html/vendor/laravel/framework/src/Illuminate/Bus/Dispatcher.php(140): Illuminate\\Pipeline\\Pipeline->then(Object(Closure))\n#11 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/CallQueuedHandler.php(153): Illuminate\\Bus\\Dispatcher->dispatchNow(Object(App\\Jobs\\SyncBankAccountJob), false)\n#12 /var/www/html/vendor/laravel/framework/src/Illuminate/Pipeline/Pipeline.php(180): Illuminate\\Queue\\CallQueuedHandler->{closure:Illuminate\\Queue\\CallQueuedHandler::dispatchThroughMiddleware():146}(Object(App\\Jobs\\SyncBankAccountJob))\n#13 /var/www/html/vendor/laravel/framework/src/Illuminate/Pipeline/Pipeline.php(137): Illuminate\\Pipeline\\Pipeline->{closure:Illuminate\\Pipeline\\Pipeline::prepareDestination():178}(Object(App\\Jobs\\SyncBankAccountJob))\n#14 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/CallQueuedHandler.php(146): Illuminate\\Pipeline\\Pipeline->then(Object(Closure))\n#15 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/CallQueuedHandler.php(84): Illuminate\\Queue\\CallQueuedHandler->dispatchThroughMiddleware(Object(Illuminate\\Queue\\Jobs\\RedisJob), Object(App\\Jobs\\SyncBankAccountJob))\n#16 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/Jobs/Job.php(102): Illuminate\\Queue\\CallQueuedHandler->call(Object(Illuminate\\Queue\\Jobs\\RedisJob), Array)\n#17 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/Worker.php(546): Illuminate\\Queue\\Jobs\\Job->fire()\n#18 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/Worker.php(492): Illuminate\\Queue\\Worker->process('redis', Object(Illuminate\\Queue\\Jobs\\RedisJob), Object(Illuminate\\Queue\\WorkerOptions))\n#19 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/Worker.php(238): Illuminate\\Queue\\Worker->runJob(Object(Illuminate\\Queue\\Jobs\\RedisJob), 'redis', Object(Illuminate\\Queue\\WorkerOptions))\n#20 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/Console/WorkCommand.php(149): Illuminate\\Queue\\Worker->daemon('redis', 'default', Object(Illuminate\\Queue\\WorkerOptions))\n#21 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/Console/WorkCommand.php(132): Illuminate\\Queue\\Console\\WorkCommand->runWorker('redis', 'default')\n#22 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/BoundMethod.php(36): Illuminate\\Queue\\Console\\WorkCommand->handle()\n#23 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/Util.php(43): Illuminate\\Container\\BoundMethod::{closure:Illuminate\\Container\\BoundMethod::call():35}()\n#24 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/BoundMethod.php(96): Illuminate\\Container\\Util::unwrapIfClosure(Object(Closure))\n#25 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/BoundMethod.php(35): Illuminate\\Container\\BoundMethod::callBoundMethod(Object(Illuminate\\Foundation\\Application), Array, Object(Closure))\n#26 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/Container.php(799): Illuminate\\Container\\BoundMethod::call(Object(Illuminate\\Foundation\\Application), Array, Array, NULL)\n#27 /var/www/html/vendor/laravel/framework/src/Illuminate/Console/Command.php(280): Illuminate\\Container\\Container->call(Array)\n#28 /var/www/html/vendor/symfony/console/Command/Command.php(291): Illuminate\\Console\\Command->execute(Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Illuminate\\Console\\OutputStyle))\n#29 /var/www/html/vendor/laravel/framework/src/Illuminate/Console/Command.php(249): Symfony\\Component\\Console\\Command\\Command->run(Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Illuminate\\Console\\OutputStyle))\n#30 /var/www/html/vendor/symfony/console/Application.php(1107): Illuminate\\Console\\Command->run(Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Symfony\\Component\\Console\\Output\\ConsoleOutput))\n#31 /var/www/html/vendor/symfony/console/Application.php(356): Symfony\\Component\\Console\\Application->doRunCommand(Object(Illuminate\\Queue\\Console\\WorkCommand), Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Symfony\\Component\\Console\\Output\\ConsoleOutput))\n#32 /var/www/html/vendor/symfony/console/Application.php(195): Symfony\\Component\\Console\\Application->doRun(Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Symfony\\Component\\Console\\Output\\ConsoleOutput))\n#33 /var/www/html/vendor/laravel/framework/src/Illuminate/Foundation/Console/Kernel.php(198): Symfony\\Component\\Console\\Application->run(Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Symfony\\Component\\Console\\Output\\ConsoleOutput))\n#34 /var/www/html/vendor/laravel/framework/src/Illuminate/Foundation/Application.php(1235): Illuminate\\Foundation\\Console\\Kernel->handle(Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Symfony\\Component\\Console\\Output\\ConsoleOutput))\n#35 /var/www/html/artisan(16): Illuminate\\Foundation\\Application->handleCommand(Object(Symfony\\Component\\Console\\Input\\ArgvInput))\n#36 {main}	2026-06-25 21:00:40
2	88f7ab49-aae3-4de4-8564-4da947d875cd	redis	default	{"uuid":"88f7ab49-aae3-4de4-8564-4da947d875cd","timeout":null,"maxExceptions":null,"id":"NRR6VaNX9J8RLUrUbRNc8RvrxDqCMYEG","displayName":"App\\\\Jobs\\\\SyncBankAccountJob","backoff":null,"job":"Illuminate\\\\Queue\\\\CallQueuedHandler@call","maxTries":null,"createdAt":1782421780,"failOnTimeout":false,"deleteWhenMissingModels":false,"retryUntil":null,"data":{"command":"O:27:\\"App\\\\Jobs\\\\SyncBankAccountJob\\":1:{s:10:\\"\\u0000*\\u0000account\\";O:45:\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\":5:{s:5:\\"class\\";s:22:\\"App\\\\Models\\\\BankAccount\\";s:2:\\"id\\";i:2;s:9:\\"relations\\";a:0:{}s:10:\\"connection\\";s:5:\\"pgsql\\";s:15:\\"collectionClass\\";N;}}","commandName":"App\\\\Jobs\\\\SyncBankAccountJob","batchId":null},"delay":null,"attempts":2}	Exception: Enable Banking API request failed with status 429: {"code":429,"message":"The access on the account has been exceeding the consented multiplicity per day.","detail":{"message":"The access on the account has been exceeding the consented multiplicity per day.","error_name":"RateLimitException","error_data":{}},"error":"ASPSP_RATE_LIMIT_EXCEEDED"} in /var/www/html/app/Services/EnableBankingService.php:239\nStack trace:\n#0 /var/www/html/app/Services/EnableBankingService.php(180): App\\Services\\EnableBankingService->request('GET', '/accounts/8cc3a...')\n#1 /var/www/html/app/Jobs/SyncBankAccountJob.php(53): App\\Services\\EnableBankingService->getAccountBalances('8cc3a325-7634-4...')\n#2 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/BoundMethod.php(36): App\\Jobs\\SyncBankAccountJob->handle(Object(App\\Services\\EnableBankingService))\n#3 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/Util.php(43): Illuminate\\Container\\BoundMethod::{closure:Illuminate\\Container\\BoundMethod::call():35}()\n#4 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/BoundMethod.php(96): Illuminate\\Container\\Util::unwrapIfClosure(Object(Closure))\n#5 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/BoundMethod.php(35): Illuminate\\Container\\BoundMethod::callBoundMethod(Object(Illuminate\\Foundation\\Application), Array, Object(Closure))\n#6 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/Container.php(799): Illuminate\\Container\\BoundMethod::call(Object(Illuminate\\Foundation\\Application), Array, Array, NULL)\n#7 /var/www/html/vendor/laravel/framework/src/Illuminate/Bus/Dispatcher.php(136): Illuminate\\Container\\Container->call(Array)\n#8 /var/www/html/vendor/laravel/framework/src/Illuminate/Pipeline/Pipeline.php(180): Illuminate\\Bus\\Dispatcher->{closure:Illuminate\\Bus\\Dispatcher::dispatchNow():133}(Object(App\\Jobs\\SyncBankAccountJob))\n#9 /var/www/html/vendor/laravel/framework/src/Illuminate/Pipeline/Pipeline.php(137): Illuminate\\Pipeline\\Pipeline->{closure:Illuminate\\Pipeline\\Pipeline::prepareDestination():178}(Object(App\\Jobs\\SyncBankAccountJob))\n#10 /var/www/html/vendor/laravel/framework/src/Illuminate/Bus/Dispatcher.php(140): Illuminate\\Pipeline\\Pipeline->then(Object(Closure))\n#11 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/CallQueuedHandler.php(153): Illuminate\\Bus\\Dispatcher->dispatchNow(Object(App\\Jobs\\SyncBankAccountJob), false)\n#12 /var/www/html/vendor/laravel/framework/src/Illuminate/Pipeline/Pipeline.php(180): Illuminate\\Queue\\CallQueuedHandler->{closure:Illuminate\\Queue\\CallQueuedHandler::dispatchThroughMiddleware():146}(Object(App\\Jobs\\SyncBankAccountJob))\n#13 /var/www/html/vendor/laravel/framework/src/Illuminate/Pipeline/Pipeline.php(137): Illuminate\\Pipeline\\Pipeline->{closure:Illuminate\\Pipeline\\Pipeline::prepareDestination():178}(Object(App\\Jobs\\SyncBankAccountJob))\n#14 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/CallQueuedHandler.php(146): Illuminate\\Pipeline\\Pipeline->then(Object(Closure))\n#15 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/CallQueuedHandler.php(84): Illuminate\\Queue\\CallQueuedHandler->dispatchThroughMiddleware(Object(Illuminate\\Queue\\Jobs\\RedisJob), Object(App\\Jobs\\SyncBankAccountJob))\n#16 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/Jobs/Job.php(102): Illuminate\\Queue\\CallQueuedHandler->call(Object(Illuminate\\Queue\\Jobs\\RedisJob), Array)\n#17 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/Worker.php(546): Illuminate\\Queue\\Jobs\\Job->fire()\n#18 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/Worker.php(492): Illuminate\\Queue\\Worker->process('redis', Object(Illuminate\\Queue\\Jobs\\RedisJob), Object(Illuminate\\Queue\\WorkerOptions))\n#19 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/Worker.php(238): Illuminate\\Queue\\Worker->runJob(Object(Illuminate\\Queue\\Jobs\\RedisJob), 'redis', Object(Illuminate\\Queue\\WorkerOptions))\n#20 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/Console/WorkCommand.php(149): Illuminate\\Queue\\Worker->daemon('redis', 'default', Object(Illuminate\\Queue\\WorkerOptions))\n#21 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/Console/WorkCommand.php(132): Illuminate\\Queue\\Console\\WorkCommand->runWorker('redis', 'default')\n#22 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/BoundMethod.php(36): Illuminate\\Queue\\Console\\WorkCommand->handle()\n#23 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/Util.php(43): Illuminate\\Container\\BoundMethod::{closure:Illuminate\\Container\\BoundMethod::call():35}()\n#24 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/BoundMethod.php(96): Illuminate\\Container\\Util::unwrapIfClosure(Object(Closure))\n#25 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/BoundMethod.php(35): Illuminate\\Container\\BoundMethod::callBoundMethod(Object(Illuminate\\Foundation\\Application), Array, Object(Closure))\n#26 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/Container.php(799): Illuminate\\Container\\BoundMethod::call(Object(Illuminate\\Foundation\\Application), Array, Array, NULL)\n#27 /var/www/html/vendor/laravel/framework/src/Illuminate/Console/Command.php(280): Illuminate\\Container\\Container->call(Array)\n#28 /var/www/html/vendor/symfony/console/Command/Command.php(291): Illuminate\\Console\\Command->execute(Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Illuminate\\Console\\OutputStyle))\n#29 /var/www/html/vendor/laravel/framework/src/Illuminate/Console/Command.php(249): Symfony\\Component\\Console\\Command\\Command->run(Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Illuminate\\Console\\OutputStyle))\n#30 /var/www/html/vendor/symfony/console/Application.php(1107): Illuminate\\Console\\Command->run(Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Symfony\\Component\\Console\\Output\\ConsoleOutput))\n#31 /var/www/html/vendor/symfony/console/Application.php(356): Symfony\\Component\\Console\\Application->doRunCommand(Object(Illuminate\\Queue\\Console\\WorkCommand), Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Symfony\\Component\\Console\\Output\\ConsoleOutput))\n#32 /var/www/html/vendor/symfony/console/Application.php(195): Symfony\\Component\\Console\\Application->doRun(Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Symfony\\Component\\Console\\Output\\ConsoleOutput))\n#33 /var/www/html/vendor/laravel/framework/src/Illuminate/Foundation/Console/Kernel.php(198): Symfony\\Component\\Console\\Application->run(Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Symfony\\Component\\Console\\Output\\ConsoleOutput))\n#34 /var/www/html/vendor/laravel/framework/src/Illuminate/Foundation/Application.php(1235): Illuminate\\Foundation\\Console\\Kernel->handle(Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Symfony\\Component\\Console\\Output\\ConsoleOutput))\n#35 /var/www/html/artisan(16): Illuminate\\Foundation\\Application->handleCommand(Object(Symfony\\Component\\Console\\Input\\ArgvInput))\n#36 {main}	2026-06-25 21:10:04
3	132adfc8-1b3e-45da-8874-5032340b5fee	redis	default	{"uuid":"132adfc8-1b3e-45da-8874-5032340b5fee","timeout":null,"maxExceptions":null,"id":"McyydFXof4MzZFHMNaTdIqWE1IYtAql3","displayName":"App\\\\Jobs\\\\SyncBankAccountJob","backoff":null,"job":"Illuminate\\\\Queue\\\\CallQueuedHandler@call","maxTries":null,"createdAt":1782421835,"failOnTimeout":false,"deleteWhenMissingModels":false,"retryUntil":null,"data":{"command":"O:27:\\"App\\\\Jobs\\\\SyncBankAccountJob\\":1:{s:10:\\"\\u0000*\\u0000account\\";O:45:\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\":5:{s:5:\\"class\\";s:22:\\"App\\\\Models\\\\BankAccount\\";s:2:\\"id\\";i:2;s:9:\\"relations\\";a:0:{}s:10:\\"connection\\";s:5:\\"pgsql\\";s:15:\\"collectionClass\\";N;}}","commandName":"App\\\\Jobs\\\\SyncBankAccountJob","batchId":null},"delay":null,"attempts":2}	Exception: Enable Banking API request failed with status 429: {"code":429,"message":"The access on the account has been exceeding the consented multiplicity per day.","detail":{"message":"The access on the account has been exceeding the consented multiplicity per day.","error_name":"RateLimitException","error_data":{}},"error":"ASPSP_RATE_LIMIT_EXCEEDED"} in /var/www/html/app/Services/EnableBankingService.php:239\nStack trace:\n#0 /var/www/html/app/Services/EnableBankingService.php(180): App\\Services\\EnableBankingService->request('GET', '/accounts/8cc3a...')\n#1 /var/www/html/app/Jobs/SyncBankAccountJob.php(53): App\\Services\\EnableBankingService->getAccountBalances('8cc3a325-7634-4...')\n#2 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/BoundMethod.php(36): App\\Jobs\\SyncBankAccountJob->handle(Object(App\\Services\\EnableBankingService))\n#3 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/Util.php(43): Illuminate\\Container\\BoundMethod::{closure:Illuminate\\Container\\BoundMethod::call():35}()\n#4 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/BoundMethod.php(96): Illuminate\\Container\\Util::unwrapIfClosure(Object(Closure))\n#5 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/BoundMethod.php(35): Illuminate\\Container\\BoundMethod::callBoundMethod(Object(Illuminate\\Foundation\\Application), Array, Object(Closure))\n#6 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/Container.php(799): Illuminate\\Container\\BoundMethod::call(Object(Illuminate\\Foundation\\Application), Array, Array, NULL)\n#7 /var/www/html/vendor/laravel/framework/src/Illuminate/Bus/Dispatcher.php(136): Illuminate\\Container\\Container->call(Array)\n#8 /var/www/html/vendor/laravel/framework/src/Illuminate/Pipeline/Pipeline.php(180): Illuminate\\Bus\\Dispatcher->{closure:Illuminate\\Bus\\Dispatcher::dispatchNow():133}(Object(App\\Jobs\\SyncBankAccountJob))\n#9 /var/www/html/vendor/laravel/framework/src/Illuminate/Pipeline/Pipeline.php(137): Illuminate\\Pipeline\\Pipeline->{closure:Illuminate\\Pipeline\\Pipeline::prepareDestination():178}(Object(App\\Jobs\\SyncBankAccountJob))\n#10 /var/www/html/vendor/laravel/framework/src/Illuminate/Bus/Dispatcher.php(140): Illuminate\\Pipeline\\Pipeline->then(Object(Closure))\n#11 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/CallQueuedHandler.php(153): Illuminate\\Bus\\Dispatcher->dispatchNow(Object(App\\Jobs\\SyncBankAccountJob), false)\n#12 /var/www/html/vendor/laravel/framework/src/Illuminate/Pipeline/Pipeline.php(180): Illuminate\\Queue\\CallQueuedHandler->{closure:Illuminate\\Queue\\CallQueuedHandler::dispatchThroughMiddleware():146}(Object(App\\Jobs\\SyncBankAccountJob))\n#13 /var/www/html/vendor/laravel/framework/src/Illuminate/Pipeline/Pipeline.php(137): Illuminate\\Pipeline\\Pipeline->{closure:Illuminate\\Pipeline\\Pipeline::prepareDestination():178}(Object(App\\Jobs\\SyncBankAccountJob))\n#14 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/CallQueuedHandler.php(146): Illuminate\\Pipeline\\Pipeline->then(Object(Closure))\n#15 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/CallQueuedHandler.php(84): Illuminate\\Queue\\CallQueuedHandler->dispatchThroughMiddleware(Object(Illuminate\\Queue\\Jobs\\RedisJob), Object(App\\Jobs\\SyncBankAccountJob))\n#16 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/Jobs/Job.php(102): Illuminate\\Queue\\CallQueuedHandler->call(Object(Illuminate\\Queue\\Jobs\\RedisJob), Array)\n#17 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/Worker.php(546): Illuminate\\Queue\\Jobs\\Job->fire()\n#18 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/Worker.php(492): Illuminate\\Queue\\Worker->process('redis', Object(Illuminate\\Queue\\Jobs\\RedisJob), Object(Illuminate\\Queue\\WorkerOptions))\n#19 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/Worker.php(238): Illuminate\\Queue\\Worker->runJob(Object(Illuminate\\Queue\\Jobs\\RedisJob), 'redis', Object(Illuminate\\Queue\\WorkerOptions))\n#20 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/Console/WorkCommand.php(149): Illuminate\\Queue\\Worker->daemon('redis', 'default', Object(Illuminate\\Queue\\WorkerOptions))\n#21 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/Console/WorkCommand.php(132): Illuminate\\Queue\\Console\\WorkCommand->runWorker('redis', 'default')\n#22 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/BoundMethod.php(36): Illuminate\\Queue\\Console\\WorkCommand->handle()\n#23 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/Util.php(43): Illuminate\\Container\\BoundMethod::{closure:Illuminate\\Container\\BoundMethod::call():35}()\n#24 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/BoundMethod.php(96): Illuminate\\Container\\Util::unwrapIfClosure(Object(Closure))\n#25 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/BoundMethod.php(35): Illuminate\\Container\\BoundMethod::callBoundMethod(Object(Illuminate\\Foundation\\Application), Array, Object(Closure))\n#26 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/Container.php(799): Illuminate\\Container\\BoundMethod::call(Object(Illuminate\\Foundation\\Application), Array, Array, NULL)\n#27 /var/www/html/vendor/laravel/framework/src/Illuminate/Console/Command.php(280): Illuminate\\Container\\Container->call(Array)\n#28 /var/www/html/vendor/symfony/console/Command/Command.php(291): Illuminate\\Console\\Command->execute(Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Illuminate\\Console\\OutputStyle))\n#29 /var/www/html/vendor/laravel/framework/src/Illuminate/Console/Command.php(249): Symfony\\Component\\Console\\Command\\Command->run(Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Illuminate\\Console\\OutputStyle))\n#30 /var/www/html/vendor/symfony/console/Application.php(1107): Illuminate\\Console\\Command->run(Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Symfony\\Component\\Console\\Output\\ConsoleOutput))\n#31 /var/www/html/vendor/symfony/console/Application.php(356): Symfony\\Component\\Console\\Application->doRunCommand(Object(Illuminate\\Queue\\Console\\WorkCommand), Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Symfony\\Component\\Console\\Output\\ConsoleOutput))\n#32 /var/www/html/vendor/symfony/console/Application.php(195): Symfony\\Component\\Console\\Application->doRun(Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Symfony\\Component\\Console\\Output\\ConsoleOutput))\n#33 /var/www/html/vendor/laravel/framework/src/Illuminate/Foundation/Console/Kernel.php(198): Symfony\\Component\\Console\\Application->run(Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Symfony\\Component\\Console\\Output\\ConsoleOutput))\n#34 /var/www/html/vendor/laravel/framework/src/Illuminate/Foundation/Application.php(1235): Illuminate\\Foundation\\Console\\Kernel->handle(Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Symfony\\Component\\Console\\Output\\ConsoleOutput))\n#35 /var/www/html/artisan(16): Illuminate\\Foundation\\Application->handleCommand(Object(Symfony\\Component\\Console\\Input\\ArgvInput))\n#36 {main}	2026-06-25 21:10:57
4	34b62789-a65f-4687-afba-f565e1514dd2	redis	default	{"uuid":"34b62789-a65f-4687-afba-f565e1514dd2","timeout":null,"maxExceptions":null,"id":"5qI9Otlg2R79hEUvPD4bnUE9PuEsffXu","displayName":"App\\\\Jobs\\\\SyncBankAccountJob","backoff":null,"job":"Illuminate\\\\Queue\\\\CallQueuedHandler@call","maxTries":null,"createdAt":1782507600,"failOnTimeout":false,"deleteWhenMissingModels":false,"retryUntil":null,"data":{"command":"O:27:\\"App\\\\Jobs\\\\SyncBankAccountJob\\":1:{s:10:\\"\\u0000*\\u0000account\\";O:45:\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\":5:{s:5:\\"class\\";s:22:\\"App\\\\Models\\\\BankAccount\\";s:2:\\"id\\";i:2;s:9:\\"relations\\";a:0:{}s:10:\\"connection\\";s:5:\\"pgsql\\";s:15:\\"collectionClass\\";N;}}","commandName":"App\\\\Jobs\\\\SyncBankAccountJob","batchId":null},"delay":null,"attempts":2}	Exception: Enable Banking API request failed with status 429: {"code":429,"message":"The access on the account has been exceeding the consented multiplicity per day.","detail":{"message":"The access on the account has been exceeding the consented multiplicity per day.","error_name":"RateLimitException","error_data":{}},"error":"ASPSP_RATE_LIMIT_EXCEEDED"} in /var/www/html/app/Services/EnableBankingService.php:239\nStack trace:\n#0 /var/www/html/app/Services/EnableBankingService.php(180): App\\Services\\EnableBankingService->request('GET', '/accounts/8cc3a...')\n#1 /var/www/html/app/Jobs/SyncBankAccountJob.php(53): App\\Services\\EnableBankingService->getAccountBalances('8cc3a325-7634-4...')\n#2 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/BoundMethod.php(36): App\\Jobs\\SyncBankAccountJob->handle(Object(App\\Services\\EnableBankingService))\n#3 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/Util.php(43): Illuminate\\Container\\BoundMethod::{closure:Illuminate\\Container\\BoundMethod::call():35}()\n#4 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/BoundMethod.php(96): Illuminate\\Container\\Util::unwrapIfClosure(Object(Closure))\n#5 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/BoundMethod.php(35): Illuminate\\Container\\BoundMethod::callBoundMethod(Object(Illuminate\\Foundation\\Application), Array, Object(Closure))\n#6 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/Container.php(799): Illuminate\\Container\\BoundMethod::call(Object(Illuminate\\Foundation\\Application), Array, Array, NULL)\n#7 /var/www/html/vendor/laravel/framework/src/Illuminate/Bus/Dispatcher.php(136): Illuminate\\Container\\Container->call(Array)\n#8 /var/www/html/vendor/laravel/framework/src/Illuminate/Pipeline/Pipeline.php(180): Illuminate\\Bus\\Dispatcher->{closure:Illuminate\\Bus\\Dispatcher::dispatchNow():133}(Object(App\\Jobs\\SyncBankAccountJob))\n#9 /var/www/html/vendor/laravel/framework/src/Illuminate/Pipeline/Pipeline.php(137): Illuminate\\Pipeline\\Pipeline->{closure:Illuminate\\Pipeline\\Pipeline::prepareDestination():178}(Object(App\\Jobs\\SyncBankAccountJob))\n#10 /var/www/html/vendor/laravel/framework/src/Illuminate/Bus/Dispatcher.php(140): Illuminate\\Pipeline\\Pipeline->then(Object(Closure))\n#11 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/CallQueuedHandler.php(153): Illuminate\\Bus\\Dispatcher->dispatchNow(Object(App\\Jobs\\SyncBankAccountJob), false)\n#12 /var/www/html/vendor/laravel/framework/src/Illuminate/Pipeline/Pipeline.php(180): Illuminate\\Queue\\CallQueuedHandler->{closure:Illuminate\\Queue\\CallQueuedHandler::dispatchThroughMiddleware():146}(Object(App\\Jobs\\SyncBankAccountJob))\n#13 /var/www/html/vendor/laravel/framework/src/Illuminate/Pipeline/Pipeline.php(137): Illuminate\\Pipeline\\Pipeline->{closure:Illuminate\\Pipeline\\Pipeline::prepareDestination():178}(Object(App\\Jobs\\SyncBankAccountJob))\n#14 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/CallQueuedHandler.php(146): Illuminate\\Pipeline\\Pipeline->then(Object(Closure))\n#15 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/CallQueuedHandler.php(84): Illuminate\\Queue\\CallQueuedHandler->dispatchThroughMiddleware(Object(Illuminate\\Queue\\Jobs\\RedisJob), Object(App\\Jobs\\SyncBankAccountJob))\n#16 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/Jobs/Job.php(102): Illuminate\\Queue\\CallQueuedHandler->call(Object(Illuminate\\Queue\\Jobs\\RedisJob), Array)\n#17 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/Worker.php(546): Illuminate\\Queue\\Jobs\\Job->fire()\n#18 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/Worker.php(492): Illuminate\\Queue\\Worker->process('redis', Object(Illuminate\\Queue\\Jobs\\RedisJob), Object(Illuminate\\Queue\\WorkerOptions))\n#19 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/Worker.php(238): Illuminate\\Queue\\Worker->runJob(Object(Illuminate\\Queue\\Jobs\\RedisJob), 'redis', Object(Illuminate\\Queue\\WorkerOptions))\n#20 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/Console/WorkCommand.php(149): Illuminate\\Queue\\Worker->daemon('redis', 'default', Object(Illuminate\\Queue\\WorkerOptions))\n#21 /var/www/html/vendor/laravel/framework/src/Illuminate/Queue/Console/WorkCommand.php(132): Illuminate\\Queue\\Console\\WorkCommand->runWorker('redis', 'default')\n#22 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/BoundMethod.php(36): Illuminate\\Queue\\Console\\WorkCommand->handle()\n#23 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/Util.php(43): Illuminate\\Container\\BoundMethod::{closure:Illuminate\\Container\\BoundMethod::call():35}()\n#24 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/BoundMethod.php(96): Illuminate\\Container\\Util::unwrapIfClosure(Object(Closure))\n#25 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/BoundMethod.php(35): Illuminate\\Container\\BoundMethod::callBoundMethod(Object(Illuminate\\Foundation\\Application), Array, Object(Closure))\n#26 /var/www/html/vendor/laravel/framework/src/Illuminate/Container/Container.php(799): Illuminate\\Container\\BoundMethod::call(Object(Illuminate\\Foundation\\Application), Array, Array, NULL)\n#27 /var/www/html/vendor/laravel/framework/src/Illuminate/Console/Command.php(280): Illuminate\\Container\\Container->call(Array)\n#28 /var/www/html/vendor/symfony/console/Command/Command.php(291): Illuminate\\Console\\Command->execute(Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Illuminate\\Console\\OutputStyle))\n#29 /var/www/html/vendor/laravel/framework/src/Illuminate/Console/Command.php(249): Symfony\\Component\\Console\\Command\\Command->run(Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Illuminate\\Console\\OutputStyle))\n#30 /var/www/html/vendor/symfony/console/Application.php(1107): Illuminate\\Console\\Command->run(Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Symfony\\Component\\Console\\Output\\ConsoleOutput))\n#31 /var/www/html/vendor/symfony/console/Application.php(356): Symfony\\Component\\Console\\Application->doRunCommand(Object(Illuminate\\Queue\\Console\\WorkCommand), Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Symfony\\Component\\Console\\Output\\ConsoleOutput))\n#32 /var/www/html/vendor/symfony/console/Application.php(195): Symfony\\Component\\Console\\Application->doRun(Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Symfony\\Component\\Console\\Output\\ConsoleOutput))\n#33 /var/www/html/vendor/laravel/framework/src/Illuminate/Foundation/Console/Kernel.php(198): Symfony\\Component\\Console\\Application->run(Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Symfony\\Component\\Console\\Output\\ConsoleOutput))\n#34 /var/www/html/vendor/laravel/framework/src/Illuminate/Foundation/Application.php(1235): Illuminate\\Foundation\\Console\\Kernel->handle(Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Symfony\\Component\\Console\\Output\\ConsoleOutput))\n#35 /var/www/html/artisan(16): Illuminate\\Foundation\\Application->handleCommand(Object(Symfony\\Component\\Console\\Input\\ArgvInput))\n#36 {main}	2026-06-26 21:00:30
\.


--
-- Data for Name: investment_transactions; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.investment_transactions (id, user_id, investment_id, type, units, price, fees, transacted_at, notes, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: investments; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.investments (id, user_id, name, ticker, type, units, avg_buy_price, currency, current_price, price_updated_at, created_at, updated_at, interest_rate) FROM stdin;
3	1	Nvidia XTB	NVDA	stock	0.690000	113.7400	EUR	169.0342	2026-06-28 16:32:31	2026-06-10 11:49:49	2026-06-28 16:32:31	\N
2	1	Nvidia Degiro	NVDA	stock	1.000000	178.0000	EUR	169.0342	2026-06-28 16:32:32	2026-06-10 11:46:55	2026-06-28 16:32:32	\N
1	1	Cardano	ADA	crypto	714.640000	0.7355	USD	0.1435	2026-06-28 16:32:32	2026-06-10 11:45:50	2026-06-28 16:32:32	\N
4	1	iShares Core S&P 500 UCITS ETF	SXR8.DE	etf	1.906000	606.6800	EUR	696.4200	2026-06-28 16:32:32	2026-06-24 11:24:57	2026-06-28 16:32:32	\N
\.


--
-- Data for Name: job_batches; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.job_batches (id, name, total_jobs, pending_jobs, failed_jobs, failed_job_ids, options, cancelled_at, created_at, finished_at) FROM stdin;
\.


--
-- Data for Name: jobs; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.jobs (id, queue, payload, attempts, reserved_at, available_at, created_at) FROM stdin;
\.


--
-- Data for Name: migrations; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.migrations (id, migration, batch) FROM stdin;
1	0001_01_01_000000_create_users_table	1
2	0001_01_01_000001_create_cache_table	1
3	0001_01_01_000002_create_jobs_table	1
4	2026_05_23_000001_create_categories_table	1
5	2026_05_23_000002_create_bank_accounts_table	1
6	2026_05_23_000003_create_transactions_table	1
7	2026_05_23_000004_create_category_rules_table	1
8	2026_05_23_000005_create_budgets_table	1
9	2026_05_23_000006_create_investments_table	1
10	2026_05_23_000007_create_investment_transactions_table	1
11	2026_05_23_000008_create_debts_table	1
12	2026_05_23_000009_create_nordigen_connections_table	1
13	2026_06_08_000001_add_debt_id_to_transactions_table	1
14	2026_06_08_000002_add_interest_rate_to_investments_table	1
15	2026_06_24_112442_add_type_and_manual_to_bank_accounts	2
16	2026_06_24_113554_add_interest_rate_to_bank_accounts	3
17	2026_06_24_114347_add_start_date_to_bank_accounts	4
\.


--
-- Data for Name: nordigen_connections; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.nordigen_connections (id, user_id, requisition_id, institution_id, institution_name, status, access_token, refresh_token, token_expires_at, linked_at, created_at, updated_at) FROM stdin;
1	1	state_6a294c9cb9e7c0.74334619	Revolut	Revolut	expired	eyJpdiI6IlJyWFZLM00zWkhPeit6cWczS3FxZkE9PSIsInZhbHVlIjoicHdab0pvY0JZc1ZrdWpWc0JZYXc5UT09IiwibWFjIjoiYmQ4MTExYjA4YWIwNzNhYjkwYzNmYzQ1NGE2N2IyYmMxN2RmOWNkNmNiNmM2NmM1Y2M4MzljNzI4MGI5MDIyNCIsInRhZyI6IiJ9	\N	2026-09-08 11:38:05	\N	2026-06-10 11:38:05	2026-06-10 11:38:50
2	1	state_6a294d03c7e761.72992691	Revolut	Revolut	linked	eyJpdiI6IlRaUWJKMEM3bkRLNGUxVDRyM0pPYlE9PSIsInZhbHVlIjoiOHU4ODBKbTlCQVJYNzc3TmNTVldFWVFFSTRVZGNXU1htbmorVDZhODFyVG8yT2lQTU01dTIwUlk0VENkY1NjcCIsIm1hYyI6IjE0MzQ5OTVkM2ViMDFmNjkwOTgwMDUzZDM4YWZjZDJkZGJkYzJhMTFkNmVmOTIzNTU2NmY3YWYwNjgwYWExYTAiLCJ0YWciOiIifQ==	\N	2026-09-08 11:39:48	2026-06-10 11:40:17	2026-06-10 11:39:48	2026-06-10 11:40:17
3	1	state_6a294d2b3288d8.35634688	Caixa Geral de Depósitos	Caixa Geral de Depósitos	pending	eyJpdiI6IitoNlhhUFNOWnVkOGVHZEt0RG9pWEE9PSIsInZhbHVlIjoiTFlxUmtRa3BFWGNsUUNGRGZvcEVXQT09IiwibWFjIjoiYzBmN2EzOTJjZmExMThkN2EyMjVhZDdkYzUyZDAyNzhjZTNmZjJhYTczZGFiMThjM2RiMTBjNWZjMjdiNDMwZiIsInRhZyI6IiJ9	\N	2026-09-08 11:40:28	\N	2026-06-10 11:40:28	2026-06-10 11:40:28
4	1	state_6a294d2d353855.28624574	Caixa Geral de Depósitos	Caixa Geral de Depósitos	linked	eyJpdiI6InBnVHdDTmV4SnVFTHljVFhwKy9UOEE9PSIsInZhbHVlIjoiSlhsdHZBaERVU3Nycmg1dEhWY0QzdmRtb2lxWEU1V25wdy92OGdJSnh4SFV5UmQ4aXZNVlUxQS9icVJkcUpxTiIsIm1hYyI6ImM0ZWYyYmZmYmNmMjdmZThkYTc3ZDJjNzY1NWY1MjEzZDYwNWQ1ZDAwMjQ1ZmZlZTk0OTM0M2M4ZTI4OGI0NTkiLCJ0YWciOiIifQ==	\N	2026-09-08 11:40:30	2026-06-10 11:41:31	2026-06-10 11:40:30	2026-06-10 11:41:31
\.


--
-- Data for Name: password_reset_tokens; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.password_reset_tokens (email, token, created_at) FROM stdin;
\.


--
-- Data for Name: sessions; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.sessions (id, user_id, ip_address, user_agent, payload, last_activity) FROM stdin;
\.


--
-- Data for Name: transactions; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.transactions (id, user_id, bank_account_id, category_id, nordigen_transaction_id, amount, currency, description, merchant_name, booked_at, type, is_reconciled, notes, created_at, updated_at, debt_id) FROM stdin;
26	1	2	17	1489	-223.99	EUR	TRF CXDOL	\N	2026-06-01	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:54:27	1
117	1	2	29	1541	-20.27	EUR	COMPRAS C.DEB WWW.AMA	\N	2026-06-27	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-27 13:00:07	2026-06-28 16:31:20	\N
114	1	2	26	1538	87.20	EUR	TRF INSTITUTO PARA O	\N	2026-06-25	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-25 05:51:03	2026-06-25 05:51:40	\N
108	1	2	29	1521	-47.99	EUR	COMPRAS C.DEB WWW.AMA	\N	2026-06-16	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-24 13:00:10	2026-06-24 15:30:31	\N
116	1	2	13	1540	-7.10	EUR	VIA VERDE	\N	2026-06-26	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-26 06:16:16	2026-06-28 16:32:15	\N
115	1	2	8	1539	-0.29	EUR	SUPERCOR BRAGA	\N	2026-06-25	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-26 05:32:11	2026-06-26 05:32:32	\N
119	1	2	3	1543	-20.00	EUR	SANTOS DA CUNHA 6	\N	2026-06-28	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-28 13:00:09	2026-06-28 16:30:49	\N
118	1	2	28	1542	10.00	EUR	TFI BRUNO ANDRE COSTA	\N	2026-06-27	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-27 21:00:15	2026-06-28 16:30:58	\N
103	1	2	5	1529	-14.50	EUR	FARMACIA DIAS	\N	2026-06-21	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-22 05:45:44	2026-06-24 11:26:30	\N
109	1	2	5	1519	1.40	EUR	DEVOL FARMACIA TRIUNF	\N	2026-06-15	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-24 13:00:10	2026-06-24 15:30:56	\N
97	1	2	5	1527	-25.90	EUR	MEGAFARMA	\N	2026-06-19	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-19 21:47:51	2026-06-24 11:26:33	\N
111	1	2	28	1515	48.00	EUR	TFI SOFIA CONCEICAO D	\N	2026-06-13	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-24 13:00:10	2026-06-24 15:31:08	\N
94	1	2	1	1524	-3.70	EUR	Trf Mbway 933XXX319	\N	2026-06-17	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-17 17:14:26	2026-06-24 11:27:14	\N
113	1	2	28	1504	12.00	EUR	TFI JOANA RITA SAMPAI	\N	2026-06-10	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-24 13:00:10	2026-06-24 15:34:05	\N
129	1	2	\N	1554	1086.00	EUR	TRF ABRUPLA SL SUCURS	\N	2026-07-03	income	f	Sincronizado automaticamente via Enable Banking Open Banking	2026-07-03 06:00:32	2026-07-03 06:00:32	\N
130	1	2	\N	1553	-1.23	EUR	HTTPS   HIPAY.COM	\N	2026-07-02	expense	f	Sincronizado automaticamente via Enable Banking Open Banking	2026-07-03 06:00:32	2026-07-03 06:00:32	\N
131	1	2	13	1555	-8.95	EUR	VIA VERDE	\N	2026-07-03	expense	f	Sincronizado automaticamente via Enable Banking Open Banking	2026-07-03 13:00:21	2026-07-03 13:00:21	\N
107	1	2	16	1537	27.50	EUR	TRF COMP SEGUROS ALLI	\N	2026-06-23	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-23 08:50:34	2026-06-24 11:49:05	\N
105	1	2	22	1536	673.26	EUR	TRF REEMBOLSOS   IRS	\N	2026-06-23	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-23 06:00:26	2026-06-24 11:25:49	\N
106	1	2	2	1535	-0.29	EUR	SUPERCOR BRAGA	\N	2026-06-22	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-23 06:00:26	2026-06-24 11:25:52	\N
102	1	2	13	1530	-7.10	EUR	VIA VERDE	\N	2026-06-22	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-22 05:45:44	2026-06-24 11:26:00	\N
100	1	2	13	1532	-1.60	EUR	VIA VERDE	\N	2026-06-22	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-22 05:45:44	2026-06-24 11:26:09	\N
99	1	2	5	1533	-10.75	EUR	COMPRAS C.DEB FARMACI	\N	2026-06-22	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-22 05:45:44	2026-06-24 11:26:13	\N
98	1	2	4	1534	-82.64	EUR	AMZNBUSINESS RE1JF9D	\N	2026-06-22	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-22 05:45:44	2026-06-24 11:26:21	\N
112	1	2	28	1505	-12.00	EUR	Trf Mbway 933XXX336	\N	2026-06-10	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-24 13:00:10	2026-06-24 15:35:11	\N
101	1	2	12	1531	-9.90	EUR	COMPRAS C.DEB BRAGA F	\N	2026-06-22	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-22 05:45:44	2026-06-24 21:00:20	\N
104	1	2	2	1528	-13.50	EUR	ESPACO A.C.M.	\N	2026-06-21	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-22 05:45:44	2026-06-24 21:00:20	\N
95	1	2	14	1526	-19.99	EUR	GUIMAR ES ESPA O SC	\N	2026-06-18	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-18 22:54:11	2026-06-24 21:00:20	\N
96	1	2	30	1525	-55.00	EUR	HOSP DIA GUIMARAES	\N	2026-06-18	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-18 22:54:11	2026-06-24 21:00:20	\N
93	1	2	1	1522	-8.95	EUR	CENTRO CHINA	\N	2026-06-16	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-17 05:51:15	2026-06-24 21:00:20	\N
110	1	2	5	1518	-1.40	EUR	FARMACIA TRIUNFO	\N	2026-06-15	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-24 13:00:10	2026-06-24 21:00:20	\N
92	1	2	1	1523	9.00	EUR	TRF MBWAY	\N	2026-06-16	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-17 05:51:15	2026-06-24 11:27:38	\N
15	1	2	28	1500	140.00	EUR	TRF MBWAY	\N	2026-06-09	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-24 21:00:20	\N
18	1	2	13	1497	-4.50	EUR	CAR WAL CRT DEB CRV S	\N	2026-06-06	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-24 21:00:20	\N
120	1	2	2	1544	-14.50	EUR	EUROBAR	\N	2026-06-28	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-28 21:00:09	2026-06-29 06:00:11	\N
122	1	2	30	1545	-55.00	EUR	HOSP DIA GUIMARAES	\N	2026-06-29	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-29 21:00:10	2026-06-29 23:13:16	\N
121	1	2	8	1546	-4.98	EUR	PINGO DOCE RIBA AVE	\N	2026-06-29	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-29 21:00:10	2026-06-29 23:13:22	\N
124	1	2	17	1547	-223.99	EUR	TRF CXDOL	\N	2026-07-01	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-07-01 05:45:54	2026-07-01 05:46:07	\N
123	1	2	16	1548	-289.65	EUR	TRF CXDOL	\N	2026-07-01	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-07-01 05:45:54	2026-07-01 05:46:21	\N
126	1	2	16	1549	27.50	EUR	TRF COMP SEGUROS ALLI	\N	2026-07-01	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-07-01 21:00:18	2026-07-01 21:56:05	\N
125	1	2	22	1550	-148.22	EUR	AG GEST TESOURARIA E	\N	2026-07-01	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-07-01 21:00:18	2026-07-01 21:56:15	\N
127	1	2	\N	1552	-15.57	EUR	Trf Mbway 912XXX552	\N	2026-07-02	expense	f	Sincronizado automaticamente via Enable Banking Open Banking	2026-07-02 13:00:15	2026-07-02 13:00:15	\N
128	1	2	30	1551	-45.00	EUR	HOSPITAL NARCISO FER	\N	2026-07-02	expense	f	Sincronizado automaticamente via Enable Banking Open Banking	2026-07-02 13:00:15	2026-07-02 13:00:15	\N
1	1	1	\N	6a11c46f-339b-aab6-b8e3-673ee03f2d67	-1000.00	EUR	To Poupança de Acesso Imediato	\N	2026-05-23	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:40:20	2026-06-10 11:41:52	\N
2	1	1	\N	6a11c450-d51e-a968-90ce-22f9b8dacb85	1000.00	EUR	TRF Caixadirecta Payment from Hugo Domingos Oliveira Lemos	HUGO DOMINGOS OLIVEIRA LEMOS	2026-05-23	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:40:20	2026-06-10 11:41:52	\N
3	1	1	\N	67a30d52-e974-a0a5-b89c-d3eae16c7898	-4.91	EUR	Exchanged to XRP	\N	2025-02-05	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:40:20	2026-06-10 11:41:52	\N
4	1	1	\N	67a30d2e-7240-a574-8b2c-50e72227b64d	0.86	EUR	Exchanged to EUR	\N	2025-02-05	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:40:20	2026-06-10 11:41:52	\N
5	1	1	\N	67a30d24-14f3-aae5-b529-f21e0e0409e7	0.94	EUR	Exchanged to EUR	\N	2025-02-05	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:40:20	2026-06-10 11:41:52	\N
6	1	1	\N	67a30d1b-b86b-a90c-bbf2-a3edcc07af74	1.34	EUR	Exchanged to EUR	\N	2025-02-05	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:40:20	2026-06-10 11:41:52	\N
7	1	1	\N	67a30d10-f9dc-a4d2-bbee-bce7d7ef6c94	1.38	EUR	Exchanged to EUR	\N	2025-02-05	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:40:20	2026-06-10 11:41:52	\N
8	1	1	\N	67a30d05-fced-ab47-aa06-0e65d77ee8e4	0.39	EUR	Exchanged to EUR	\N	2025-02-05	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:40:20	2026-06-10 11:41:52	\N
9	1	1	\N	679230e1-40fd-a69f-b615-aeb7d20f174a	0.00	EUR	Google Gpay Temp	Google Gpay Temp	2025-01-23	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:40:20	2026-06-10 11:41:52	\N
10	1	1	\N	67922f87-6bc1-ac59-a012-76ab7f07e044	0.00	EUR	Google *wallet Temp	Google *wallet Temp	2025-01-23	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:40:20	2026-06-10 11:41:52	\N
11	1	1	\N	66998bcb-f4f5-aab6-82a5-15f930f2a966	0.00	EUR	Google *temporary Hold	Google *temporary Hold	2024-07-18	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:40:20	2026-06-10 11:41:52	\N
12	1	1	\N	66998bab-bee9-ae10-9db3-75b1ac49cf53	0.00	EUR	Google *temporary Hold	Google *temporary Hold	2024-07-18	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:40:20	2026-06-10 11:41:52	\N
28	1	2	\N	1487	23.00	EUR	TFI JOANA RITA SAMPAI	\N	2026-05-30	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
29	1	2	\N	1486	26.00	EUR	TFI JOANA RITA SAMPAI	\N	2026-05-29	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
30	1	2	\N	1485	-25.99	EUR	Worldpay B V	\N	2026-05-29	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
31	1	2	\N	1484	-12.00	EUR	Trf Mbway 914XXX741	\N	2026-05-28	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
32	1	2	\N	1483	-8.90	EUR	COMPRAS C.DEB RA8 FAR	\N	2026-05-28	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
33	1	2	\N	1482	8.90	EUR	CR VCHER CRT DB RA8 F	\N	2026-05-28	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
34	1	2	\N	1481	-0.80	EUR	VIA VERDE	\N	2026-05-27	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
35	1	2	\N	1480	-1.23	EUR	HTTPS   HIPAY.COM	\N	2026-05-25	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
36	1	2	\N	1479	-0.99	EUR	TRF IMEDIATA INT OIC	\N	2026-05-25	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
37	1	2	\N	1478	-6.60	EUR	VIA VERDE	\N	2026-05-25	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
38	1	2	\N	1477	87.20	EUR	TRF INSTITUTO PARA O	\N	2026-05-25	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
39	1	2	\N	1476	30.00	EUR	TFI JOANA RITA SAMPAI	\N	2026-05-24	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
40	1	2	\N	1475	-74.98	EUR	COMPRA SPORT ZONE	\N	2026-05-24	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
41	1	2	\N	1474	-1000.00	EUR	TRF Hugo Domingos Oli	\N	2026-05-23	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
42	1	2	\N	1473	-20.50	EUR	COMPRA RESTAURANTE CH	\N	2026-05-23	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
43	1	2	\N	1472	-62.40	EUR	AMZNBUSINESS NO4DM7O	\N	2026-05-22	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
44	1	2	\N	1471	-20.94	EUR	COMPRA EUPAGO- INST P	\N	2026-05-20	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
45	1	2	\N	1470	-22.24	EUR	COMPRAS C.DEB WWW.AMA	\N	2026-05-19	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
46	1	2	\N	1469	-2.20	EUR	COMPRAS C.DEB PASTELA	\N	2026-05-18	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
47	1	2	\N	1468	-60.10	EUR	COMPRA VITORIA SPORT	\N	2026-05-16	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
48	1	2	\N	1467	-1.00	EUR	TRF MBWAY 939XXX571	\N	2026-05-15	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
49	1	2	\N	1466	3.24	EUR	DEVOLUCAO MEGAFARMA	\N	2026-05-12	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
50	1	2	\N	1465	-3.99	EUR	COMPRA APPLE.COM BILL	\N	2026-05-11	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
14	1	2	10	1501	-70.00	EUR	ATM Farmacia Gondar	\N	2026-06-09	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:52:49	\N
13	1	2	18	1502	-5.99	EUR	GUIMAR ES ESPA O SC	\N	2026-06-09	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:52:54	\N
16	1	2	24	1499	26.83	EUR	TFI Hugo Domingos Oli	\N	2026-06-08	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:53:02	\N
17	1	2	24	1498	-100.70	EUR	CAR WAL CRT DEB XTB.C	\N	2026-06-06	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:53:14	\N
21	1	2	13	1494	-7.75	EUR	VIA VERDE	\N	2026-06-05	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:53:24	\N
20	1	2	17	1495	-14.99	EUR	NORAUTO	\N	2026-06-05	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:53:33	\N
19	1	2	2	1496	-10.00	EUR	REGIUM MCDONALD S	\N	2026-06-05	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:53:38	\N
22	1	2	2	1493	-3.00	EUR	COMPRAS C.DEB PASTELA	\N	2026-06-04	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:53:44	\N
25	1	2	23	1490	1092.00	EUR	TRF ABRUPLA SL SUCURS	\N	2026-06-02	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:53:52	\N
24	1	2	29	1491	-39.88	EUR	COMPRAS C.DEB WWW.AMA	\N	2026-06-02	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:54:03	\N
27	1	2	2	1488	-9.00	EUR	CASA DE PASTO	\N	2026-06-01	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:54:20	\N
23	1	2	28	1492	3.00	EUR	TFI NUNO ANTONIO ARAU	\N	2026-06-02	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-24 15:37:38	\N
51	1	2	\N	1464	-25.10	EUR	COMPRA VITORIA SPORT	\N	2026-05-09	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
52	1	2	\N	1463	-100.70	EUR	CAR WAL CRT DEB XTB.C	\N	2026-05-09	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
53	1	2	\N	1462	-14.58	EUR	CAR WAL CRT DEB CRV T	\N	2026-05-09	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
54	1	2	\N	1461	-160.00	EUR	LEVANTAMENTO Farmacia	\N	2026-05-09	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
55	1	2	\N	1460	-5.02	EUR	COMPRA FARMACIA PEREI	\N	2026-05-08	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
56	1	2	\N	1459	-123.14	EUR	COMPRA AMZNBUSINESS N	\N	2026-05-08	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
57	1	2	\N	1458	-3.55	EUR	BX VALOR 03-TRANSACCO	\N	2026-05-07	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
58	1	2	\N	1457	-12.00	EUR	Trf Mbway 914XXX741	\N	2026-05-06	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
59	1	2	\N	1456	1.00	EUR	TFI JOSE EMANUEL GOME	\N	2026-05-06	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
60	1	2	\N	1455	-223.99	EUR	TRF CXDOL	\N	2026-05-05	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
61	1	2	\N	1454	1098.00	EUR	TRF ABRUPLA SL SUCURS	\N	2026-05-05	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
62	1	2	\N	1453	-3.24	EUR	COMPRA MEGAFARMA	\N	2026-05-04	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
63	1	2	\N	1452	1.00	EUR	TFI JOSE EMANUEL GOME	\N	2026-05-04	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
64	1	2	\N	1451	-3.55	EUR	BX VALOR 03-TRANSACCO	\N	2026-05-04	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
65	1	2	\N	1450	-15.85	EUR	COMPRA 2FB CHURRASCAR	\N	2026-05-01	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
66	1	2	\N	1449	-6.09	EUR	COMPRAS C.DEB WWW.AMA	\N	2026-04-29	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
67	1	2	\N	1448	6.28	EUR	DEVOL COMPRA PAYSHOP	\N	2026-04-28	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
68	1	2	\N	1447	-6.28	EUR	COMPRA PAYSHOP PORTUG	\N	2026-04-28	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:36	2026-06-10 11:41:52	\N
69	1	2	\N	1446	1.00	EUR	TFI JOSE EMANUEL GOME	\N	2026-04-28	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:37	2026-06-10 11:41:52	\N
70	1	2	\N	1445	-4.03	EUR	COMPRA SUPERPRIMAVERA	\N	2026-04-27	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:37	2026-06-10 11:41:52	\N
71	1	2	\N	1444	6.09	EUR	TFI NUNO ANTONIO ARAU	\N	2026-04-27	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:37	2026-06-10 11:41:52	\N
72	1	2	\N	1443	-22.42	EUR	COMPRAS C.DEB WWW.AMA	\N	2026-04-27	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 11:41:37	2026-06-10 11:41:52	\N
75	1	2	1	1503	-12.67	EUR	PINGO DOCE RIBA AVE	\N	2026-06-10	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-10 19:39:07	2026-06-24 11:29:16	\N
80	1	2	5	1509	-42.87	EUR	MEGAFARMA	\N	2026-06-11	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-12 06:00:27	2026-06-24 11:28:50	\N
77	1	2	17	1506	-6.72	EUR	COMPRAS C.DEB ATLANTE	\N	2026-06-11	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-11 06:00:39	2026-06-24 11:29:07	\N
81	1	2	5	1508	8.40	EUR	TFI SOFIA CONCEICAO D	\N	2026-06-11	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-12 06:00:27	2026-06-24 11:28:54	\N
79	1	2	8	1510	-1.78	EUR	MERCADONA	\N	2026-06-11	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-12 06:00:27	2026-06-24 11:29:00	\N
78	1	2	18	1511	-5.50	EUR	COMPRAS C.DEB PEPCO 2	\N	2026-06-12	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-12 06:00:27	2026-06-24 11:28:35	\N
82	1	2	5	1513	-28.04	EUR	FARMACIA PEREIRA	\N	2026-06-12	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-12 21:44:14	2026-06-24 11:28:31	\N
85	1	2	3	1514	-20.00	EUR	SANTOS DA CUNHA 6	\N	2026-06-13	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-14 06:00:29	2026-06-24 11:28:24	\N
83	1	2	5	1512	-3.24	EUR	MEGAFARMA	\N	2026-06-12	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-12 21:44:14	2026-06-24 11:28:27	\N
89	1	2	5	1520	3.24	EUR	DEVOLUCAO MEGAFARMA	\N	2026-06-15	income	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-16 05:40:55	2026-06-24 11:28:08	\N
87	1	2	3	1516	-12.69	EUR	COMPRAS C.DEB MPS ELL	\N	2026-06-15	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-15 06:00:12	2026-06-24 21:00:20	\N
86	1	2	13	1517	-2.60	EUR	VIA VERDE	\N	2026-06-15	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-15 06:00:12	2026-06-24 11:28:20	\N
76	1	2	1	1507	-138.01	EUR	AMZNBUSINESS NL1NP9L	\N	2026-06-11	expense	t	Sincronizado automaticamente via Enable Banking Open Banking	2026-06-11 06:00:39	2026-06-24 21:00:20	\N
\.


--
-- Data for Name: users; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.users (id, name, email, email_verified_at, password, remember_token, created_at, updated_at) FROM stdin;
1	Hugo	geral@hugolemos.pt	\N	$2y$12$TDt9bLABvzGv5gNttnfbMeiIV3.Ya.XOhlPKLpob.DeR6JxfNN176	0wUqyxOLLGxlMAXR3ahcxb3efHrA1eOpPvQNpXiI89gcWzZHofD4B1uzYdmI	2026-06-10 11:36:13	2026-06-10 11:36:13
\.


--
-- Name: bank_accounts_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.bank_accounts_id_seq', 4, true);


--
-- Name: budgets_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.budgets_id_seq', 1, false);


--
-- Name: categories_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.categories_id_seq', 30, true);


--
-- Name: category_rules_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.category_rules_id_seq', 3, true);


--
-- Name: debts_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.debts_id_seq', 1, true);


--
-- Name: failed_jobs_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.failed_jobs_id_seq', 4, true);


--
-- Name: investment_transactions_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.investment_transactions_id_seq', 1, false);


--
-- Name: investments_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.investments_id_seq', 4, true);


--
-- Name: jobs_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.jobs_id_seq', 1, false);


--
-- Name: migrations_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.migrations_id_seq', 17, true);


--
-- Name: nordigen_connections_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.nordigen_connections_id_seq', 4, true);


--
-- Name: transactions_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.transactions_id_seq', 131, true);


--
-- Name: users_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.users_id_seq', 1, true);


--
-- Name: bank_accounts bank_accounts_nordigen_account_id_unique; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.bank_accounts
    ADD CONSTRAINT bank_accounts_nordigen_account_id_unique UNIQUE (nordigen_account_id);


--
-- Name: bank_accounts bank_accounts_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.bank_accounts
    ADD CONSTRAINT bank_accounts_pkey PRIMARY KEY (id);


--
-- Name: budgets budgets_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.budgets
    ADD CONSTRAINT budgets_pkey PRIMARY KEY (id);


--
-- Name: cache_locks cache_locks_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.cache_locks
    ADD CONSTRAINT cache_locks_pkey PRIMARY KEY (key);


--
-- Name: cache cache_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.cache
    ADD CONSTRAINT cache_pkey PRIMARY KEY (key);


--
-- Name: categories categories_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.categories
    ADD CONSTRAINT categories_pkey PRIMARY KEY (id);


--
-- Name: category_rules category_rules_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.category_rules
    ADD CONSTRAINT category_rules_pkey PRIMARY KEY (id);


--
-- Name: debts debts_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.debts
    ADD CONSTRAINT debts_pkey PRIMARY KEY (id);


--
-- Name: failed_jobs failed_jobs_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.failed_jobs
    ADD CONSTRAINT failed_jobs_pkey PRIMARY KEY (id);


--
-- Name: failed_jobs failed_jobs_uuid_unique; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.failed_jobs
    ADD CONSTRAINT failed_jobs_uuid_unique UNIQUE (uuid);


--
-- Name: investment_transactions investment_transactions_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.investment_transactions
    ADD CONSTRAINT investment_transactions_pkey PRIMARY KEY (id);


--
-- Name: investments investments_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.investments
    ADD CONSTRAINT investments_pkey PRIMARY KEY (id);


--
-- Name: job_batches job_batches_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.job_batches
    ADD CONSTRAINT job_batches_pkey PRIMARY KEY (id);


--
-- Name: jobs jobs_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.jobs
    ADD CONSTRAINT jobs_pkey PRIMARY KEY (id);


--
-- Name: migrations migrations_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.migrations
    ADD CONSTRAINT migrations_pkey PRIMARY KEY (id);


--
-- Name: nordigen_connections nordigen_connections_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.nordigen_connections
    ADD CONSTRAINT nordigen_connections_pkey PRIMARY KEY (id);


--
-- Name: nordigen_connections nordigen_connections_requisition_id_unique; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.nordigen_connections
    ADD CONSTRAINT nordigen_connections_requisition_id_unique UNIQUE (requisition_id);


--
-- Name: password_reset_tokens password_reset_tokens_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.password_reset_tokens
    ADD CONSTRAINT password_reset_tokens_pkey PRIMARY KEY (email);


--
-- Name: sessions sessions_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.sessions
    ADD CONSTRAINT sessions_pkey PRIMARY KEY (id);


--
-- Name: transactions transactions_nordigen_transaction_id_unique; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.transactions
    ADD CONSTRAINT transactions_nordigen_transaction_id_unique UNIQUE (nordigen_transaction_id);


--
-- Name: transactions transactions_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.transactions
    ADD CONSTRAINT transactions_pkey PRIMARY KEY (id);


--
-- Name: users users_email_unique; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_email_unique UNIQUE (email);


--
-- Name: users users_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id);


--
-- Name: bank_accounts_user_id_index; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX bank_accounts_user_id_index ON public.bank_accounts USING btree (user_id);


--
-- Name: cache_expiration_index; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX cache_expiration_index ON public.cache USING btree (expiration);


--
-- Name: cache_locks_expiration_index; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX cache_locks_expiration_index ON public.cache_locks USING btree (expiration);


--
-- Name: category_rules_user_id_priority_index; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX category_rules_user_id_priority_index ON public.category_rules USING btree (user_id, priority);


--
-- Name: failed_jobs_connection_queue_failed_at_index; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX failed_jobs_connection_queue_failed_at_index ON public.failed_jobs USING btree (connection, queue, failed_at);


--
-- Name: jobs_queue_index; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX jobs_queue_index ON public.jobs USING btree (queue);


--
-- Name: sessions_last_activity_index; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX sessions_last_activity_index ON public.sessions USING btree (last_activity);


--
-- Name: sessions_user_id_index; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX sessions_user_id_index ON public.sessions USING btree (user_id);


--
-- Name: transactions_bank_account_id_index; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX transactions_bank_account_id_index ON public.transactions USING btree (bank_account_id);


--
-- Name: transactions_booked_at_index; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX transactions_booked_at_index ON public.transactions USING btree (booked_at);


--
-- Name: transactions_category_id_index; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX transactions_category_id_index ON public.transactions USING btree (category_id);


--
-- Name: transactions_user_id_index; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX transactions_user_id_index ON public.transactions USING btree (user_id);


--
-- Name: bank_accounts bank_accounts_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.bank_accounts
    ADD CONSTRAINT bank_accounts_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: budgets budgets_category_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.budgets
    ADD CONSTRAINT budgets_category_id_foreign FOREIGN KEY (category_id) REFERENCES public.categories(id) ON DELETE CASCADE;


--
-- Name: budgets budgets_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.budgets
    ADD CONSTRAINT budgets_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: categories categories_parent_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.categories
    ADD CONSTRAINT categories_parent_id_foreign FOREIGN KEY (parent_id) REFERENCES public.categories(id) ON DELETE SET NULL;


--
-- Name: categories categories_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.categories
    ADD CONSTRAINT categories_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: category_rules category_rules_category_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.category_rules
    ADD CONSTRAINT category_rules_category_id_foreign FOREIGN KEY (category_id) REFERENCES public.categories(id) ON DELETE CASCADE;


--
-- Name: category_rules category_rules_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.category_rules
    ADD CONSTRAINT category_rules_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: debts debts_bank_account_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.debts
    ADD CONSTRAINT debts_bank_account_id_foreign FOREIGN KEY (bank_account_id) REFERENCES public.bank_accounts(id) ON DELETE SET NULL;


--
-- Name: debts debts_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.debts
    ADD CONSTRAINT debts_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: investment_transactions investment_transactions_investment_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.investment_transactions
    ADD CONSTRAINT investment_transactions_investment_id_foreign FOREIGN KEY (investment_id) REFERENCES public.investments(id) ON DELETE CASCADE;


--
-- Name: investment_transactions investment_transactions_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.investment_transactions
    ADD CONSTRAINT investment_transactions_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: investments investments_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.investments
    ADD CONSTRAINT investments_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: nordigen_connections nordigen_connections_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.nordigen_connections
    ADD CONSTRAINT nordigen_connections_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: transactions transactions_bank_account_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.transactions
    ADD CONSTRAINT transactions_bank_account_id_foreign FOREIGN KEY (bank_account_id) REFERENCES public.bank_accounts(id) ON DELETE CASCADE;


--
-- Name: transactions transactions_category_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.transactions
    ADD CONSTRAINT transactions_category_id_foreign FOREIGN KEY (category_id) REFERENCES public.categories(id) ON DELETE SET NULL;


--
-- Name: transactions transactions_debt_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.transactions
    ADD CONSTRAINT transactions_debt_id_foreign FOREIGN KEY (debt_id) REFERENCES public.debts(id) ON DELETE SET NULL;


--
-- Name: transactions transactions_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.transactions
    ADD CONSTRAINT transactions_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- PostgreSQL database dump complete
--

\unrestrict Pkp1DUp21XpLV0hD0QryMrNqWIBdCZs4x4osgWP1Xnv9FOYP3AIrtX9I0nRoHzW

