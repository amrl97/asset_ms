# Asset Management System Technical Report

## Cover Page

**Project Title:** Asset Management System

**Student Name:** MUHAMMAD AMIRUL HAKIM BIN MOHD ZULKIFLI

**Student ID:** 2024266596

**Course:** IMS568 – Information Management System Project (Capstone)

**Institution:** [Your Institution Name]

**Submission Date:** August 2026

---

## Title Page

**Asset Management System**

A capstone project developed using PHP, MySQL, Chart.js, and Dompdf.

Prepared by: MUHAMMAD AMIRUL HAKIM BIN MOHD ZULKIFLI

Supervised by: [Supervisor Name]

---

## Declaration

I hereby declare that this project report is my own work and has not been presented previously for any other certificate, diploma or degree in any university or institution.

All sources used in the completion of this project have been acknowledged.

---

## Abstract

The Asset Management System is a web-based application designed to support the management of IT assets, user accounts, assignments, maintenance, categories, locations, suppliers, and department tracking. The system provides role-based access for administrators, management, head of department, and staff users. Administrators can manage all master data and generate PDF reports. Management users can access the dashboard and profile functions, while staff users have read-only access to asset listings.

This report documents the system background, problem statements, objectives, scope, methodology, system design, database design, implementation outcomes, and future enhancements.

---

## Acknowledgement

I would like to thank my supervisor, project coordinator, and classmates for their guidance and support throughout this capstone project. Special thanks to my institution’s IT team and the Laragon development environment for enabling a stable PHP/MySQL development workflow.

---

## Table of Contents

1. Introduction
   1.1 System Background and Context
   1.2 Problem Statement
   1.3 System Objectives
   1.4 Scope
2. Literature Survey & Benchmarking
   2.1 Literature Review
   2.2 Benchmarking
3. Methodology
   3.1 System Design
   3.2 Database Design
   3.3 Data Structure
4. Project Outcome / Design and Implementation
   4.1 System Design
   4.2 Database Design
   4.3 Data Dictionary
5. Conclusion
   5.1 Significance and Contributions
   5.2 Limitations
   5.3 Future Enhancements
References
Appendices

---

## List of Tables

- Table 1: Database Tables and Attributes
- Table 2: System Modules and Features
- Table 3: User Roles and Permissions

## List of Figures

- Figure 1: System Architecture
- Figure 2: Data Flow Diagram
- Figure 3: Entity Relationship Diagram (ERD)

## List of Appendixes

- Appendix A: Installation Instructions
- Appendix B: Source Code Summary
- Appendix C: Sample Screenshots

---

# Chapter 1: Introduction

## 1.1 System Background and Context

Organizations that manage IT assets such as laptops, desktops, printers, and software licenses require a centralized system to track inventory, assignments, maintenance, and user responsibilities. Manual asset tracking with spreadsheets introduces errors, replication issues, and lack of real-time visibility.

This project develops an Asset Management System that helps organizations maintain accurate inventory information, manage assignments, record maintenance tasks, and generate administrative reports.

## 1.2 Problem Statement

The main problems addressed by the system are:

- Lack of centralized asset tracking for IT equipment and software.
- Difficulty in managing assignments and ownership across departments.
- Poor visibility into asset status, condition, and location.
- Inability to generate reliable reports and summaries for administrative decisions.
- Manual processes that increase the risk of missing maintenance schedules or duplicate assignments.

## 1.3 System Objectives

The objectives of the Asset Management System are:

- Provide secure login and role-based access for administrators, management, and staff.
- Enable administrators to manage assets, users, categories, departments, locations, suppliers, and maintenances.
- Support assignment workflows and record the history of asset allocations.
- Offer real-time dashboards with charts and summary metrics.
- Allow PDF report generation from the dashboard for asset and department summaries.
- Improve data integrity through relational schema and CSRF-protected forms.

## 1.4 Scope

The project scope covers:

- Asset inventory management
- User account management with roles: Admin, Management, Head of Department, Staff
- Assignment tracking and maintenance records
- Master data management for categories, locations, suppliers, departments, and asset types
- Dashboard analytics and PDF reporting
- Web-based implementation using PHP, MySQL, and HTML/CSS

The project does not include:

