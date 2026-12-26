-- ==============================================================================
-- Lumora Multi-School SaaS — PostgreSQL 16 Least-Privilege Role Hardening
-- Enforces Principle of Least Privilege: Separation of DML, DDL, and Backup
-- ==============================================================================

-- 1. Create Dedicated Application Role (DML Only)
-- This role executes standard application queries: SELECT, INSERT, UPDATE, DELETE.
-- It strictly CANNOT DROP, ALTER, or TRUNCATE tables or schema objects.
DO $$
BEGIN
    IF NOT EXISTS (SELECT FROM pg_catalog.pg_roles WHERE rolname = 'lumora_app') THEN
        CREATE ROLE lumora_app WITH LOGIN ENCRYPTED PASSWORD 'CHANGE_IN_PRODUCTION_VAULT';
    END IF;
END $$;

-- 2. Create Dedicated Migration Role (DDL Only)
-- Used exclusively during CI/CD release deployment to apply schema migrations.
DO $$
BEGIN
    IF NOT EXISTS (SELECT FROM pg_catalog.pg_roles WHERE rolname = 'lumora_migrator') THEN
        CREATE ROLE lumora_migrator WITH LOGIN ENCRYPTED PASSWORD 'CHANGE_IN_PRODUCTION_VAULT';
    END IF;
END $$;

-- 3. Create Dedicated Backup Role (Read-Only)
-- Used exclusively by automated pg_dump backup scripts.
DO $$
BEGIN
    IF NOT EXISTS (SELECT FROM pg_catalog.pg_roles WHERE rolname = 'lumora_backup') THEN
        CREATE ROLE lumora_backup WITH LOGIN ENCRYPTED PASSWORD 'CHANGE_IN_PRODUCTION_VAULT';
    END IF;
END $$;

-- Revoke default public schema privileges
REVOKE ALL ON SCHEMA public FROM PUBLIC;
GRANT USAGE ON SCHEMA public TO lumora_app, lumora_migrator, lumora_backup;

-- Grant DML permissions to lumora_app
GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO lumora_app;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO lumora_app;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO lumora_app;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT USAGE, SELECT ON SEQUENCES TO lumora_app;

-- Grant DDL permissions to lumora_migrator
GRANT ALL PRIVILEGES ON SCHEMA public TO lumora_migrator;
GRANT ALL PRIVILEGES ON ALL TABLES IN SCHEMA public TO lumora_migrator;
GRANT ALL PRIVILEGES ON ALL SEQUENCES IN SCHEMA public TO lumora_migrator;

-- Grant Read-Only permissions to lumora_backup
GRANT SELECT ON ALL TABLES IN SCHEMA public TO lumora_backup;
GRANT SELECT ON ALL SEQUENCES IN SCHEMA public TO lumora_backup;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT SELECT ON TABLES TO lumora_backup;

-- Connection Limits to Prevent Connection Pool Exhaustion
ALTER ROLE lumora_app CONNECTION LIMIT 80;
ALTER ROLE lumora_backup CONNECTION LIMIT 3;
ALTER ROLE lumora_migrator CONNECTION LIMIT 5;

-- Session Timeouts to Prevent Runaway Queries and Locking
ALTER ROLE lumora_app SET statement_timeout = '30s';
ALTER ROLE lumora_app SET idle_in_transaction_session_timeout = '10s';
