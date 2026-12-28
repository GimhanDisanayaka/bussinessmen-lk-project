BUSSINESSMEN.LK - BUSINESS VERIFICATION MODULE

FILES
- verification.php: Business Owner submits BR number + supporting document.
- admin_verifications.php: Admin views all submissions.
- admin_activity.php: Admin views a paginated history of listing and verification decisions.
- review_verification.php: Admin approves/rejects.
- admin_verification_document.php: Secure admin-only document viewer.
- uploads/verification/.htaccess: blocks direct web execution/listing of uploaded files.

INSTALL
1. Extract this ZIP.
2. Copy the four PHP files into:
   C:\xampp\htdocs\bussinessmen_starter\bussinessmen\
3. Copy the uploads folder into the same project folder. Merge if prompted.
4. Ensure PHP file uploads are enabled in XAMPP (default is enabled).
5. Ensure the uploads/verification folder is writable by Apache.

DATABASE SETUP
- Select bussinessmen_db in phpMyAdmin and import database_migration.sql.
- The migration adds investor product preferences and administrator activity history without deleting application data.
- Verification review uses the existing status values: pending, reviewed (approved), and rejected.
- The app expects verification_submissions columns verification_id, user_id, br_number, document_path, verification_status, admin_id, admin_notes, submitted_at, reviewed_at.

DASHBOARD LINKS
Add these links to existing dashboards:
Owner dashboard: verification.php
Admin dashboard: admin_verifications.php

TEST
1. Login as a Business Owner and open:
   http://localhost/bussinessmen_starter/bussinessmen/verification.php
2. Submit a test BR number and a PDF/JPG/PNG document (max 5 MB).
3. Login as Admin and open:
   http://localhost/bussinessmen_starter/bussinessmen/admin_verifications.php
4. View document and approve/reject.
5. Owner can see latest status on verification.php.

SECURITY / SCOPE
- Allowed file types: PDF, JPG, PNG; maximum 5 MB.
- Random server-side filenames are used.
- Uploaded files are not directly browsable; admin-only PHP viewer serves them.
- The Verified badge is an internal platform status only, not government certification.
- This prototype does not validate a BR number against a government database.
- Before public deployment, add upload malware scanning and a formal privacy/retention policy; use shared rate limiting if the app is served from multiple workers.

SECURITY IMPROVEMENTS
- Login and registration POST forms use CSRF tokens.
- Verification and listing reviews record administrator decisions.
- Admins can inspect recent decisions from Activity History on the admin dashboard.
- Login attempts are limited per browser session.
- Session cookies use strict mode, HttpOnly, and SameSite=Lax.
- Password hashes are upgraded after a successful login when PHP's default changes.
