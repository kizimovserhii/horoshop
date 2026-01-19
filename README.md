# HoroshopTest - User Management API

Symfony-based REST API for user management with Docker containerization.

## Tech Stack

- **Backend**: Symfony 7.0, PHP 8.3
- **Database**: MySQL 8.0
- **Containerization**: Docker + Docker Compose
- **Web Server**: Nginx
- **Testing**: PHPUnit

## Project Structure

```
app/
├── src/
│   ├── Controller/Api/V1/     # Versioned API controllers
│   ├── Entity/                # Doctrine entities
│   ├── Repository/            # Data repositories
│   ├── Services/              # Business logic services
│   ├── Security/              # Authentication components
│   ├── DTO/                   # Data Transfer Objects
│   └── Validator/Constraints/ # Custom validation
├── tests/
│   ├── Unit/                  # Unit tests
│   └── Feature/               # Feature/Integration tests
docker/
├── nginx/                     # Nginx configuration
└── php/                       # PHP Dockerfile
```

## Quick Start

### Prerequisites

- Docker
- Docker Compose

### Installation

1. **Clone the repository**
```bash
git clone <repository-url>
cd HoroshopTest
```

2. **Start the application**
```bash
docker-compose up -d
```

3. **Install dependencies**
```bash
docker compose exec php composer install
```

4. **Run database migrations**
```bash
docker compose exec php php bin/console doctrine:migrations:migrate
```

5. **Create test users** (optional)
```bash
docker compose exec php php bin/console doctrine:fixtures:load
```

### Access Points

- **Application**: http://localhost:8080
- **Database**: localhost:3306

### Database Credentials

- **Database**: horoshop
- **User**: user
- **Password**: default
- **Root Password**: default

## API Documentation

### Base URL
```
http://localhost:8080/v1/api
```

### Authentication

The API uses Bearer token authentication. Include the token in the Authorization header:

```bash
Authorization: Bearer <token>
```

**Test tokens:**
- Root user: `root_token_123`
- Regular user: `user_token_456`

---

## Endpoints

### 1. User Authentication

#### POST `/v1/api/login`
Authenticate user and receive access token.

**Request:**
```json
{
    "login": "testuser",
    "password": "testpass"
}
```

**Response (200):**
```json
{
    "token": "user_token_456",
    "user": {
        "id": 1,
        "login": "testuser",
        "phone": "phone123"
    }
}
```

**Example:**
```bash
curl -X POST http://localhost:8080/v1/api/login \
  -H "Content-Type: application/json" \
  -d '{"login":"testuser","password":"testpass"}'
```

---

### 2. Get All Users

#### GET `/v1/api/users`
Retrieve list of users. Root users see all users, regular users see only themselves.

**Headers:**
```
Authorization: Bearer <token>
```

**Response (200):**
```json
[
    {
        "id": 1,
        "login": "user1",
        "phone": "phone1"
    },
    {
        "id": 2, 
        "login": "user2",
        "phone": "phone2"
    }
]
```

**Example:**
```bash
curl -X GET http://localhost:8080/v1/api/users \
  -H "Authorization: Bearer root_token_123"
```

---

### 3. Get User by ID

#### GET `/v1/api/users/{id}`
Retrieve specific user. Users can only access their own data unless they're root.

**Headers:**
```
Authorization: Bearer <token>
```

**Response (200):**
```json
{
    "login": "testuser",
    "pass": "testpass",
    "phone": "phone123"
}
```

**Example:**
```bash
curl -X GET http://localhost:8080/v1/api/users/1 \
  -H "Authorization: Bearer user_token_456"
```

---

### 4. Create User

#### POST `/v1/api/users`
Create a new user.

**Headers:**
```
Authorization: Bearer <token>
Content-Type: application/json
```

**Required Fields:**
- `login` (max 8 chars)
- `phone` (max 8 chars) 
- `pass` (max 8 chars)

