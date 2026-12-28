# Deployment notes

This project is a PHP and MySQL application. GitHub Pages cannot run the PHP endpoints, so the repository is prepared for a PHP container host with a MySQL service.

## Runtime configuration

The Dockerfile serves the application with Apache and installs the PDO MySQL and `mbstring` extensions. Configure these variables in the host's private service settings:

- `MYSQLHOST`
- `MYSQLPORT`
- `MYSQLDATABASE`
- `MYSQLUSER`
- `MYSQLPASSWORD`

The same project still uses the local XAMPP defaults when these variables are absent.

## Database setup still required

`database_migration.sql` is an incremental migration and does not contain the original application schema. Before the hosted app can support registration, listings, or matching, export a schema-only SQL dump from the local database and import it into the hosted MySQL database. Do not include local user rows or uploaded verification files in the public repository.

## Uploaded verification documents

Uploaded documents are deliberately excluded from Git. Attach persistent private storage at `uploads/verification` on the host before enabling document submissions, and keep the existing `.htaccess` protection in place.
