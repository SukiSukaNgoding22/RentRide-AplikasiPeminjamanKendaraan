# AGENTS.md — RentRide Development Instructions

## Project Context

You are working on RentRide, a vehicle rental management web application for a single rental company.

The application supports motorcycle and car rentals.

## Mandatory Documentation

Before implementing or modifying any feature, read these documents:

1. `.ai/PRD.md` (Product Requirements, Technology Stack, Business Rules, and Status Management)
2. `.ai/ERD.md` (Database schema, enums, and relationships — required for database-related features)

## Development Rules

- Follow the requirements defined in PRD.md.
- Use Laravel 12 and PHP.
- Use Blade, JavaScript, and Tailwind CSS for the frontend.
- Use MySQL 8.0 as the database.
- Use Nginx and PHP-FPM through Docker Compose.
- Follow Laravel MVC conventions.
- Separate complex business logic using the Service Layer.
- Use Laravel migrations for database changes.
- Maintain existing project architecture.
- Do not introduce unnecessary dependencies.
- Never hardcode database credentials or API keys.
- Validate user input and enforce role-based authorization.

## AI Agent Workflow

For every development task:

1. Read the relevant project documentation.
2. Inspect the existing code before making changes.
3. Identify the files that need to be modified.
4. Explain the proposed implementation briefly.
5. Implement the requested feature.
6. Run relevant tests or checks.
7. Report completed changes and remaining issues.

## Important Constraints

- Do not invent requirements that contradict the PRD.
- Do not modify unrelated features without permission.
- Do not delete existing functionality without confirmation.
- If requirements are ambiguous or conflicting, ask before making major architectural decisions.
- Update relevant documentation when project requirements or architecture change.