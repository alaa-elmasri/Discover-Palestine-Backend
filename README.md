
# Discover Palestine – Backend 🇵🇸

The backend of **Discover Palestine**, a cultural and tourism website dedicated to showcasing Palestinian cities, historical landmarks, traditional food, clothing, and handicrafts.

Built with Laravel and provides RESTful API services for the frontend.

## Repositories & Deployment

- **Frontend Repository:** https://github.com/alaa-elmasri/Discover-Palestine-Frontend
- **Backend Repository:** https://github.com/alaa-elmasri/Discover-Palestine-Backend
- **Backend API:** https://discover-palestine-backend.onrender.com

## Technologies Used

- PHP
- Laravel 13
- MySQL (Local Development)
- PostgreSQL (Production)
- Laravel Sanctum
- RESTful API
- Composer

## Main Features

- User registration and login.
- Authentication using Laravel Sanctum.
- Role-based access control (Admin and Regular User).
- Cities management.
- Historical landmarks management.
- Traditional food management.
- Traditional clothing management.
- Handicrafts management.
- Favorites management.
- Comments and ratings.
- Public API endpoints for website content.
- Admin-only content management endpoints.

## User Roles

- **Visitor:** Access public website content.
- **Registered User:** Access authenticated user features.
- **Admin:** Manage website content and administrative operations.

## Project Setup

### Requirements

- PHP
- Composer
- MySQL
- Node.js (if required by local development tools)

### 1. Clone the Repository

```bash
git clone https://github.com/alaa-elmasri/Discover-Palestine-Backend.git
```

### 2. Navigate to the Project Folder

```bash
cd Discover-Palestine-Backend
```

### 3. Install Dependencies

```bash
composer install
```

### 4. Configure Environment

Copy `.env.example` to `.env` and configure your database connection.

```bash
php artisan key:generate
```

### 5. Run Database Migrations

```bash
php artisan migrate
```

### 6. Start the Development Server

```bash
php artisan serve
```

The local API will be available at:

http://127.0.0.1:8000

## Authentication

The API uses Laravel Sanctum for token-based authentication.

Protected endpoints require a Bearer Token in the Authorization header.

Example:

```http
Authorization: Bearer YOUR_ACCESS_TOKEN
```

## API Testing

API endpoints can be tested using **Postman**.

Configure the API Base URL and use the access token for protected requests.

## Deployment

The backend is deployed independently on Render and uses a managed PostgreSQL database in production.

Live API:
https://discover-palestine-backend.onrender.com

---

Developed as part of the Discover Palestine project to preserve and promote Palestinian cultural heritage.
