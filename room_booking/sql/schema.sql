-- Lecture Room Booking - PostgreSQL schema
-- Run in pgAdmin / psql as a superuser (needed for the btree_gist extension):
--   createdb room_booking
--   psql -U postgres -d room_booking -f sql/schema.sql
--   psql -U postgres -d room_booking -f sql/seed.sql

CREATE EXTENSION IF NOT EXISTS btree_gist;

DROP TABLE IF EXISTS bookings CASCADE;
DROP TABLE IF EXISTS rooms CASCADE;
DROP TABLE IF EXISTS users CASCADE;

CREATE TABLE users (
    id            SERIAL PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    email         VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          VARCHAR(20)  NOT NULL CHECK (role IN ('cr', 'professor', 'office')),
    created_at    TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE TABLE rooms (
    id       SERIAL PRIMARY KEY,
    name     VARCHAR(50) NOT NULL UNIQUE,
    capacity INT NOT NULL CHECK (capacity > 0),
    location VARCHAR(100)
);

-- Status flow:
--   pending_professor -> pending_office -> approved | denied
--   pending_professor -> professor_rejected
--   (CR may cancel while pending_professor or pending_office)
CREATE TABLE bookings (
    id             SERIAL PRIMARY KEY,
    room_id        INT NOT NULL REFERENCES rooms(id),
    cr_id          INT NOT NULL REFERENCES users(id),
    professor_id   INT NOT NULL REFERENCES users(id),
    course         VARCHAR(100) NOT NULL,
    purpose        TEXT,
    booking_date   DATE NOT NULL,
    start_time     TIME NOT NULL,
    end_time       TIME NOT NULL,
    status         VARCHAR(25) NOT NULL DEFAULT 'pending_professor'
                   CHECK (status IN ('pending_professor','professor_rejected',
                                     'pending_office','approved','denied','cancelled')),
    professor_note TEXT,
    office_note    TEXT,
    created_at     TIMESTAMP NOT NULL DEFAULT NOW(),
    updated_at     TIMESTAMP NOT NULL DEFAULT NOW(),
    CHECK (end_time > start_time),
    -- Two APPROVED bookings can never overlap in the same room.
    CONSTRAINT no_overlap_approved EXCLUDE USING gist (
        room_id WITH =,
        tsrange(booking_date + start_time, booking_date + end_time) WITH &&
    ) WHERE (status = 'approved')
);

CREATE INDEX idx_bookings_status ON bookings(status);
CREATE INDEX idx_bookings_cr ON bookings(cr_id);
CREATE INDEX idx_bookings_prof ON bookings(professor_id);
