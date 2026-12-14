# ERD — RentRide Database Schema

Diagram relasi entitas untuk database MySQL 8.0 aplikasi **RentRide**.

```mermaid
erDiagram
    USERS {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at
        varchar password
        varchar remember_token
        enum role "customer|admin|staff"
        varchar phone
        text address
        varchar id_card_number
        varchar profile_photo
        boolean is_active
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }

    VEHICLE_CATEGORIES {
        bigint id PK
        varchar name UK
        text description
        timestamp created_at
        timestamp updated_at
    }

    VEHICLES {
        bigint id PK
        bigint category_id FK
        varchar name
        varchar brand
        varchar type
        int production_year
        varchar plate_number UK
        int passenger_capacity
        varchar transmission
        varchar fuel_type
        decimal price_per_day
        text description
        enum status "available|maintenance|inactive"
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }

    VEHICLE_IMAGES {
        bigint id PK
        bigint vehicle_id FK
        varchar image_path
        boolean is_primary
        timestamp created_at
        timestamp updated_at
    }

    BOOKINGS {
        bigint id PK
        bigint user_id FK
        bigint vehicle_id FK
        varchar booking_code UK
        date start_date
        date end_date
        int total_days
        decimal price_per_day
        decimal total_price
        enum status "awaiting_payment|pending|confirmed|cancelled|completed"
        timestamp expires_at
        text notes
        timestamp created_at
        timestamp updated_at
    }

    PAYMENTS {
        bigint id PK
        bigint booking_id FK
        decimal amount
        varchar payment_method
        varchar proof_path
        timestamp paid_at
        bigint verified_by FK
        timestamp verified_at
        text rejection_reason
        enum status "pending|verified|rejected"
        timestamp created_at
        timestamp updated_at
    }

    RENTALS {
        bigint id PK
        bigint booking_id FK,UK
        bigint pickup_staff_id FK
        bigint return_staff_id FK
        boolean identity_verified
        timestamp pickup_at
        timestamp expected_return_at
        timestamp actual_return_at
        enum status "scheduled|ongoing|returned"
        text notes
        timestamp created_at
        timestamp updated_at
    }

    INSPECTIONS {
        bigint id PK
        bigint rental_id FK
        bigint staff_id FK
        enum inspection_type "pre_rental|post_rental"
        text physical_condition
        varchar fuel_level
        text accessories
        text damage_notes
        timestamp inspected_at
        timestamp created_at
        timestamp updated_at
    }

    INSPECTION_IMAGES {
        bigint id PK
        bigint inspection_id FK
        varchar image_path
        timestamp created_at
        timestamp updated_at
    }

    ADDITIONAL_CHARGES {
        bigint id PK
        bigint rental_id FK
        bigint staff_id FK
        varchar charge_type
        text description
        decimal amount
        boolean is_paid
        varchar payment_method
        timestamp paid_at
        timestamp created_at
        timestamp updated_at
    }

    REVIEWS {
        bigint id PK
        bigint user_id FK
        bigint rental_id FK,UK
        int rating
        text comment
        timestamp created_at
        timestamp updated_at
    }

    SETTINGS {
        bigint id PK
        varchar setting_key UK
        text setting_value
        timestamp created_at
        timestamp updated_at
    }

    USERS ||--o{ BOOKINGS : creates
    VEHICLE_CATEGORIES ||--o{ VEHICLES : categorizes
    VEHICLES ||--o{ VEHICLE_IMAGES : has
    VEHICLES ||--o{ BOOKINGS : receives

    BOOKINGS ||--o{ PAYMENTS : has
    USERS o|--o{ PAYMENTS : verifies

    BOOKINGS ||--o| RENTALS : generates
    USERS o|--o{ RENTALS : "handles pickup"
    USERS o|--o{ RENTALS : "handles return"

    RENTALS ||--o{ INSPECTIONS : has
    USERS ||--o{ INSPECTIONS : performs
    INSPECTIONS ||--o{ INSPECTION_IMAGES : contains

    RENTALS ||--o{ ADDITIONAL_CHARGES : incurs
    USERS ||--o{ ADDITIONAL_CHARGES : records

    USERS ||--o{ REVIEWS : writes
    RENTALS ||--o| REVIEWS : receives
```

## Referensi Nilai Enum & Kolom Standar

| Tabel | Kolom | Nilai yang Diizinkan / Standar |
|---|---|---|
| `users` | `role` | `customer`, `admin`, `staff` |
| `vehicles` | `status` | `available`, `maintenance`, `inactive` |
| `vehicles` | `transmission` | `manual`, `automatic` |
| `vehicles` | `fuel_type` | `bensin`, `diesel`, `listrik`, `hybrid` |
| `bookings` | `status` | `awaiting_payment`, `pending`, `confirmed`, `cancelled`, `completed` |
| `payments` | `status` | `pending`, `verified`, `rejected` |
| `payments` | `payment_method` | `bank_transfer` (MVP) |
| `rentals` | `status` | `scheduled`, `ongoing`, `returned` |
| `inspections` | `inspection_type` | `pre_rental`, `post_rental` |
| `additional_charges` | `charge_type` | `late_fee`, `damage_fee`, `fuel_fee`, `other` |

## Catatan Integritas & Relasi

- `rentals.booking_id` dan `reviews.rental_id` bersifat **UNIQUE (`UK`)** untuk menegakkan relasi 1-to-0..1 di level database.
- `users` dan `vehicles` menggunakan **soft delete (`deleted_at`)** agar histori `bookings`, `payments`, dan `rentals` tetap terjaga.
- `rentals` memisahkan `pickup_staff_id` dan `return_staff_id` (nullable saat masih `scheduled` / `ongoing`) karena petugas serah terima dan pengembalian dapat berbeda.
- `bookings.expires_at` menyimpan batas waktu unggah bukti pembayaran agar booking yang tidak dibayar dapat dibatalkan otomatis (*auto-cancel*).
- `additional_charges` mencatat status pelunasan (`is_paid`, `paid_at`, `payment_method`) untuk perhitungan pendapatan yang akurat.
- `reviews` disiapkan pada skema database, sedangkan fitur antarmukanya dijadwalkan pada tahap pasca-MVP (lihat `.ai/PRD.md`).
