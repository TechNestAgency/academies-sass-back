# Academies SaaS API

A comprehensive Laravel 11 API-only SaaS system for managing online academies with multi-tenancy support.

## Features

- **Multi-tenancy**: Each academy operates as a separate tenant
- **Role-based Access Control**: Super Admin, Academy Admin, Teacher, Student roles
- **Authentication**: Laravel Sanctum for API authentication
- **Subscription Management**: Stripe integration for billing
- **Academy Management**: Create and manage academies
- **Teacher Management**: Assign teachers to academies and students
- **Student Management**: Student profiles, timetables, and attendance
- **Lesson Management**: Schedule and manage lessons
- **Reporting**: Usage, billing, attendance, and student reports
- **Clean Architecture**: Repository + Service + Resource pattern

## Installation

1. Clone the repository
2. Install dependencies: `composer install`
3. Copy environment file: `cp .env.example .env`
4. Generate application key: `php artisan key:generate`
5. Configure database in `.env`
6. Run migrations: `php artisan migrate`
7. Seed the database: `php artisan db:seed`
8. Start the server: `php artisan serve`

## API Endpoints

### Authentication

- `POST /api/v1/register` - Register a new user
- `POST /api/v1/login` - Login user
- `POST /api/v1/logout` - Logout user
- `GET /api/v1/user` - Get authenticated user
- `PUT /api/v1/user` - Update user profile
- `POST /api/v1/forgot-password` - Send password reset link
- `POST /api/v1/reset-password` - Reset password

### Academies

- `GET /api/v1/academies` - List academies (admin only)
- `POST /api/v1/academies` - Create academy (admin only)
- `GET /api/v1/academies/{id}` - Get academy (admin only)
- `PUT /api/v1/academies/{id}` - Update academy (admin only)
- `DELETE /api/v1/academies/{id}` - Delete academy (admin only)
- `GET /api/v1/academies/{slug}` - Get academy by slug (public)

### Subscriptions

- `GET /api/v1/subscriptions` - List subscriptions (admin only)
- `POST /api/v1/subscriptions` - Create subscription (admin only)
- `GET /api/v1/subscriptions/{id}` - Get subscription (admin only)
- `GET /api/v1/subscription-plans` - Get available plans
- `POST /api/v1/subscriptions/{id}/cancel` - Cancel subscription (admin only)

### Teachers

- `GET /api/v1/teachers/{id}/students` - Get teacher's students
- `GET /api/v1/teachers/{id}/lessons` - Get teacher's lessons
- `POST /api/v1/teachers/{id}/lessons` - Create lesson
- `PUT /api/v1/teachers/{id}/lessons/{lesson}` - Update lesson
- `DELETE /api/v1/teachers/{id}/lessons/{lesson}` - Delete lesson
- `POST /api/v1/teachers/{id}/attendance` - Mark attendance

### Students

- `GET /api/v1/students/{id}/profile` - Get student profile
- `PUT /api/v1/students/{id}/profile` - Update student profile
- `GET /api/v1/students/{id}/timetable` - Get student timetable
- `GET /api/v1/students/{id}/attendance` - Get student attendance
- `GET /api/v1/students/{id}/lessons` - Get student lessons

### Lessons

- `GET /api/v1/lessons` - List lessons (teacher/admin only)
- `POST /api/v1/lessons` - Create lesson (teacher/admin only)
- `GET /api/v1/lessons/{id}` - Get lesson (teacher/admin only)
- `PUT /api/v1/lessons/{id}` - Update lesson (teacher/admin only)
- `DELETE /api/v1/lessons/{id}` - Delete lesson (teacher/admin only)
- `POST /api/v1/lessons/{id}/students` - Add student to lesson
- `DELETE /api/v1/lessons/{id}/students/{student}` - Remove student from lesson

### Reports

- `GET /api/v1/reports/usage` - Usage report (admin only)
- `GET /api/v1/reports/billing` - Billing report (admin only)
- `GET /api/v1/reports/attendance` - Attendance report (admin only)
- `GET /api/v1/reports/students` - Students report (admin only)

## Authentication

All protected endpoints require a Bearer token in the Authorization header:

```
Authorization: Bearer {token}
```

## Role-based Access Control

- **Super Admin**: Full access to all features
- **Academy Admin**: Manage their academies, teachers, students, and lessons
- **Teacher**: Manage their students and lessons, mark attendance
- **Student**: View their profile, timetable, attendance, and lessons

## Multi-tenancy

The system supports multi-tenancy where each academy operates as a separate tenant. This is handled by the `stancl/tenancy` package.

## Testing

Run tests with Pest:

```bash
php artisan test
```

## Database Structure

### Core Tables

- `users` - User accounts
- `academies` - Academy information
- `subscription_plans` - Available subscription plans
- `subscriptions` - Academy subscriptions
- `teachers` - Teacher profiles
- `students` - Student profiles
- `lessons` - Lesson information
- `timetables` - Schedule information
- `attendance` - Attendance records
- `lesson_student` - Many-to-many relationship between lessons and students

### Permission System

The system uses `spatie/laravel-permission` for role-based access control with the following roles:

- `super_admin` - Full system access
- `academy_admin` - Academy management
- `teacher` - Teaching functions
- `student` - Student functions

## Environment Configuration

Key environment variables:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=academies_saas
DB_USERNAME=root
DB_PASSWORD=

STRIPE_KEY=your_stripe_key
STRIPE_SECRET=your_stripe_secret
STRIPE_WEBHOOK_SECRET=your_webhook_secret
```

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Add tests
5. Submit a pull request

## License

This project is licensed under the MIT License.