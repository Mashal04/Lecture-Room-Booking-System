-- Real timetable for BCE-1, BCE-3, BCE-5 and BCE-7 (from CE.pdf, generated 25/09/2026).
-- It is safe to run again. It only loads lecture rooms; lab sessions are left out.
-- WARNING: it removes the demo rooms (LH-1, LH-2, LH-3, Seminar Hall) and any bookings made in them.

CREATE TABLE IF NOT EXISTS timetable (
    id         SERIAL PRIMARY KEY,
    room_name  VARCHAR(50) NOT NULL REFERENCES rooms(name) ON UPDATE CASCADE,
    weekday    SMALLINT NOT NULL CHECK (weekday BETWEEN 1 AND 7),  -- 1=Monday ... 7=Sunday
    start_time TIME NOT NULL,
    end_time   TIME NOT NULL,
    course     VARCHAR(100) NOT NULL,
    instructor VARCHAR(100),
    CHECK (end_time > start_time)
);
CREATE INDEX IF NOT EXISTS idx_timetable_room_day ON timetable(room_name, weekday);

DELETE FROM timetable;
DELETE FROM bookings WHERE room_id IN (SELECT id FROM rooms WHERE name IN ('LH-1','LH-2','LH-3','Seminar Hall'));
DELETE FROM rooms WHERE name IN ('LH-1','LH-2','LH-3','Seminar Hall');

-- Capacity is a placeholder (60); change it per room if you know the real number.
INSERT INTO rooms (name, capacity) VALUES
    ('F-01', 60), ('F-02', 60), ('F-09', 60), ('F-11', 60), ('F-13', 60), ('F-15', 60),
    ('G-01', 60), ('G-11', 60), ('G-12', 60),
    ('302', 60), ('303', 60), ('304', 60), ('305', 60),
    ('409', 60), ('410', 60), ('411', 60)
ON CONFLICT (name) DO NOTHING;

INSERT INTO timetable (room_name, weekday, start_time, end_time, course, instructor) VALUES
    ('F-01', 1, '11:30', '13:00', 'Calculus and Analytic Geometry (BCE-1)', 'Ms. Nadia Rehman'),
    ('G-12', 1, '13:30', '15:30', 'Applied Physics (BCE-1)', 'Dr. Muhammad Kamran'),
    ('G-11', 2, '08:30', '10:00', 'Calculus and Analytic Geometry (BCE-1)', 'Ms. Nadia Rehman'),
    ('F-15', 2, '13:30', '15:30', 'Intro. to Chemistry (BCE-1)', 'Dr. Muhammad Ali Mohsin'),
    ('G-11', 3, '08:30', '10:00', 'Discrete Mathematics (BCE-1)', 'Dr. Yasir Bashir'),
    ('G-11', 4, '13:30', '15:00', 'Functional English (BCE-1)', 'Ms. Kaamla Rafaqat'),
    ('G-11', 4, '15:00', '16:30', 'Functional English (BCE-1)', 'Ms. Kaamla Rafaqat'),
    ('G-01', 5, '08:30', '10:30', 'App. of ICT (BCE-1)', 'Dr. Sajjad Ali Haider'),
    ('G-12', 5, '10:30', '12:00', 'Discrete Mathematics (BCE-1)', 'Dr. Yasir Bashir'),
    ('411', 2, '10:00', '11:30', 'Digital Logic Design (BCE-3)', 'Dr. Nadia Nawaz'),
    ('409', 2, '11:30', '13:00', 'Differential Equations (BCE-3)', 'Dr. Sarfraz Nawaz Malik'),
    ('F-02', 3, '08:30', '10:00', 'Electronic Devices and Circuits (BCE-3)', 'Dr. Maliha Amjad'),
    ('411', 4, '08:30', '10:00', 'Digital Logic Design (BCE-3)', 'Dr. Nadia Nawaz'),
    ('F-13', 4, '10:00', '11:30', 'Software Engg (BCE-3)', 'Mr. Riaz Hussain Junejo'),
    ('F-13', 4, '11:30', '13:00', 'OOP (BCE-3)', 'Dr. Hafiz Muhammad Omer Chughtai'),
    ('F-11', 4, '15:00', '16:30', 'Differential Equations (BCE-3)', 'Dr. Sarfraz Nawaz Malik'),
    ('F-11', 5, '08:30', '10:00', 'Electronic Devices and Circuits (BCE-3)', 'Dr. Maliha Amjad'),
    ('F-11', 5, '10:00', '11:30', 'OOP (BCE-3)', 'Dr. Hafiz Muhammad Omer Chughtai'),
    ('F-11', 5, '11:30', '13:00', 'Software Engg (BCE-3)', 'Mr. Riaz Hussain Junejo'),
    ('F-09', 1, '11:30', '13:00', 'Digital System Design (BCE-5)', 'Mr. Muhammad Kamran Fiaz'),
    ('F-13', 1, '13:30', '15:00', 'Micro. Sys. and Interfacing (BCE-5)', 'Mr. Ali Roman'),
    ('F-09', 1, '15:00', '16:30', 'Digital System Design (BCE-5)', 'Mr. Muhammad Kamran Fiaz'),
    ('G-01', 2, '08:30', '10:00', 'Digital Signal Processing (BCE-5)', 'Syeda Amna Mahbub'),
    ('F-13', 2, '14:30', '16:30', 'Numerical Computations (BCE-5)', 'Dr. Raheem Gul'),
    ('302', 3, '08:30', '10:00', 'Signals and Systems (BCE-5)', 'Syeda Amna Mahbub'),
    ('410', 4, '08:30', '10:00', 'Digital Signal Processing (BCE-5)', 'Syeda Amna Mahbub'),
    ('F-11', 4, '10:00', '11:30', 'Micro. Sys. and Interfacing (BCE-5)', 'Mr. Ali Roman'),
    ('303', 5, '11:30', '13:00', 'Signals and Systems (BCE-5)', 'Syeda Amna Mahbub'),
    ('F-13', 5, '14:30', '16:30', 'Operating Systems (BCE-5)', 'Dr. Maliha Amjad'),
    ('F-11', 1, '08:30', '10:30', 'Fund of Engg Eco (BCE-7)', 'Dr. Muhammad Iqbal'),
    ('F-11', 1, '10:30', '12:30', 'Web Technologies (BCE-7)', 'Mr. Riaz Hussain Junejo'),
    ('304', 2, '08:30', '10:00', 'Project Planning and Mgt (BCE-7)', 'Dr. Syed Sikandar Wali'),
    ('304', 2, '10:00', '11:30', 'Neural Networks (BCE-7)', 'Dr. Muhammad Adeel Akram'),
    ('305', 4, '10:30', '12:30', 'Civics and Community Engagement (BCE-7)', 'Ms. Aatiqa Hasrat'),
    ('F-13', 4, '15:00', '16:30', 'Neural Networks (BCE-7)', 'Dr. Muhammad Adeel Akram'),
    ('F-15', 5, '10:30', '12:00', 'Project Planning and Mgt (BCE-7)', 'Dr. Syed Sikandar Wali');





	-- Real instructors from the timetable as professor logins.
