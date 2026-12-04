CREATE TABLE companies (
    id          bigserial PRIMARY KEY,
    name        text NOT NULL,
    sector      text NOT NULL DEFAULT '',
    city        text NOT NULL DEFAULT '',
    postal_code text NOT NULL DEFAULT '',
    programs    text NOT NULL DEFAULT '',
    notes       text NOT NULL DEFAULT '',
    created_at  timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE contacts (
    id          bigserial PRIMARY KEY,
    company_id  bigint NOT NULL REFERENCES companies(id) ON DELETE CASCADE,
    full_name   text NOT NULL,
    role_title  text NOT NULL DEFAULT '',
    email       text NOT NULL DEFAULT '',
    phone       text NOT NULL DEFAULT '',
    is_primary  boolean NOT NULL DEFAULT false,
    created_at  timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE users (
    id            bigserial PRIMARY KEY,
    email         text NOT NULL UNIQUE,
    full_name     text NOT NULL,
    role          text NOT NULL CHECK (role IN ('relations', 'teacher', 'direction')),
    password_hash text NOT NULL,
    created_at    timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE interactions (
    id            bigserial PRIMARY KEY,
    company_id    bigint NOT NULL REFERENCES companies(id) ON DELETE CASCADE,
    user_id       bigint REFERENCES users(id) ON DELETE SET NULL,
    kind          text NOT NULL CHECK (kind IN ('call', 'email', 'visit', 'note', 'tax')),
    occurred_on   date NOT NULL DEFAULT CURRENT_DATE,
    summary       text NOT NULL,
    next_action   text NOT NULL DEFAULT '',
    next_due_on   date,
    created_at    timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE hosted_students (
    id               bigserial PRIMARY KEY,
    company_id       bigint NOT NULL REFERENCES companies(id) ON DELETE CASCADE,
    student_initials text NOT NULL,
    program          text NOT NULL,
    contract_type    text NOT NULL CHECK (contract_type IN ('apprenticeship', 'internship')),
    started_on       date NOT NULL,
    created_at       timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE tax_payments (
    id          bigserial PRIMARY KEY,
    company_id  bigint NOT NULL REFERENCES companies(id) ON DELETE CASCADE,
    year        integer NOT NULL,
    amount_eur  numeric(10, 2) NOT NULL CHECK (amount_eur >= 0),
    paid_on     date NOT NULL DEFAULT CURRENT_DATE,
    notes       text NOT NULL DEFAULT '',
    UNIQUE (company_id, year)
);

CREATE TABLE offers (
    id            bigserial PRIMARY KEY,
    company_id    bigint NOT NULL REFERENCES companies(id) ON DELETE CASCADE,
    title         text NOT NULL,
    program       text NOT NULL,
    contract_type text NOT NULL CHECK (contract_type IN ('apprenticeship', 'internship')),
    description   text NOT NULL DEFAULT '',
    received_on   date NOT NULL DEFAULT CURRENT_DATE,
    status        text NOT NULL DEFAULT 'open' CHECK (status IN ('open', 'filled', 'closed')),
    created_at    timestamptz NOT NULL DEFAULT now()
);
