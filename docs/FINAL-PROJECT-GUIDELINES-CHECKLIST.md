# Final Project Guidelines Checklist

**Source:** Final Project Guidelines - WST1, OOP & ADS (2-page PDF)  
**Compared with:** MoniTrack source, PostgreSQL schema, README, and Phase 9 checks  
**Review date:** 2026-11-27

## Status key

- **PASS** - supported by the current system or a completed check.
- **PARTIAL** - some parts are present; a gap or unverified part remains.
- **OPEN** - needs project/team information or instructor confirmation.
- **INTENTIONAL DIFFERENCE** - differs from the PDF due to an earlier MoniTrack-specific requirement.

## Project and minimum requirements

| Status | Guideline | Current system check |
|---|---|---|
| PASS | Build a web system using HTML/PHP, CSS3, JavaScript, and Bootstrap. | MoniTrack uses PHP views, consolidated CSS/JS assets, and Bootstrap styling. PostgreSQL operations use PDO. |
| PARTIAL | Provide a basic, organized UI and forms. | Landing, login/register, dashboard, transaction, budget, savings, and calendar pages exist; forms include labels and suitable input types. Route and asset checks passed, but the full visual-design rubric was not scored page by page in this review. |
| PASS | Include 2-3 forms. | The system has more than the minimum, including login/register and add/edit forms for transactions, budgets, savings goals, and reminders. |
| PASS | Provide at least one complete CRUD module with confirmed deletion. | Transaction, budget, savings goal, reminder, and recurring expense CRUD paths exist. Phase 9 exercised CRUD operations inside transactions that were rolled back. Delete forms use confirmation prompts. |
| PASS | Include client-side, server-side, and database-level validation. | Forms use HTML constraints and JavaScript validation; Models validate submitted values; the PostgreSQL schema has NOT NULL, UNIQUE, CHECK, and foreign-key constraints. |
| PARTIAL | Handle errors gracefully. | Connection errors are logged without exposing credentials, duplicate registration is handled, and not-found/session-expired pages exist. Unexpected query errors do not appear to have a shared application-level handler and may still surface as a server error. |
| PARTIAL | Confirm save, update, and delete actions. | Delete actions have JavaScript confirmation. Save/update actions do not currently show a separate confirmation dialog. |
| PASS | Provide search and filtering. | Transactions support description search, type/category/date filters, and date/amount sorting. Filtering is implemented with regular form and JavaScript/server-side behavior; DataTables is optional in the PDF. |
| PASS | Keep the application functional and organized. | Direct PHP entry pages, Models, Controllers, assets, schema, and migrations are organized in separate folders. PHP syntax and module/database checks passed in Phase 9. |
| PASS | Encourage basic responsiveness. | The stylesheet contains responsive breakpoints for authentication, navigation, transactions, dashboard, and management pages. A full visual review at every screen size was not part of this checklist. |
| PASS | Provide working navigation and protect authenticated pages. | Current live HTTP checks returned 200 for the project root (final page: landing), login/register, CSS, and JavaScript. Dashboard, transactions, budgets, savings, and calendar redirected unauthenticated requests. Configuration, Controller/Model source, and nested templates returned 403. |

## Database and technology

| Status | Guideline | Current system check |
|---|---|---|
| INTENTIONAL DIFFERENCE | The PDF specifies MySQL. | MoniTrack retains PostgreSQL 18 and PDO_PGSQL as required by the earlier MoniTrack restructuring instructions. Phase 9 connected to PostgreSQL 18.4. Keep PostgreSQL unless the instructor explicitly changes the requirement. |
| PARTIAL | Use 1NF, 2NF, and 3NF; avoid duplicated data and define relationships. | The schema separates users, categories, transactions, budgets, savings goals/contributions, recurring expenses, and calendar events, with primary/foreign keys and constraints. A formal written 1NF/2NF/3NF justification has not been prepared. |
| PASS | Validate database values and relationships. | The schema enforces positive amounts, valid transaction types, date ranges, ownership links, and category relationships. Phase 9 exercised prepared queries and CRUD paths. |
| PASS | Integrate queries and CRUD. | Controllers use PDO prepared statements and the tested modules executed against PostgreSQL. |

## MVC and OOP

| Status | Guideline | Current system check |
|---|---|---|
| PASS | Use classes, objects, and inheritance. | The `Database` class is extended by seven Controllers. Models create Controller objects. Phase 9 verified these class relationships and connected the Controllers. |
| PARTIAL | Keep Models responsible for data/business logic and Controllers responsible for processing input and calling Models/views. | MoniTrack uses the instructor-aligned pattern established in its restructuring brief: Models handle forms/validation and call Controllers; Controllers perform the SQL operations. Some view templates also coordinate request handling. This differs from the role split described in this PDF. |
| PASS | Keep Controllers free of HTML and organize code into modules. | Current Controllers contain database operations and return data/statuses; page markup is in `views/`. |
| PARTIAL | Demonstrate getters/setters and polymorphism. | Inheritance and object construction are present and tested. Explicit getter/setter patterns and clear polymorphic behavior are not evident in the current code and are not needed by most current data operations. |
| PARTIAL | Follow the PDF's literal filename conventions (`NameController.php`, `Name.php`, `name_view.php`). | Current files use lowercase-first camel case for root Controllers/Models and direct PHP view entry names, consistent with the earlier restructuring plan but not the PDF's literal naming examples. |
| PASS | Keep code readable and modular. | Database, Controllers, Models, views, assets, and SQL are separated. The file comparison report documents the restructuring. |

