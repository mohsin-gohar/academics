# Friend Demo QA Checklist

Use this checklist while exploring the demo. For every item mark
**PASS / FAIL / BLOCKED** and add a short note. No credentials belong in this
file.

## Environment
- Demo URL: ______________________
- Browser + version: ______________________
- Screen size / device: ______________________
- Date: ______________________

## 1. Login and logout
- [ ] Login page loads without errors
- [ ] Wrong password is rejected with a generic error
- [ ] Super Admin can log in
- [ ] School Admin can log in
- [ ] Teacher can log in
- [ ] Student can log in
- [ ] Parent can log in
- [ ] Logout returns to the login page
- [ ] Back button after logout does not restore a private page

## 2. Dashboards
- [ ] Each of the five roles lands on its own dashboard
- [ ] Dashboard widgets/numbers render (no blank cards)
- [ ] No PHP warning/error text is visible
- [ ] DEMO banner is visible on every internal page

## 3. Navigation
- [ ] Sidebar opens/closes on desktop
- [ ] Sidebar toggle works on mobile width
- [ ] All visible menu links open a page (no 404/500)
- [ ] Active menu item is highlighted correctly
- [ ] Public site link opens the public page

## 4. Role-specific pages (spot-check)
- [ ] Super Admin: users, schools, subscriptions pages
- [ ] School Admin: school dashboard, students, fees, reports
- [ ] Teacher: tasks, courses, grades, attendance
- [ ] Student: own tasks, courses, grades, leave
- [ ] Parent: children, progress, leave

## 5. Access restrictions
- [ ] Teacher cannot open `/admin/users.php` (denied)
- [ ] Student cannot open `/admin/users.php` (denied)
- [ ] Parent cannot open `/admin/users.php` (denied)
- [ ] Parent cannot see another family's child data
- [ ] Settings changes are refused ("read-only in the demo environment")
- [ ] School management changes are refused in demo mode
- [ ] User deletion is refused in demo mode

## 6. CRUD with demo data
- [ ] Create a task / note / leave request
- [ ] Edit an existing demo record
- [ ] Search finds the new record
- [ ] Filter and pagination behave correctly
- [ ] Form validation shows clear errors for empty/invalid input
- [ ] Delete an item you created (not demo seed records)

## 7. Forms and validation
- [ ] Required fields are enforced
- [ ] Invalid e-mail / date / number input is rejected
- [ ] Error messages are readable and next to the field
- [ ] Successful save shows a confirmation message

## 8. Search, filter, pagination
- [ ] Search with a known name returns it
- [ ] Search with nonsense returns an empty state (not an error)
- [ ] Filter changes the list
- [ ] Page 2 of a long list loads

## 9. Responsive layout
Test at ~375 px (mobile), ~768 px (tablet), ~1280 px (desktop):
- [ ] No horizontal scrolling
- [ ] Tables remain usable
- [ ] Buttons/forms are not cut off
- [ ] Sidebar/navigation is usable at each width

## 10. Browser console and network
- [ ] No JavaScript errors in the console
- [ ] No failed network requests (404/500) except intentional checks
- [ ] No mixed-content warnings

## 11. Bug report template

```
Title:
Role:
Page / URL:
Steps to reproduce:
1.
2.
3.
Expected:
Actual:
Severity: blocker / major / minor / cosmetic
Screenshot or console error:
```

## Known limitations (not bugs)
- E-mail delivery is disabled in the demo.
- Settings, school management and user deletion are intentionally read-only.
- Fee "payments" are local database records; there is no real gateway.
- The demo covers the root PHP application, not the separate `laravel/` ERP.
