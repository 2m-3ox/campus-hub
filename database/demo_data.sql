-- Optional demo activity for the public demo (fictional data only).
-- Import AFTER schema.sql. Dates are relative to the import day, so the
-- room calendar and admin analytics have something to show.
-- The three extra students cannot log in (their password field is not a valid hash).

INSERT INTO users (name, email, password, role) VALUES
('Aina Rahman',  'aina@campushub.demo',  '!demo-no-login', 'student'),
('Daniel Lim',   'daniel@campushub.demo','!demo-no-login', 'student'),
('Priya Nair',   'priya@campushub.demo', '!demo-no-login', 'student');

SET @s1 = (SELECT id FROM users WHERE email = 'student@campushub.demo');
SET @s2 = (SELECT id FROM users WHERE email = 'aina@campushub.demo');
SET @s3 = (SELECT id FROM users WHERE email = 'daniel@campushub.demo');
SET @s4 = (SELECT id FROM users WHERE email = 'priya@campushub.demo');

INSERT INTO bookings (user_id, room_id, date, start_time, end_time, purpose, status, seen) VALUES
(@s2, 3, CURDATE() - INTERVAL 20 DAY, '10:00', '12:00', 'Group study',            'approved', 1),
(@s3, 3, CURDATE() - INTERVAL 18 DAY, '14:00', '16:00', 'FYP meeting',            'approved', 1),
(@s4, 9, CURDATE() - INTERVAL 15 DAY, '09:00', '10:00', 'Club committee meeting', 'approved', 1),
(@s2, 1, CURDATE() - INTERVAL 12 DAY, '10:00', '11:00', 'Tutorial practice',      'rejected', 1),
(@s1, 3, CURDATE() - INTERVAL 10 DAY, '14:00', '15:00', 'Assignment discussion',  'approved', 1),
(@s3, 8, CURDATE() - INTERVAL 8 DAY,  '11:00', '13:00', 'Revision session',       'approved', 1),
(@s4, 3, CURDATE() - INTERVAL 6 DAY,  '10:00', '12:00', 'Group study',            'approved', 1),
(@s2, 5, CURDATE() - INTERVAL 4 DAY,  '15:00', '16:00', 'Presentation rehearsal', 'approved', 1),
(@s3, 9, CURDATE() - INTERVAL 2 DAY,  '14:00', '15:00', 'Society planning',       'rejected', 1),
(@s1, 3, CURDATE() + INTERVAL 1 DAY,  '10:00', '12:00', 'FYP group work',         'approved', 1),
(@s2, 8, CURDATE() + INTERVAL 1 DAY,  '14:00', '16:00', 'Revision session',       'pending',  0),
(@s4, 1, CURDATE() + INTERVAL 2 DAY,  '09:00', '10:00', 'Lab report write-up',    'pending',  0),
(@s3, 3, CURDATE() + INTERVAL 3 DAY,  '14:00', '15:00', 'Coding practice',        'approved', 1),
(@s2, 9, CURDATE() + INTERVAL 4 DAY,  '11:00', '12:00', 'Interview practice',     'pending',  0);

INSERT INTO reports (user_id, title, description, image, status, created_at) VALUES
(@s2, 'Projector not working in T201', 'The projector does not turn on.',          '', 'resolved', NOW() - INTERVAL 14 DAY),
(@s3, 'Air-conditioning too cold in library pod', 'Temperature cannot be adjusted.', '', 'resolved', NOW() - INTERVAL 9 DAY),
(@s4, 'Broken chair in R201', 'One chair at the back row is broken.',            '', 'pending',  NOW() - INTERVAL 5 DAY),
(@s1, 'Wi-Fi drops in Academic Block', 'Connection drops every few minutes.',     '', 'open',     NOW() - INTERVAL 1 DAY);

INSERT INTO feedback (user_id, subject, message, image, rating, created_at) VALUES
(@s2, 'Easy booking', 'Booking a room only takes a minute.', '', 5, NOW() - INTERVAL 7 DAY),
(@s3, 'Calendar view', 'Seeing free slots for the week helps a lot.', '', 5, NOW() - INTERVAL 3 DAY),
(@s4, 'Notifications', 'Would like an email when a booking is approved.', '', 4, NOW() - INTERVAL 2 DAY);
