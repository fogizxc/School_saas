-- ==============================================================================
-- Inspired Academy (Lumora Multi-School SaaS) — PostgreSQL Role Hardening
-- Least-Privilege Architecture (Section 7.3)
-- ==============================================================================

-- 1. Create Dedicated Application User (DML Only)
DO $$
BEGIN
    IF NOT EXISTS (SELECT FROM pg_catalog.pg_roles WHERE rolname = 'lumora_app_user') THEN
        CREATE ROLE lumora_app_user WITH LOGIN PASSWORD 'staging_secure_password_123' NOSUPERUSER NOCREATEDB NOCREATEROLE;
    END IF;
END $$;

-- 2. Create Dedicated Migration User (DDL Access)
DO $$
BEGIN
    IF NOT EXISTS (SELECT FROM pg_catalog.pg_roles WHERE rolname = 'lumora_migration_user') THEN
        CREATE ROLE lumora_migration_user WITH LOGIN PASSWORD 'migration_secure_password_456' NOSUPERUSER CREATEDB NOCREATEROLE;
    END IF;
END $$;

-- 3. Create Dedicated Backup User (Read-Only)
DO $$
BEGIN
    IF NOT EXISTS (SELECT FROM pg_catalog.pg_roles WHERE rolname = 'lumora_backup_user') THEN
        CREATE ROLE lumora_backup_user WITH LOGIN PASSWORD 'backup_secure_password_789' NOSUPERUSER NOCREATEDB NOCREATEROLE;
    END IF;
END $$;

-- 4. Establish Default Schema Privileges
GRANT CONNECT ON DATABASE lumora_staging TO lumora_app_user, lumora_migration_user, lumora_backup_user;

-- Application User Grants (Strictly DML, No DDL)
GRANT USAGE ON SCHEMA public TO lumora_app_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO lumora_app_user;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO lumora_app_user;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO lumora_app_user;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT USAGE, SELECT ON SEQUENCES TO lumora_app_user;

-- Migration User Grants (Full DDL inside public schema)
GRANT ALL PRIVILEGES ON SCHEMA public TO lumora_migration_user;
GRANT ALL PRIVILEGES ON ALL TABLES IN SCHEMA public TO lumora_migration_user;
GRANT ALL PRIVILEGES ON ALL SEQUENCES IN SCHEMA public TO lumora_migration_user;

-- Backup User Grants (Read-Only for pg_dump and replication)
GRANT USAGE ON SCHEMA public TO lumora_backup_user;
GRANT SELECT ON ALL TABLES IN SCHEMA public TO lumora_backup_user;
GRANT SELECT ON ALL SEQUENCES IN SCHEMA public TO lumora_backup_user;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT SELECT ON TABLES TO lumora_backup_user;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT SELECT ON SEQUENCES TO lumora_backup_user;
