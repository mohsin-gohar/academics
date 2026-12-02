# POST-DEPLOYMENT SMOKE TEST & VERIFICATION PROTOCOL

**Project:** Academics / EduSphere School Management Platform  
**Purpose:** Verify live deployment health after code migration to production host  

---

## 1. Post-Deployment Verification Checklist

Execute these 10 manual and automated smoke tests immediately following live server deployment.

---

## 2. Test Execution Steps

### Test 1: Public Homepage & SSL Handshake
- **URL:** `https://yourdomain.com/`
- **Action:** Open in browser.
- **Expected Outcome:** HTTPS browser lock active (200 OK), landing page renders cleanly without missing styles, scripts, or images.

### Test 2: Custom Error Pages
- **Action 1:** Request invalid route: `https://yourdomain.com/nonexistent_page`
- **Expected Outcome:** Custom 404 page (`errors/404.php`) renders cleanly without exposing directory listing or PHP stack trace.
- **Action 2:** Request forbidden route: `https://yourdomain.com/.env`
- **Expected Outcome:** 403 Forbidden response.

### Test 3: Authentication & Login Rate Limiting
- **URL:** `https://yourdomain.com/auth/login.php`
- **Action:** Submit 5 invalid credentials sequentially.
- **Expected Outcome:** 6th login attempt is blocked with lockout notice ("Too many failed login attempts. Please wait 15 minutes.").

### Test 4: Super Admin Dashboard
- **Action:** Sign in with Super Admin credentials.
- **Expected Outcome:** Redirects to `/super-admin/dashboard.php`. Statistics and school directory render cleanly.

### Test 5: School Admin Dashboard & Settings
- **Action:** Sign in as School Admin.
- **Expected Outcome:** Redirects to `/school-admin/dashboard.php` or `/dashboard.php`. Active school name and metric badges display correctly.

### Test 6: Student CRUD & Number Generation
- **Action:** Navigate to **Students -> Add Student**. Submit new student form.
- **Expected Outcome:** Record creates successfully, auto-generating standard format student number (`STU-YYYY-XXXX`).

### Test 7: Fee Invoice & Payment Processing
- **Action:** Navigate to **Fees -> Create Invoice**. Submit tuition invoice for student. Then process partial or full payment.
- **Expected Outcome:** Payment records in database, invoice status updates (`unpaid` -> `paid`), receipt displays.

### Test 8: Expense Approval Workflow
- **Action:** Submit new pending expense request. Then approve as School Admin.
- **Expected Outcome:** Expense transitions from `pending` to `approved`. Re-clicking approve rejects double-approval.

### Test 9: Multi-Tenant Subdomain Resolution
- **URL:** `https://schoolcode.yourdomain.com/`
- **Expected Outcome:** Tenant resolved automatically via `includes/tenant.php`, displaying school branding, logo, and custom theme colors.

### Test 10: Error Log Cleanliness Check
- **File:** `storage/logs/error.log`
- **Action:** Inspect error log file on live server.
- **Expected Outcome:** Log file contains zero unhandled exceptions, database errors, or PHP notices.

---

## 3. Post-Test Verification Sign-Off

When all 10 smoke tests pass, declare the live production deployment verified and operational.
