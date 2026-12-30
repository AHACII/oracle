SET DEFINE ON
SET VERIFY OFF
SET ECHO ON
SET SERVEROUTPUT ON
WHENEVER SQLERROR EXIT SQL.SQLCODE

PROMPT === Checking administrator connection ===
DECLARE
  v_is_dba VARCHAR2(5) := SYS_CONTEXT('USERENV', 'ISDBA');
  v_container VARCHAR2(128) := SYS_CONTEXT('USERENV', 'CON_NAME');
BEGIN
  IF v_is_dba <> 'TRUE' OR v_container NOT IN ('CDB$ROOT', 'XEPDB1') THEN
    RAISE_APPLICATION_ERROR(-20001,
      'Connect as SYS with Role=SYSDBA to service XE or XEPDB1, then run this file with F5.');
  END IF;
END;
/

DECLARE
  v_container VARCHAR2(128) := SYS_CONTEXT('USERENV', 'CON_NAME');
BEGIN
  IF v_container = 'CDB$ROOT' THEN
    EXECUTE IMMEDIATE 'ALTER SESSION SET CONTAINER = XEPDB1';
  END IF;
END;
/

PROMPT Enter the current password for existing accounts; it is not changed.
PROMPT A password is used only if its account is missing (12+ letters, digits, or underscores).
ACCEPT pwd_admin CHAR HIDE PROMPT 'Password for a missing LE_GOURMET_ADMIN account: '
ACCEPT pwd_lecture CHAR HIDE PROMPT 'Password for a missing GOURMET_LECTURE account: '
ACCEPT pwd_vente CHAR HIDE PROMPT 'Password for a missing GOURMET_VENTE account: '
ACCEPT pwd_gestion CHAR HIDE PROMPT 'Password for a missing GOURMET_GESTION account: '

PROMPT === Ensuring owner, app users and roles exist ===
DECLARE
  FUNCTION user_exists(p_name VARCHAR2) RETURN BOOLEAN IS
    v_count PLS_INTEGER;
  BEGIN
    SELECT COUNT(*) INTO v_count FROM DBA_USERS WHERE USERNAME = p_name;
    RETURN v_count > 0;
  END;

  FUNCTION role_exists(p_name VARCHAR2) RETURN BOOLEAN IS
    v_count PLS_INTEGER;
  BEGIN
    SELECT COUNT(*) INTO v_count FROM DBA_ROLES WHERE ROLE = p_name;
    RETURN v_count > 0;
  END;

  PROCEDURE ensure_user(p_name VARCHAR2, p_password VARCHAR2) IS
  BEGIN
    IF role_exists(p_name) THEN
      RAISE_APPLICATION_ERROR(-20010,
        'Expected user ' || p_name || ' conflicts with an existing role of the same name.');
    END IF;
    IF NOT user_exists(p_name) THEN
      IF LENGTH(p_password) < 12 OR NOT REGEXP_LIKE(p_password, '^[A-Za-z0-9_]+$') THEN
        RAISE_APPLICATION_ERROR(-20012,
          'For a missing account, use a password of at least 12 letters, digits, or underscores.');
      END IF;
      EXECUTE IMMEDIATE 'CREATE USER ' || p_name || ' IDENTIFIED BY "' || p_password ||
        '" DEFAULT TABLESPACE USERS TEMPORARY TABLESPACE TEMP';
      DBMS_OUTPUT.PUT_LINE('Created user ' || p_name);
    ELSE
      DBMS_OUTPUT.PUT_LINE('Kept existing user ' || p_name);
    END IF;
  END;

  PROCEDURE ensure_role(p_name VARCHAR2) IS
  BEGIN
    IF user_exists(p_name) THEN
      RAISE_APPLICATION_ERROR(-20011,
        'Expected role ' || p_name || ' conflicts with an existing user of the same name.');
    END IF;
    IF NOT role_exists(p_name) THEN
      EXECUTE IMMEDIATE 'CREATE ROLE ' || p_name;
      DBMS_OUTPUT.PUT_LINE('Created role ' || p_name);
    ELSE
      DBMS_OUTPUT.PUT_LINE('Kept existing role ' || p_name);
    END IF;
  END;
BEGIN
  ensure_role('R_GOURMET_LECTURE');
  ensure_role('R_GOURMET_VENTE');
  ensure_role('R_GOURMET_GESTION');

  ensure_user('LE_GOURMET_ADMIN', '&pwd_admin');
  ensure_user('GOURMET_LECTURE', '&pwd_lecture');
  ensure_user('GOURMET_VENTE', '&pwd_vente');
  ensure_user('GOURMET_GESTION', '&pwd_gestion');
END;
/

DECLARE
  PROCEDURE ensure_sys_priv(p_privilege VARCHAR2, p_grantee VARCHAR2) IS
    v_count PLS_INTEGER;
  BEGIN
    SELECT COUNT(*) INTO v_count
    FROM DBA_SYS_PRIVS
    WHERE GRANTEE = p_grantee AND PRIVILEGE = p_privilege;
    IF v_count = 0 THEN
      EXECUTE IMMEDIATE 'GRANT ' || p_privilege || ' TO ' || p_grantee;
    END IF;
  END;

  PROCEDURE ensure_role_grant(p_role VARCHAR2, p_grantee VARCHAR2) IS
    v_count PLS_INTEGER;
  BEGIN
    SELECT COUNT(*) INTO v_count
    FROM DBA_ROLE_PRIVS
    WHERE GRANTED_ROLE = p_role AND GRANTEE = p_grantee;
    IF v_count = 0 THEN
      EXECUTE IMMEDIATE 'GRANT ' || p_role || ' TO ' || p_grantee;
    END IF;
  END;
BEGIN
  ensure_sys_priv('CREATE SESSION', 'LE_GOURMET_ADMIN');
  ensure_sys_priv('CREATE TABLE', 'LE_GOURMET_ADMIN');
  ensure_sys_priv('CREATE SEQUENCE', 'LE_GOURMET_ADMIN');
  ensure_sys_priv('CREATE PROCEDURE', 'LE_GOURMET_ADMIN');
  ensure_sys_priv('CREATE TRIGGER', 'LE_GOURMET_ADMIN');
  ensure_sys_priv('CREATE SESSION', 'GOURMET_LECTURE');
  ensure_sys_priv('CREATE SESSION', 'GOURMET_VENTE');
  ensure_sys_priv('CREATE SESSION', 'GOURMET_GESTION');
  ensure_role_grant('R_GOURMET_LECTURE', 'GOURMET_LECTURE');
  ensure_role_grant('R_GOURMET_VENTE', 'GOURMET_VENTE');
  ensure_role_grant('R_GOURMET_GESTION', 'GOURMET_GESTION');
  ensure_role_grant('R_GOURMET_LECTURE', 'R_GOURMET_VENTE');
  ensure_role_grant('R_GOURMET_LECTURE', 'R_GOURMET_GESTION');
END;
/

ALTER USER LE_GOURMET_ADMIN QUOTA UNLIMITED ON USERS;

PROMPT === Connect to schema owner ===
CONNECT LE_GOURMET_ADMIN@//127.0.0.1:1521/XEPDB1

PROMPT === Detecting whether schema needs installation ===
COLUMN next_script NEW_VALUE next_script NOPRINT
SELECT CASE
         WHEN COUNT(*) = 0 THEN 'RESUME_EXISTING_SCHEMA.sql'
         ELSE 'SCHEMA_ALREADY_PRESENT.sql'
       END AS next_script
FROM USER_OBJECTS;
@@&next_script

UNDEFINE pwd_admin pwd_lecture pwd_vente pwd_gestion next_script
