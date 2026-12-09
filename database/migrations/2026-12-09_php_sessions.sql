-- Migrasi idempoten: tabel session PHP berbasis database (dibutuhkan di Vercel serverless).
BEGIN;

CREATE TABLE IF NOT EXISTS public.php_sessions (
    id         text PRIMARY KEY,
    data       text NOT NULL,
    expires_at timestamp without time zone NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_php_sessions_expires
    ON public.php_sessions USING btree (expires_at);

COMMIT;