## Proposal, team, documentation, and demo

| Status | Guideline | Current system check |
|---|---|---|
| PARTIAL | State the project title, objectives, and features in a short document. | The README identifies MoniTrack and describes its purpose/features and how to run it. A proposal-style objectives section is not explicit. |
| OPEN | Record group members and confirm the title is unique/approved. | The repository does not identify the group roster or instructor title approval. Add these details to project documentation once confirmed. |
| OPEN | Apply the group-size rule: at least two members; groups of three add one extra CRUD module. | Group size is not available in the repository. MoniTrack already contains several CRUD-capable modules, but the actual group rule still depends on the roster. |
| PARTIAL | Prepare a live demo covering UI, forms, CRUD, search/filter, validation/errors, and database design. | The routes and backend flows are present, and the Phase 9 report covers CLI/database/HTTP checks. A defense run-through using an authenticated account has not been recorded. |
| OPEN | Confirm defense schedule and prepare to explain MVC/OOP/database design. | The PDF lists December 1-5, 2025, which is in the past relative to this review. Confirm the current schedule with the instructor and prepare the defense explanation. |
| PARTIAL | Submit an organized, clean, readable, tested project folder. | The source tree is organized and documented. Phase 9 reports PHP syntax, PostgreSQL, CRUD, security-route, and asset checks; successful login/registration with real credentials remains untested. |

## Rubric readiness

| Rubric criterion | Points | Status | Evidence or remaining preparation |
|---|---:|---|---|
| WST1: UI Design & Layout | 20 | PARTIAL | Pages and responsive styles exist; full visual scoring at multiple sizes remains to be done. |
| WST1: Forms & CRUD Functionality | 25 | PASS | Multiple forms and transactional CRUD checks passed. |
| WST1: Search & Filtering | 15 | PASS | Transaction search, category/type/date filters, and sorting are implemented and exercised. |
| WST1: Validations & Error Handling | 20 | PARTIAL | Client, server, and database validation are present. Friendly handling for unexpected query errors and save/update confirmation dialogs remain gaps. |
| WST1: System Navigation / Demo | 20 | PARTIAL | Public entry and unauthenticated redirects were HTTP-checked. Rehearse the authenticated system flow. |
| OOP: MVC Implementation | 20 | PARTIAL | Organized MVC-like separation exists, but the Model/Controller responsibility split differs from the PDF wording. |
| OOP: Class & Object Usage | 25 | PASS | Controller inheritance, Model-owned Controller objects, and database connectivity were verified. |
| OOP: Methods & OOP Principles | 20 | PARTIAL | Methods and inheritance are present; explicit getters/setters and polymorphism are not clearly demonstrated. |
| OOP: Code Organization & Readability | 15 | PASS | Code is divided into configuration, Controllers, Models, views, assets, and database folders. |
| OOP: Demo / Explanation of Code | 20 | OPEN | Requires team rehearsal and defense preparation. |
| ADS: Database Design & Normalization | 30 | PARTIAL | Relations and constraints exist; prepare a formal 1NF/2NF/3NF explanation and confirm the PostgreSQL exception. |
| ADS: Table Relationships & Keys | 20 | PASS | Primary, foreign, unique, and check constraints are defined in PostgreSQL. |
| ADS: Query Functionality & CRUD Integration | 25 | PASS | Prepared statements and module CRUD paths ran against PostgreSQL. |
| ADS: Database Validations & Error Handling | 15 | PARTIAL | Schema validations are present; graceful handling of unexpected query errors needs improvement or demonstration. |
| ADS: Explanation during Defense | 10 | OPEN | Requires team preparation. |

## Recommended actions before submission

1. Confirm with the instructor that PostgreSQL/PDO is acceptable for this project, because the PDF says MySQL while MoniTrack's established specification requires PostgreSQL.
2. Add the member list, approved title status, and a short explicit objectives section to the project documentation.
3. Prepare a brief 1NF/2NF/3NF explanation from the existing schema and rehearse the demo/defense using an authenticated account.
4. Decide whether save/update confirmation prompts and a shared friendly database-error response are required for the rubric.
5. Ask for the updated defense schedule; the PDF's listed dates have passed.

## Verification notes

Phase 9 used Laragon PHP 8.3.33, PDO_PGSQL, PostgreSQL 18.4, and local Apache. Temporary CRUD changes were rolled back. Live HTTP checks in this review covered the landing route, public forms/assets, unauthenticated redirects, protected internal paths, and direct view-template blocking. Successful login/registration with real credentials and a full authenticated visual walkthrough were not performed.