**Request:**
```json
{
    "login": "newuser",
    "phone": "phone123",
    "pass": "pass123"
}
```

**Response (201):**
```json
{
    "id": 3,
    "login": "newuser",
    "pass": "pass123",
    "phone": "phone123"
}
```

**Example:**
```bash
curl -X POST http://localhost:8080/v1/api/users \
  -H "Authorization: Bearer root_token_123" \
  -H "Content-Type: application/json" \
  -d '{"login":"newuser","phone":"phone123","pass":"pass123"}'
```

---

### 5. Update User

#### PUT `/v1/api/users/{id}`
Update existing user. Users can only update their own data unless they're root.

**Headers:**
```
Authorization: Bearer <token>
Content-Type: application/json
```

**Required Fields:**
- `login` (max 8 chars)
- `phone` (max 8 chars)
- `pass` (max 8 chars)

**Request:**
```json
{
    "login": "updated",
    "phone": "newphone",
    "pass": "newpass"
}
```

**Response (200):**
```json
{
    "id": 1
}
```

**Example:**
```bash
curl -X PUT http://localhost:8080/v1/api/users/1 \
  -H "Authorization: Bearer user_token_456" \
  -H "Content-Type: application/json" \
  -d '{"login":"updated","phone":"newphone","pass":"newpass"}'
```

---

### 6. Delete User

#### DELETE `/v1/api/users/{id}`
Delete user. Only root users can delete users.

**Headers:**
```
Authorization: Bearer <token>
```

**Response (200):**
```json
{
    "message": "User deleted successfully"
}
```

**Example:**
```bash
curl -X DELETE http://localhost:8080/v1/api/users/1 \
  -H "Authorization: Bearer root_token_123"
```

---

## Error Responses

### 400 Bad Request
```json
{
    "error": "Missing required fields: login, phone"
}
```

### 401 Unauthorized
```json
{
    "error": "Authentication failed: Invalid token"
}
```

### 403 Forbidden
```json
{
    "error": "Access denied"
}
```

### 404 Not Found
```json
{
    "error": "User not found"
}
```

### 422 Validation Error
```json
{
    "error": "User with this login and password combination already exists"
}
```

---

## User Roles

- **root**: Full access to all operations and users
- **user**: Limited access to own data only

## Development

### Run Tests
```bash
docker compose exec php ./vendor/bin/phpunit
```

### Database Operations
```bash
# Create migration
docker compose exec php php bin/console make:migration

# Run migrations  
docker compose exec php php bin/console doctrine:migrations:migrate

# Database status
docker compose exec php php bin/console doctrine:migrations:status
```

### View Logs
```bash
# Application logs
docker-compose logs -f php

# Nginx logs
docker-compose logs -f nginx

# Database logs
docker-compose logs -f mysql
```

### Stop Application
```bash
docker-compose down
```

## API Validation Rules

### Request Validation
- **POST**: `login`, `phone`, `pass` - required
- **PUT**: `id` (URL), `login`, `phone`, `pass` - required  
- **GET**: `id` (URL) - required
- **DELETE**: `id` (URL) - required

### Response Format
- **POST**: Returns `id`, `login`, `pass`, `phone`
- **PUT**: Returns `id` only
- **GET**: Returns `login`, `pass`, `phone` only
- **DELETE**: Returns success message

### Field Constraints
- All user fields limited to 8 characters maximum
- Login and password combination must be unique
- All required fields must be non-empty

---

## Architecture Features

- **Versioned API**: `/v1/api/` structure for future compatibility
- **DTO Pattern**: Input/output data validation with dedicated DTOs
- **Custom Constraints**: Unique login-password validation
- **Promoted Properties**: Modern PHP 8+ constructor syntax
- **Readonly Classes**: Immutable DTOs for data integrity
- **Final Classes**: Proper inheritance control
- **Comprehensive Testing**: Unit and feature tests included