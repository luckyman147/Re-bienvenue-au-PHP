-- Students who still need a company (initials only).
CREATE TABLE seeking_students (
    id            bigserial PRIMARY KEY,
    initials      text NOT NULL,
    program       text NOT NULL,
    commute_note  text,
    status        text NOT NULL DEFAULT 'seeking'
                  CHECK (status IN ('seeking', 'interview', 'signed')),
    updated_on    date NOT NULL DEFAULT CURRENT_DATE
);

-- A student proposed to a company for an offer.
CREATE TABLE offer_proposals (
    id           bigserial PRIMARY KEY,
    offer_id     bigint NOT NULL REFERENCES offers(id) ON DELETE CASCADE,
    student_id   bigint NOT NULL REFERENCES seeking_students(id) ON DELETE CASCADE,
    proposed_on  date NOT NULL DEFAULT CURRENT_DATE,
    outcome      text NOT NULL DEFAULT 'pending'
                 CHECK (outcome IN ('pending', 'accepted', 'declined')),
    UNIQUE (offer_id, student_id)
);

-- End of hosting, so the 12-month strip can show "student present".
ALTER TABLE hosted_students ADD COLUMN ended_on date;

-- Contact details needed to reply to a public offer.
ALTER TABLE offers
    ADD COLUMN contact_name  text,
    ADD COLUMN contact_email text,
    ADD COLUMN company_name_submitted text;

-- Public submissions may come from an unknown company: company_id becomes optional.
ALTER TABLE offers ALTER COLUMN company_id DROP NOT NULL;

-- Tax campaigns. impact_text is written by the school, never invented by the app.
CREATE TABLE tax_campaigns (
    id            bigserial PRIMARY KEY,
    year          integer NOT NULL,
    scheduled_on  date NOT NULL,
    impact_text   text NOT NULL DEFAULT '',
    approved_by   bigint REFERENCES users(id),
    created_at    timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE tax_campaign_recipients (
    campaign_id  bigint NOT NULL REFERENCES tax_campaigns(id) ON DELETE CASCADE,
    company_id   bigint NOT NULL REFERENCES companies(id) ON DELETE CASCADE,
    sent_on      date,
    PRIMARY KEY (campaign_id, company_id)
);

-- Login throttling and public form rate limiting.
CREATE TABLE login_attempts (
    id            bigserial PRIMARY KEY,
    ip            inet NOT NULL,
    scope         text NOT NULL DEFAULT 'login',
    attempted_at  timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX login_attempts_ip_time_idx ON login_attempts (ip, scope, attempted_at DESC);

GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO schuman_app;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO schuman_app;
