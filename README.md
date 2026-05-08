# Notes API

A simple Notes API built with vanilla PHP. It provides endpoints for user registration, authentication, and note management.

## Features
- **Vanilla PHP Architecture:** No massive frameworks. Clean MVC-like separation using standard PHP 8.
- **RESTful Routing:** Uses a custom optimized Vanilla PHP Router with magic methods and regex path matching.
- **Stateless Authentication:** Uses `firebase/php-jwt` for JSON Web Tokens (JWT).
- **Persistent Storage:** Uses an SQLite database (`database.sqlite`) out of the box to persist data across standard HTTP requests.
- **Comprehensive Testing:** End-to-end HTTP tests written in PHPUnit that spin up a local PHP server and perform real integration tests.

## Requirements
- PHP 8.1+
- Composer
- SQLite3 PHP Extension
- PDO SQLite PHP Extension

## Dependencies
The project utilizes Composer to manage the following lightweight libraries:
- `firebase/php-jwt`: Used to securely generate (encode) and verify (decode) JSON Web Tokens for stateless authentication.
- `vlucas/phpdotenv`: Used to securely load environment variables (like the JWT Secret) from the `.env` file into `$_ENV`.
- `phpunit/phpunit` (dev-dependency): A testing framework used to execute the end-to-end HTTP integration tests against the API endpoints.

## Setup

1. **Install Dependencies**
   ```bash
   composer install
   ```
2. **Configure Environment**
   Rename `.env.example` to `.env`.
   ```bash
   cp .env.example .env
   ```

3. **Run the Tests**
   ```bash
   vendor/bin/phpunit tests/
   ```
   
   ![Test Results Screenshot](tests-screenshot.png)

4. **Start the API Server**
   ```bash
   php -S localhost:8000 -t public
   ```
   *The SQLite database (`database.sqlite`) will automatically be created in the project root on the first request.*

## Endpoints

### Authentication

| Method | Endpoint | Description | Request Body |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/auth/register` | Register a new user | `{"username": "johndoe", "password": "password123"}` |
| `POST` | `/api/auth/login` | Log in to receive a JWT | `{"username": "johndoe", "password": "password123"}` |

### Notes (Requires `Authorization: Bearer <token>` header)

| Method | Endpoint | Description | Request Body |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/notes` | Retrieve all notes for the authenticated user | *None* |
| `POST` | `/api/notes` | Create a new note | `{"title": "My Note", "content": "Hello world"}` |
| `PUT` | `/api/notes/:id` | Update an existing note | `{"title": "Updated Title", "content": "Updated content"}` |
| `DELETE` | `/api/notes/:id` | Delete a note by its ID | *None* |

---

## Security Trade-offs, Assumptions & Production Hardening

**Assumptions & Storage Caveat:**  
While an "in-memory" store (`sqlite::memory:`) was originally discussed, a standard PHP web server (like Apache, Nginx/PHP-FPM, or the built-in `php -S`) processes each request in a stateless manner. This means that a pure in-memory SQLite database is completely destroyed immediately after a request finishes. As a result, operations that require sequential API calls (e.g., registering a user and then subsequently logging them in) would fail because the user record would be lost between requests. To ensure this API functions realistically across multiple HTTP calls for a mobile client, a local, persistent `database.sqlite` file is utilized instead.

**Trade-offs & Production Hardening:**
- **Secret Management:** We utilize `vlucas/phpdotenv` to securely load the JWT secrets (`JWT_SECRET`) and configuration directly from an `.env` file.
- **Database Scalability:** SQLite is great for simple APIs, but a production mobile backend with concurrent writes should migrate to a robust RDBMS like PostgreSQL or MySQL.
- **Rate Limiting:** There is currently no protection against brute-force login attempts or endpoint abuse. A production deployment should implement IP-based rate limiting (e.g., using Redis).
- **HTTPS/TLS:** Passwords and JWTs are sent in the clear over local HTTP. In production, TLS (HTTPS) is absolutely mandatory to prevent man-in-the-middle attacks.
- **Input Validation:** While input is checked for existence and emptiness, production endpoints should enforce stricter sanitization and length constraints on usernames and note content.
