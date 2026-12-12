# ROLLBACK, DISASTER RECOVERY & INCIDENT RESPONSE PLAN

**Project:** Academics / EduSphere School Management Platform  
**Purpose:** Ensure rapid recovery and zero data loss in the event of deployment failure or server incident  

---

## 1. Rollback Trigger Criteria

Initiate immediate rollback if any of the following critical conditions occur during or immediately following deployment:

- Unhandled database connection errors (`PDOException`) on core pages.
- Data corruption or missing foreign key constraints.
- Complete failure of user authentication or multi-tenant session isolation.
- Security vulnerability disclosure or exposed `.env` file.

---

## 2. Emergency Code Rollback Procedure

If code changes break live functionality, revert code to the previously known stable Git commit:

```bash
# 1. Access server terminal via SSH
cd /home/username/academics_app

# 2. Revert working tree to stable commit SHA (e.g. 05f919d)
git reset --hard 05f919d

# 3. Verify clean state
git status
```

---

## 3. Emergency Database Restore Procedure

If database migrations failed or data corruption occurred, restore from pre-deployment backup:

### Option A: Via SSH CLI Terminal
```bash
# 1. Drop corrupted database
mysql -u cpaneluser_academics_usr -p'Your_Password' -e "DROP DATABASE cpaneluser_academics_db; CREATE DATABASE cpaneluser_academics_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 2. Import backup SQL dump
mysql -u cpaneluser_academics_usr -p'Your_Password' cpaneluser_academics_db < /backups/academics_pre_deploy_backup.sql
```

### Option B: Via cPanel phpMyAdmin
1. Open **phpMyAdmin** in cPanel.
2. Select database `cpaneluser_academics_db`.
3. Select all tables and click **With selected: Drop**.
4. Click **Import** tab, choose `/backups/academics_pre_deploy_backup.sql`, and click **Go**.

---

## 4. Disaster Recovery & Automated Backup Schedule

### Backup Policy
- **Automated Daily Database Backup:** Retention 30 days.
- **Automated Weekly File Backup:** Retention 60 days.

### Automated Backup Cron Job
Add daily backup cron job in cPanel running at 2:00 AM:
```bash
0 2 * * * mysqldump -u cpaneluser_academics_usr -p'Your_Password' cpaneluser_academics_db | gzip > /home/username/backups/academics_backup_$(date +\%Y\%m\%d).sql.gz
```

---

## 5. Post-Rollback Communication

Following a rollback:
1. Log incident in `storage/logs/error.log`.
2. Inspect stack trace in staging environment.
3. Fix root cause, re-run complete automated test suite (`php tests/run_tests.php`), and verify locally before attempting redeployment.
