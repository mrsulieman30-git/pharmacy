# Hospital Management System

This repository contains a full hospital management system built with Laravel, Inertia, Vue 3, and Tailwind CSS. It is designed to support day-to-day hospital and clinic operations across clinical care, diagnostics, pharmacy, admissions, billing, reporting, and patient communication.

## What The System Does

The system helps a healthcare facility manage the complete patient journey:

- Register and maintain patient records
- Book, approve, and track appointments
- Capture vitals and clinical notes
- Place doctor orders for labs, radiology, pharmacy, and inpatient care
- Manage laboratory workflows from request to result verification
- Run inpatient admission, bed allocation, nursing, medication, and discharge workflows
- Handle pharmacy dispensing, stock control, and direct sales
- Create bills, accept payments, apply discounts, and print invoices
- Support emergency department triage and patient management
- Manage blood bank, radiology, and operating theatre workflows
- Give patients access to a self-service portal for appointments, bills, results, prescriptions, and messaging
- Provide internal staff chat, alerts, audit trails, analytics, and AI-assisted workflows

## Main Functional Areas

### 1. Patient Administration

- Patient registration and duplicate checking
- Patient search and profile history
- Insurance information management
- Invoice history and abnormal result summaries
- Patient status tracking, including deceased marking

### 2. Outpatient And Clinic Workflows

- Appointment booking and approval
- Reception appointment requests
- Consultation pages for doctors
- Vitals capture linked to appointments or directly to a patient
- Unified order entry for services, labs, medication, and procedures

### 3. Laboratory

- Lab request creation and queue handling
- Result entry, bulk result entry, and verification
- Offline collection support
- Analyzer mapping and lab device integration
- Patient and staff queue displays
- Cumulative reports and lab history review
- External lab partner portal support

### 4. Inpatient Department (IPD) And Nursing

- Admission and discharge workflows
- Bed and ward management
- Bed transfer handling
- Nursing notes and shift handovers
- Medication administration and MAR workflows
- Care plans and patient cockpit dashboards
- Discharge summary printing

### 5. Pharmacy

- Pharmacy dashboard and dispensing workflows
- Pharmacy billing and payment capture
- Inventory and batch management
- Point of sale and direct sale support
- Return handling

### 6. Billing, Finance, And Insurance

- Bill generation from clinical activity
- Payment recording and bulk payment support
- Discount handling
- Printable invoices and reports
- Insurance provider, policy, contract, and claims workflows
- Finance dashboards, payroll, and billable event tracking

### 7. Emergency, Radiology, OT, And Blood Bank

- Emergency triage and emergency patient cockpit
- Radiology scheduling, reporting, and printing
- Operating theatre scheduling and operative notes
- Anesthesia record capture
- Blood donor, blood bag, cross-match, transfusion, and temperature log workflows

### 8. Patient And Partner Portals

- Patient portal dashboard
- Patient appointment requests
- Patient access to bills, lab results, prescriptions, and doctor profiles
- Patient-to-staff messaging
- External lab partner portal for creating and tracking lab orders

### 9. AI And Clinical Assistance

- Medical term explanation
- Drug interaction checks
- Differential diagnosis suggestions
- Patient-context-aware AI chat
- AI-assisted appointment availability and booking flows
- AI management insights for administrators

The AI layer is built with privacy controls such as input sanitization and anonymized patient context before requests are sent to the configured model provider.

### 10. Security, Access, And Oversight

- Authentication and email verification
- Role-based and permission-based access control
- Audit log tracking
- Notifications and reminders
- Internal staff chat and department channels
- Rate limiting on AI features

## Interoperability And Integrations

The system includes support for healthcare interoperability and related integrations:

- HL7 ingestion endpoints
- FHIR patient and diagnostic report endpoints
- AI integration through DeepSeek configuration
- Laravel Sanctum for protected API access
- Pusher and Laravel Echo for realtime features
- PDF generation for reports and invoices

## User Roles Seen In The Codebase

Examples of roles already used in the application include:

- `admin`
- `doctor`
- `nurse`
- `receptionist`
- `pharmacist`
- `laboratory`
- `lab technician`
- `external_lab`
- `patient`

## Technology Stack

- PHP 8.2+
- Laravel 12
- Inertia.js
- Vue 3
- Tailwind CSS
- Vite
- MySQL or another Laravel-supported relational database
- Sanctum, Ziggy, DomPDF, Pusher, and OpenAI/DeepSeek-related packages

## Frontend And UX Notes

- Single-page style navigation with Inertia + Vue
- Progressive Web App support through `vite-plugin-pwa`
- English and Arabic localization support
- Printable report views for clinical and financial documents

## Local Development Setup

### Requirements

- PHP 8.2 or newer
- Composer
- Node.js and npm
- A database server such as MySQL
- XAMPP, Laragon, WAMP, or a similar local PHP environment

### Installation

1. Install PHP dependencies:

```bash
composer install
```

2. Install frontend dependencies:

```bash
npm install
```

3. Create your environment file if needed:

```bash
copy .env.example .env
```

4. Generate an application key:

```bash
php artisan key:generate
```

5. Configure the database and any required services in `.env`

6. Run migrations and seeders:

```bash
php artisan migrate --seed
```

7. Create the storage symlink:

```bash
php artisan storage:link
```

### Run The Application

For the full local workflow:

```bash
composer run dev
```

This starts:

- Laravel development server
- Queue listener
- Laravel log watcher
- Vite frontend dev server

You can also run the pieces separately if preferred:

```bash
php artisan serve
npm run dev
php artisan queue:listen --tries=1
```

## Default Local Seed User

The default database seeder creates a development admin account:

- Email: `admin@example.com`
- Password: `password`

Use this only for local development and change it in any shared or deployed environment.

## Useful Commands

Run tests:

```bash
composer test
```

Format code:

```bash
./vendor/bin/pint
```

Custom artisan commands available in this project include:

- `php artisan appointments:remind`
- `php artisan ai:generate-shift-report`
- `php artisan checklist:check-due`
- `php artisan chat:provision-channels`

## Important Environment Configuration

Depending on which features you want enabled, review these areas in `.env`:

- Application URL and environment
- Database connection
- Mail settings
- Queue and cache settings
- Broadcast and websocket settings
- `DEEPSEEK_API_KEY` for AI assistant features

## API Surface

The repository exposes application APIs in addition to web routes, including:

- `POST /api/v1/hl7/ingest`
- `POST /api/v1/hl7/adt`
- `POST /api/v1/lab-integration/results`
- Protected FHIR endpoints for patient and diagnostic report resources

## Project Structure

- `app/Http/Controllers` - web and API controllers
- `app/Models` - domain models for patients, orders, billing, lab, IPD, and more
- `app/Services` - AI, interoperability, calculators, and domain services
- `database/migrations` - database schema history
- `database/seeders` - starter and reference data
- `resources/js/Pages` - Vue pages by module
- `resources/views` - Blade templates for print and report views
- `routes/web.php` - main application routes
- `routes/api.php` - integration and API routes

## Summary

This project is not just a patient registration app. It is a broad hospital operations platform that covers clinical care, diagnostics, pharmacy, inpatient management, emergency workflows, finance, reporting, interoperability, and patient engagement in one system.