-- Every account gets the password: password123 (same as the demo CR). Change it before any real use.
-- Needs seed.sql to have been run already. Safe to run again: existing emails are skipped.

INSERT INTO users (name, email, password_hash, role)
SELECT v.name, v.email, (SELECT password_hash FROM users WHERE email = 'cr@demo.edu'), 'professor'
FROM (VALUES
        ('Ms. Nadia Rehman', 'nadia.rehman@demo.edu'),
        ('Dr. Muhammad Kamran', 'muhammad.kamran@demo.edu'),
        ('Dr. Muhammad Ali Mohsin', 'muhammad.ali.mohsin@demo.edu'),
        ('Dr. Yasir Bashir', 'yasir.bashir@demo.edu'),
        ('Mr. Riaz Hussain Junejo', 'riaz.hussain.junejo@demo.edu'),
        ('Ms. Kaamla Rafaqat', 'kaamla.rafaqat@demo.edu'),
        ('Dr. Sajjad Ali Haider', 'sajjad.ali.haider@demo.edu'),
        ('Dr. Maliha Amjad', 'maliha.amjad@demo.edu'),
        ('Dr. Sarfraz Nawaz Malik', 'sarfraz.nawaz.malik@demo.edu'),
        ('Dr. Hafiz Muhammad Omer Chughtai', 'hafiz.muhammad.omer.chughtai@demo.edu'),
        ('Dr. Nadia Nawaz', 'nadia.nawaz@demo.edu'),
        ('Mr. Adnan Saleem Mughal', 'adnan.saleem.mughal@demo.edu'),
        ('Syeda Amna Mahbub', 'syeda.amna.mahbub@demo.edu'),
        ('Mr. Ali Roman', 'ali.roman@demo.edu'),
        ('Mr. Muhammad Kamran Fiaz', 'muhammad.kamran.fiaz@demo.edu'),
        ('Dr. Raheem Gul', 'raheem.gul@demo.edu'),
        ('Dr. Muhammad Iqbal', 'muhammad.iqbal@demo.edu'),
        ('Dr. Syed Sikandar Wali', 'syed.sikandar.wali@demo.edu'),
        ('Dr. Muhammad Adeel Akram', 'muhammad.adeel.akram@demo.edu'),
        ('Mr. Muhammad Ali', 'muhammad.ali@demo.edu'),
        ('Ms. Aatiqa Hasrat', 'aatiqa.hasrat@demo.edu')
) AS v(name, email)
ON CONFLICT (email) DO NOTHING;


-- One CR login per semester. Password for all: password123 (same as the demo CR).
-- Needs seed.sql to have been run already. Safe to run again.

INSERT INTO users (name, email, password_hash, role)
SELECT v.name, v.email, (SELECT password_hash FROM users WHERE email = 'cr@demo.edu'), 'cr'
FROM (VALUES
    ('CR BCE-1', 'cr.bce1@demo.edu'),
    ('CR BCE-3', 'cr.bce3@demo.edu'),
    ('CR BCE-5', 'cr.bce5@demo.edu'),
    ('CR BCE-7', 'cr.bce7@demo.edu')
) AS v(name, email)
ON CONFLICT (email) DO NOTHING;

UPDATE users
SET name = 'Dr. Riaz Junejo', email = 'riaz.junejo@demo.edu'
WHERE email = 'riaz.hussain.junejo@demo.edu';