-- Sample data for FitZone Fitness Center
-- Run this AFTER database.sql. Every sample account uses the password: password
-- User IDs are looked up by username, so this works whatever IDs MySQL assigns.
-- Class and session dates are set relative to today so the demo always has upcoming items.

USE fitzone_db;

-- Users (staff and customers)
INSERT INTO users (username, email, password, full_name, phone, role) VALUES
('john_doe', 'john@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Doe', '555-0101', 'customer'),
('sarah_smith', 'sarah@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sarah Smith', '555-0102', 'customer'),
('mike_trainer', 'mike@fitzone.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Mike Johnson', '555-0103', 'staff'),
('lisa_trainer', 'lisa@fitzone.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Lisa Williams', '555-0104', 'staff');

SET @john  = (SELECT id FROM users WHERE username = 'john_doe');
SET @sarah = (SELECT id FROM users WHERE username = 'sarah_smith');
SET @mike  = (SELECT id FROM users WHERE username = 'mike_trainer');
SET @lisa  = (SELECT id FROM users WHERE username = 'lisa_trainer');

-- Trainers
INSERT INTO trainers (user_id, specialization, experience_years, certification, hourly_rate) VALUES
(@mike, 'Strength Training', 5, 'NASM Certified Personal Trainer', 50.00),
(@lisa, 'Yoga and Flexibility', 8, 'RYT 500 Yoga Instructor', 45.00);

SET @t_mike = (SELECT id FROM trainers WHERE user_id = @mike);
SET @t_lisa = (SELECT id FROM trainers WHERE user_id = @lisa);

-- Classes
INSERT INTO classes (name, description, instructor_id, schedule, duration, capacity, price) VALUES
('Morning Yoga', 'Start your day with energizing yoga flow', @lisa, TIMESTAMP(CURDATE() + INTERVAL 3 DAY, '07:00:00'), 60, 20, 15.00),
('HIIT Workout', 'High-intensity interval training for all levels', @mike, TIMESTAMP(CURDATE() + INTERVAL 3 DAY, '18:00:00'), 45, 15, 20.00),
('Strength Training', 'Build muscle and improve strength', @mike, TIMESTAMP(CURDATE() + INTERVAL 4 DAY, '17:00:00'), 60, 12, 25.00);

SET @c_yoga     = (SELECT id FROM classes WHERE name = 'Morning Yoga');
SET @c_hiit     = (SELECT id FROM classes WHERE name = 'HIIT Workout');
SET @c_strength = (SELECT id FROM classes WHERE name = 'Strength Training');

-- Class registrations
INSERT INTO class_registrations (user_id, class_id, status) VALUES
(@john, @c_yoga, 'confirmed'),
(@sarah, @c_hiit, 'confirmed'),
(@john, @c_strength, 'pending');

-- Trainer sessions
INSERT INTO trainer_sessions (user_id, trainer_id, session_date, session_time, duration, status) VALUES
(@john, @t_mike, CURDATE() + INTERVAL 5 DAY, '14:00:00', 60, 'confirmed'),
(@sarah, @t_lisa, CURDATE() + INTERVAL 6 DAY, '15:00:00', 60, 'pending');

-- User memberships (membership IDs 1-3 are created by database.sql)
INSERT INTO user_memberships (user_id, membership_id, start_date, end_date, status) VALUES
(@john, (SELECT id FROM memberships WHERE name = 'Premium'), CURDATE(), CURDATE() + INTERVAL 30 DAY, 'active'),
(@sarah, (SELECT id FROM memberships WHERE name = 'Basic'), CURDATE(), CURDATE() + INTERVAL 30 DAY, 'active');

-- Blog posts
INSERT INTO blog_posts (title, content, author_id, category, status) VALUES
('10 Tips for Better Workout Results', 'Here are our top tips for maximizing your workout results...', @mike, 'Fitness Tips', 'published'),
('The Importance of Proper Nutrition', 'Learn how proper nutrition can enhance your fitness journey...', @lisa, 'Nutrition', 'published');

-- Contact queries
INSERT INTO contact_queries (user_id, name, email, subject, message, status) VALUES
(@john, 'John Doe', 'john@example.com', 'Membership Question', 'I have a question about upgrading my membership...', 'pending'),
(NULL, 'New Customer', 'new@example.com', 'General Inquiry', 'I would like to know more about your services...', 'pending');