- Mobile application development
- Advanced authentication such as OAuth
- Offline synchronization or distributed database replication

---

# Chapter 2: Literature Survey & Benchmarking

## 2.1 Literature Review

Existing asset management solutions range from simple spreadsheets to enterprise systems. Research shows that centralized asset management improves accountability, reduces waste, and supports compliance. Many systems incorporate barcode/QR tracking, assignment history, and status dashboards.

This project uses a lightweight PHP/MySQL implementation aligned with common inventory management methodologies, balancing ease of deployment with practical features.

## 2.2 Benchmarking

The system is benchmarked against common asset tracking needs:

- Feature coverage: Supports assets, assignments, maintenance, categories, and reporting.
- Usability: Provides a web UI with role-aware navigation and simple forms.
- Performance: Built for small to medium datasets with efficient SQL queries.
- Security: Implements session authentication, role-based access, and CSRF token validation.

Compared to manual tracking, this system offers:

- Structured relational storage instead of spreadsheets
- Clear role restrictions and audited actions
- Visual dashboards and exportable PDF summaries

Compared to enterprise asset management tools, this system is simpler and easier to deploy for academic or small business use.

---

# Chapter 3: Methodology

The project followed an iterative development approach similar to Agile, with repeated testing and refinement of features. This methodology is suitable for capstone development because it supports incremental delivery and responsive improvement.

## 3.1 System Design

The system is built using:

- PHP for server-side request handling and business logic
- MySQL for relational data storage
- HTML/CSS for interface layout and responsive design
- JavaScript for dashboard interactions and chart rendering
- Chart.js for client-side visualizations
- Dompdf for PDF report generation

The user interface includes:

- Login page
- Dashboard for admin/management users
- Asset management pages
- User management page
- Assignment and maintenance workflows
- Master data pages for categories, departments, locations, types, and suppliers

## 3.2 Database Design

The database design uses normalized tables to manage assets, assignments, categories, departments, locations, suppliers, types, maintenance records, and users. Foreign keys and indexes were defined to ensure consistent data relationships and efficient queries.

The ERD includes the following core tables:

- `assets`
- `assignments`
- `categories`
- `departments`
- `locations`
- `maintenance`
- `suppliers`
- `types`
- `users`

## 3.3 Data Structure

Each table stores specific entities and their attributes. The data structure supports:

- Asset lifecycle status and condition
- User roles and department assignment
- Assignment dates and expected returns
- Maintenance history and costs
- Category and location classification

Constraints include required fields, unique username values, and enum status fields.

---

# Chapter 4: Project Outcome / Design and Implementation

## 4.1 System Design

The system architecture is a classic web application pattern:

- Browser client sends HTTP requests to PHP pages.
- PHP scripts handle authentication, authorization, form validation, and database operations.
- Data is retrieved from MySQL using PDO.
- Dashboard charts are rendered with Chart.js on the client side.
- Report generation uses Dompdf to convert HTML into downloadable PDF.

### Key modules

- Authentication: `login.php`, `logout.php`, `src/AuthRepository.php`
- User management: `users.php`, `src/UserRepository.php`
- Asset management: `index.php`, `src/AssetRepository.php`
- Assignments: `assignments.php`
- Maintenance: `maintenances.php`
- Dashboard: `dashboard.php`, `src/AdminRepository.php`
- Reporting: `report.php`
- Navigation and common utilities: `src/Navbar.php`, `src/Csrf.php`, `src/bootstrap.php`

## 4.2 Database Design

The implemented database schema includes the following table structures:

- `assets`: tracks asset details, status, condition, purchase dates, and associations to categories, suppliers, and locations.
- `assignments`: records asset assignments to users and handover condition.
- `categories`: stores asset category metadata.
- `departments`: stores department names and descriptions.
- `locations`: stores branch locations and addresses.
- `maintenance`: logs maintenance work, costs, and dates.
- `suppliers`: stores vendor contact details.
- `types`: stores type classification for categories.
- `users`: stores user accounts, roles, contact details, and department assignments.

The database schema uses indexes to speed queries on asset tags, serial numbers, assignment dates, and username.

## 4.3 Data Dictionary

