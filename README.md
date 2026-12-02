# WorldSkills Event Platform

A Laravel-based event management platform with an organizer portal and an attendee REST API.

## Features

### Organizer portal
- Organizer authentication and logout.
- Event management.
- Event tickets and ticket availability restrictions.
- Channels and rooms management.
- Conference session management.
- Room capacity report.

### Attendee API

API prefix: `/api/v1`

| Method | Endpoint | Description |
|---|---|---|
| GET | `/events` | List upcoming events |
| GET | `/organizers/{organizer-slug}/events/{event-slug}` | Event details |
| POST | `/login` | Attendee authentication |
| POST | `/logout?token={token}` | Attendee logout |
| POST | `/organizers/{organizer-slug}/events/{event-slug}/registration` | Event registration |
| GET | `/registrations?token={token}` | Attendee registrations |

### API implementation
- Controllers separated by responsibility.
- Form Request validation.
- API Resources for response formatting.
- Services for token handling, registration and ticket validity.
- Organizer-scoped event access.

## Technology

- Laravel 12
- PHP 8.4
- Eloquent ORM
- Pest / PHPUnit
- Bruno API collection

## Installation

1. Install PHP dependencies:

   ```bash
   composer install
   ```

2. Configure the database connection in `.env`.

3. Generate the application key if setting up a fresh local environment:

   ```bash
   php artisan key:generate
   ```

4. Start the local development server:

   ```bash
   php artisan serve
   ```

## Tests

Run the automated test suite:

```bash
php artisan test
```

The tests cover event listing, event details, attendee authentication, registration, duplicate registration prevention, session validation and ticket availability rules.

## API testing

The `bruno` directory contains requests for manual API testing.

## Demo organizer accounts

Demo organizer accounts are prepared by the `DemoOrganizersSeeder` seeder.
