-- Optional starter data for a new Eduloopers installation.
-- Import schema.mysql.sql first, then this file.
USE eduloopers;

INSERT INTO academic_years (title, starts_on, ends_on, is_current)
SELECT '2026-2027', '2026-04-01', '2027-03-31', 1
WHERE NOT EXISTS (SELECT 1 FROM academic_years);

INSERT INTO classes (name, section, room)
SELECT 'Class 1', 'A', 'Room 1'
WHERE NOT EXISTS (SELECT 1 FROM classes WHERE name='Class 1' AND section='A');

INSERT INTO classes (name, section, room)
SELECT 'Class 2', 'A', 'Room 2'
WHERE NOT EXISTS (SELECT 1 FROM classes WHERE name='Class 2' AND section='A');

INSERT INTO classes (name, section, room)
SELECT 'Class 3', 'A', 'Room 3'
WHERE NOT EXISTS (SELECT 1 FROM classes WHERE name='Class 3' AND section='A');

INSERT INTO subjects (name, code)
SELECT 'English', 'ENG' WHERE NOT EXISTS (SELECT 1 FROM subjects WHERE code='ENG');
INSERT INTO subjects (name, code)
SELECT 'Mathematics', 'MATH' WHERE NOT EXISTS (SELECT 1 FROM subjects WHERE code='MATH');
INSERT INTO subjects (name, code)
SELECT 'Science', 'SCI' WHERE NOT EXISTS (SELECT 1 FROM subjects WHERE code='SCI');
INSERT INTO subjects (name, code)
SELECT 'Urdu', 'URD' WHERE NOT EXISTS (SELECT 1 FROM subjects WHERE code='URD');

INSERT INTO announcements (title, body, audience, published_at)
SELECT 'Welcome to Eduloopers', 'Your school management portal is ready for initial configuration.', 'all', NOW()
WHERE NOT EXISTS (SELECT 1 FROM announcements WHERE title='Welcome to Eduloopers');