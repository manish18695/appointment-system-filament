# Time Scheduling System — Laravel + Filament

A full-featured appointment/slot scheduling admin panel built with **Laravel 12** and **Filament v5**, supporting services, opening hours, breaks, holidays, capacity management, and a public booking API.

---

## Setup Instructions

### Prerequisites
- PHP 8.2+
- Composer
- Node.js & NPM
- MySQL or SQLite

### Steps

```bash
# 1. Clone the repository
git clone <your-repo-url>
cd appointment-system

# 2. Install PHP dependencies
composer install

# 3. Install Node dependencies
npm install && npm run build

# 4. Copy and configure environment
cp .env.example .env
php artisan key:generate

# 5. Configure your database in .env
# For SQLite (easiest for testing):
DB_CONNECTION=sqlite
# Then create the file:
touch database/database.sqlite

# For MySQL:
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=appointment_system
# DB_USERNAME=root
# DB_PASSWORD=secret

# 6. Run migrations
php artisan migrate

# 7. Seed the database with sample data
php artisan db:seed

# 8. Create a Filament admin user
php artisan make:filament-user

# 9. (Optional) For email notifications, configure mail in .env
# and start the queue worker:
php artisan queue:work

# 10. Start the development server
php artisan serve
```

Visit `http://localhost:8000/admin` to access the Filament admin panel.

---

## API Testing

### Get Available Slots

```bash
curl -X GET "http://localhost:8000/api/slots?service_id=1&date=2025-10-15" \
  -H "Accept: application/json"
```

**Response:**
```json
{
  "data": {
    "service_id": 1,
    "service_name": "Haircut",
    "date": "2025-10-15",
    "slots": [
      {
        "start_time": "09:00",
        "end_time": "09:30",
        "available_capacity": 2,
        "total_capacity": 3
      }
    ]
  }
}
```

### Make a Booking

```bash
curl -X POST "http://localhost:8000/api/bookings" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "John Doe",
    "email": "john@example.com",
    "service_id": 1,
    "slot_start_time": "2025-10-15 09:00:00"
  }'
```

**Success Response (201):**
```json
{
  "message": "Booking confirmed.",
  "data": {
    "id": 42,
    "booking_reference": "BK-A1B2C3",
    "name": "John Doe",
    "email": "john@example.com",
    "service": "Haircut",
    "slot_start_time": "2025-10-15 09:00:00",
    "slot_end_time": "2025-10-15 09:30:00",
    "status": "confirmed"
  }
}
```

**Error Responses:**
- `404` — Service not found
- `409` — Slot is full or conflict
- `422` — Validation error (missing fields, invalid slot time, holiday, break time, outside hours)

---

## Architecture Decisions

### Slot Generation Logic
Slot generation is encapsulated in `App\Services\SlotGeneratorService`. Given a service, date, and its related opening hours, breaks, holidays, buffer time, and existing bookings, the service computes all theoretically possible slots by stepping through the opening window in increments of `(service duration + buffer time)`. It then filters out slots that overlap with any break period and checks remaining capacity (max_capacity minus confirmed bookings for that slot). This separation keeps controllers thin and makes the core logic independently testable.

### Booking Validation
Booking requests use a dedicated `StoreBookingRequest` Form Request class for structural validation (required fields, types). Business-rule validation (slot existence, holiday check, break overlap, capacity) happens inside a database transaction in `BookingService::createBooking()`. This two-layer approach separates input sanity from domain logic.

### Race Condition Handling (Tier 3)
To prevent double-booking the last slot, the booking transaction uses `SELECT ... FOR UPDATE` via Eloquent's `lockForUpdate()` on the bookings count query. This ensures that two concurrent requests cannot both read "1 spot left" and both succeed — the second transaction will wait for the first to commit, then re-read the (now zero) capacity and return a 409 conflict.

### Trade-offs
- **SQLite vs MySQL:** SQLite is used as the default for zero-config setup; MySQL is recommended for production due to better `FOR UPDATE` lock semantics.
- **No caching on slots:** Slot generation is computed fresh on every API call for correctness. For high-traffic services, caching with cache tags (invalidated on booking write) would be a worthwhile optimization.
- **Eager loading:** All Filament resource queries and API queries use `with()` to avoid N+1 issues across service→openingHours→breaks→holidays→bookings relationships.

---

## Project Structure

```
app/
├── Filament/
│   ├── Resources/          # Filament CRUD resources (Service, OpeningHour, Break, Holiday, Booking)
│   └── Widgets/            # Dashboard widgets (BookingStats)
├── Http/
│   ├── Controllers/Api/    # SlotController, BookingController
│   └── Requests/           # StoreBookingRequest
├── Models/                 # Service, OpeningHour, Break, Holiday, Booking
└── Services/               # SlotGeneratorService, BookingService
database/
├── migrations/
├── seeders/
└── factories/
```
