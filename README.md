# TAR UMT Lost and Found Management System (TULFMS)

This project was developed for BMIT3173 Integrative Programming, Session 202609. TULFMS is an integrated web application for managing lost and found items within the TAR UMT university environment. It brings together user accounts, lost reports, found items, matching, unclaimed items, ownership claims, handovers, and in-app notifications.

## Group Members and Assigned Modules

Lim Zhan Li is responsible for User Management and Notification Management. These modules support Student registration, login and logout, profile management, password changes and recovery, and Administrator account management. Notification features include the Notification Centre, notification history, read and unread status management, Administrator notification monitoring, maintenance announcements, and an authenticated notification API. The main source files are located in the `zhanli/` folder.

Yang Ji Yuan is responsible for Lost Item Reporting Management. This module supports lost report submission, browsing, editing, withdrawal, report history, and a Lost Reports API. Its source files and database schema are located in the `jiyuan/` folder.

Ng Shao Wei is responsible for Found Item Management, Matching, and Unclaimed Item Management. These modules support found-item records, potential item matches, and unclaimed-item lifecycle operations. Their main source files are located in the `shaowei/` folder.

Liew Zheng Hao is responsible for Ownership Claim Verification and Handover Management. These modules support claim submission and review, evidence handling, collection arrangements, and handover records. Their source files, database schema, and supporting documentation are located in the `zhenhao/` folder.

## Project Structure and Integration

The integrated project combines the four members' modules through shared application support and HTTP API integrations. The `shared/` folder contains shared configuration loading, identity integration, HTTP clients, and the TEAM application bootstrap and routes. The `public/` folder contains web entry points and public assets, while `front_end/` contains shared frontend pages and assets. Focused integration checks are located in `tests/`, and development and notification-scanning scripts are located in `scripts/`.

## Database SQL Scripts

The Lost Reporting schema is provided in `jiyuan/database/schema.sql`. User Management, Notification Management, Activity Logs, System Settings, password recovery, and session-version migrations are located in `zhanli/database/migrations/`. The baseline Claim and Handover schema is provided in `zhenhao/database/schema.sql`. Additional TEAM/CLAIM identity mapping and found-item detail tables are defined in `shared/found-schema.sql`.

Review each script's target database and dependencies before applying SQL. The bundled Claim schema includes `CREATE DATABASE`, `USE`, and `DROP TABLE` statements, so importing it into an existing installation can remove data. Use a reviewed installation procedure for a new empty database and additive migrations for an existing installation. Keep real user data, uploaded evidence, and database backups outside the repository.

## Technology and Local Configuration

The project uses PHP, MySQL, Eloquent ORM, Composer, HTML, CSS, and JavaScript. PHP dependency declarations and locked versions are recorded in `composer.json` and `composer.lock`. Install the locked dependencies with `composer install` and check the active PHP environment with `composer check-platform-reqs`.

Use `.env.example` as the template for private local configuration. Configure database connections and server-side API credentials for the intended environment. The Windows development launcher is `scripts/start_local_apache.ps1`. Review its Laragon paths before use because they are specific to the development machine.

Keep actual environment files, local configuration, passwords, API keys, email credentials, access tokens, logs, and runtime data outside Git tracking. Review both the current files and commit history for sensitive information before submission.
