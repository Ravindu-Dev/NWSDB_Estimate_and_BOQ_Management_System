# NWSDB Estimate and BOQ Management System

EstiBOQ is the Phase 01 estimate and BOQ application for the National Water Supply & Drainage Board. It supports the workflow from employee sign-in to project, draft estimate, bill, calculation, save and reopen.

## Implemented features

- Employee-number sign-in, optional contact email, active-account checks and mandatory temporary-password changes.
- Nine preset roles, scoped administration, custom roles, individual permission grants and effective-permission review.
- Employee creation, activation/deactivation, password reset and one-time first-administrator provisioning.
- Organizational units, project membership and read-only audit history.
- Project creation, editing and reopening, with creator membership saved transactionally.
- Draft estimates with server-allocated numbers per project and scoped parent binding.
- Bills with headings, measured items and lump sums; row ordering, removal and complete transactional saves.
- Exact calculations, bill and estimate totals, saved row-ID preservation and stale-save protection.
- NWSDB branding, responsive navigation, coordinated light/dark themes and a scrollable bill editor.

## Technology

Laravel 13, PHP 8.3 or newer, React 19, TypeScript, Inertia 3, Tailwind CSS 4, shadcn/ui, Lucide React and Vite+. SQLite is used locally. MySQL connection configuration and migrations are provided.

BCMath handles server calculations; BigInt handles browser previews. Testing uses PHPUnit and Node's built-in test runner. TypeScript, PHPStan/Larastan, Laravel Pint and Vite+ provide code checks.

## Requirements

- PHP 8.3+ with the Laravel-required extensions, BCMath, PDO SQLite and SQLite3. Enable PDO MySQL before switching databases.
- Composer 2, Node.js 24 with npm, and Git.
- MySQL is optional during SQLite development.

Do not commit the local .env, application key, database, employee accounts, sessions, uploads or generated files.

## Windows setup

Clone the repository and enter the project folder:

    git clone https://github.com/Ravindu-Dev/NWSDB_Estimate_and_BOQ_Management_System.git
    cd NWSDB_Estimate_and_BOQ_Management_System

From PowerShell, with PHP and Composer available:

    Copy-Item .env.example .env
    composer install
    npm ci
    if (!(Test-Path database/database.sqlite)) { New-Item -ItemType File database/database.sqlite }
    php artisan key:generate
    php artisan migrate
    php artisan db:seed --class=AuthorizationSeeder
    npm run build

Do not overwrite an existing .env or database when updating an installation. Keep the application key stable for existing encrypted two-factor/passkey data.

Start Laravel and the React development server together:

    npm run dev:all

Open http://127.0.0.1:8000. Port 5173 serves React development assets and hot reload. Keep the terminal running; Ctrl+C stops both servers. Stop any previous server using port 8000 first.

The Windows helper dev.ps1 prefers the separate PHP/Composer runtime in %LOCALAPPDATA%\EstiBOQ\tools when installed, and otherwise uses PHP and Composer from PATH. The optional ESTIBOQ_DEV_PORT environment variable changes the combined launcher's backend port.

Alternatively, use two terminals:

    php artisan serve --host=127.0.0.1 --port=8000

    npm run dev

Linux/macOS development uses the standard PHP/Composer commands and the separate npm development server; dev.ps1 and dev:all are Windows helpers.

## First administrator

Public registration and email recovery are disabled. For local development, create an employee through hidden temporary-password prompts:

    php artisan estiboq:create-test-user

Then provision the first administrator using that employee number, retaining any leading zeros:

    php artisan estiboq:bootstrap-admin YOUR_EMPLOYEE_NUMBER

The creation command works only in the local environment. Bootstrap operates on an existing active employee, creates no password, and refuses when an active administrator already exists. Production accounts require secure deployment provisioning. No known production passwords are seeded.

Sign in, complete any required password change, then create other employees through administration. Create an Engineering Assistant to prepare projects, estimates and bills. Assign readers through Project membership.

Existing local database records and credentials are intentionally absent from this repository; cloning creates a separate installation.

## Access rules

System Administrators manage their office and its descendants, without automatic access to project, estimate or bill contents. Project viewing requires permission, membership and the same office as the project. Estimate and bill permissions are additional checks. Cross-office oversight is not implicitly granted.

Preset roles retain fixed initial defaults; custom roles and direct grants are constrained by delegation authority. Direct-grant revocation preserves inherited permissions. Engineer/QS preparation exceptions remain unavailable pending explicit approval. Additional access to an administrator's own account requires another authorized administrator.

Administrative changes and audits are transactional, and the last active administrator in an affected office is protected. Password resets/deactivation revoke sessions and remembered sign-ins. Project, estimate and account deletion are not exposed.

## Bill calculations

Measured amounts equal quantity multiplied by rate. Initial rules round each positive measured line half-up to two decimals, then sum rounded lines. These precision and rounding rules follow the developer guide proposal and require Water Board confirmation.

Quantity/rate support 11 integer and 4 fractional digits; amounts support 16 integer and 2 fractional digits. Values are nonnegative, zero is valid, and missing inputs are rejected. Send decimals as strings; floating-point JSON values and exponent notation are rejected.

SQLite stores exact decimal values as text to avoid floating-point conversion. MySQL migrations use DECIMAL(15,4) and DECIMAL(18,2). Totals are derived instead of stored separately. Complete bill saves validate up to 500 rows, scope existing IDs to the bill and reject stale save versions.

The isolated sample fixture verifies 99,000.00 + 4 x 37,000.00 = 247,000.00, then 284,000.00 at quantity 5, and restores 247,000.00 at quantity 4. Samples are not inserted into ordinary bills.

## Verification

    php artisan test
    npm run test:boq
    npm run build
    composer ci:check

On the original Windows installation, PHP/Composer commands can also use the helper, for example:

    .\dev.ps1 php artisan test
    .\dev.ps1 composer ci:check

Latest local verification: 118 backend tests with 866 assertions, five exact-calculation preview tests, frontend build, TypeScript, PHP static analysis and formatting checks passed. GitHub Actions runs checks on pushes to main and on pull requests.

A visual browser walkthrough, MySQL execution and concurrent load testing remain unverified. Manual acceptance should cover a preparer, a reader, an unrelated employee and an administrator.

## MySQL migration

Create a dedicated database and user, enable PDO MySQL, and set the local environment:

    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=estiboq
    DB_USERNAME=your_database_user
    DB_PASSWORD=your_database_password

Then run:

    php artisan config:clear
    php artisan migrate

Migrations create the schema but do not transfer SQLite records. Back up and transfer required data separately, and verify constraints and financial calculations against MySQL before deployment. Never use migrate:fresh on data that must be retained.

## Phase 01 boundaries

Acceptance testing and policy confirmation remain necessary, including employee-number length, recovery policy, cross-office scope, rounding and Engineer/QS preparation exceptions.

Quantity takeoff, rate/resource catalogues, rate analysis, revision workflows, approval routes, taxes/contingencies, Excel/PDF publication and notifications remain outside Phase 01.

## Interface

Theme tokens and shared styling are in resources/css/app.css. The NWSDB logo is public/images/nwsdb-logo.png. Navigation is permission-aware; light/dark appearance preferences are retained. The vehicle management system supplied the existing board logo and visual reference.