### Table: `users`
- `id` (int): Primary key.
- `username` (varchar): Unique login identifier.
- `fullname` (varchar): User full name.
- `department_id` (int): Foreign key to `departments`.
- `email` (varchar): User email address.
- `phone` (varchar): Contact number.
- `role` (enum): User role (`Admin`, `Staff`, `Head of Department`, `Management`).
- `password` (varchar): Hashed password.
- `is_active` (tinyint): Active status flag.
- `created_at` (datetime): Record creation timestamp.
- `updated_at` (datetime): Last update timestamp.

### Table: `assets`
- `id` (int): Primary key.
- `asset_tags` (varchar): Asset tag code.
- `category_id` (int): Foreign key to `categories`.
- `supplier_id` (int): Foreign key to `suppliers`.
- `location_id` (int): Foreign key to `locations`.
- `name` (varchar): Asset name.
- `serial_no` (varchar): Asset serial number.
- `model` (varchar): Model name.
- `brand` (varchar): Brand name.
- `purchase_date` (date): Purchase date.
- `warranty_end` (date): Warranty expiry date.
- `specs` (varchar): Asset specifications.
- `image_dir` (varchar): Stored image path.
- `qr_code_path` (varchar): QR code path.
- `status` (enum): Asset status.
- `asset_condition` (enum): Condition rating.
- `created_at` (datetime): Created timestamp.
- `updated_at` (datetime): Updated timestamp.

### Table: `assignments`
- `id` (int): Primary key.
- `asset_id` (int): Foreign key to `assets`.
- `assigned_to` (int): User ID assigned.
- `assigned_by` (int): User ID who assigned.
- `assigned_date` (datetime): Assignment date.
- `expected_return` (date): Expected return date.
- `actual_return` (date): Actual return date.
- `notes` (text): Assignment notes.
- `handover_condition` (enum): Condition at handover.

### Table: `maintenance`
- `id` (int): Primary key.
- `asset_id` (int): Foreign key to `assets`.
- `description` (text): Maintenance description.
- `cost` (decimal): Maintenance cost.
- `date_performed` (date): Date performed.
- `performed_by` (int): User ID of technician.
- `next_due` (date): Next scheduled maintenance date.

### Additional tables
- `categories` stores category codes and descriptions.
- `departments` stores department names and roles.
- `locations` stores location addresses and states.
- `suppliers` stores supplier contact information.
- `types` stores asset type categories.

---

# Chapter 5: Conclusion

## 5.1 Significance and Contributions

The Asset Management System provides a practical solution for tracking IT inventory and assignments within an organization. It improves accuracy, enables better decision making through dashboards, and supports report generation.

## 5.2 Limitations

- The system currently supports only PHP/MySQL deployment and does not include mobile or offline access.
- User role management is basic and does not support permissions beyond the defined roles.
- The reporting module is limited to predefined dashboard charts and summary tables.

## 5.3 Future Enhancements

Future improvements may include:

- Adding barcode scanning and QR code support for faster asset check-in/check-out.
- Implementing REST APIs for integration with other systems.
- Enhancing user roles and permission controls.
- Supporting asset depreciation tracking and more advanced financial reporting.

---

## References

- PHP Manual. https://www.php.net/manual/en/
- MySQL Documentation. https://dev.mysql.com/doc/
- Chart.js Documentation. https://www.chartjs.org/docs/latest/
- Dompdf Documentation. https://github.com/dompdf/dompdf
- Laragon Development Environment. https://laragon.org/

---

## Appendices

### Appendix A: Installation Instructions

1. Place the project in `C:\laragon\www\asset_ms`.
2. Start Laragon.
3. Import the schema file in phpMyAdmin or via terminal:
   - `mysql -u root < database/mysql_schema.sql`
4. Open `http://localhost/asset_ms`.
5. Enable `pdo_mysql` extension in `php.ini` if needed.

### Appendix B: Source Code Summary

Key files:
- `dashboard.php`: main admin dashboard and report export.
- `users.php`: user listing, creation, and editing.
- `index.php`: asset management.
- `assignments.php`: assignment workflow.
- `maintenances.php`: maintenance logging.
- `report.php`: PDF report generation.

### Appendix C: Sample Screenshots

Screenshots can be added from the application UI to show the dashboard, user management, and report download pages.
