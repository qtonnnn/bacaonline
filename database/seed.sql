-- Data awal AryaBook. Jalankan setelah database/schema.sql.
-- Akun admin default: admin@aryabook.local / admin123
-- Ganti kata sandi segera setelah login pertama.

INSERT INTO genres (name, slug) VALUES
    ('Fiksi', 'fiksi'),
    ('Sastra', 'sastra'),
    ('Fantasi', 'fantasi'),
    ('Romansa', 'romansa'),
    ('Misteri', 'misteri'),
    ('Sejarah', 'sejarah'),
    ('Sains', 'sains'),
    ('Biografi', 'biografi')
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- password_hash untuk "admin123" (password_hash PHP, PASSWORD_DEFAULT/bcrypt).
INSERT INTO users (name, email, password_hash, role, membership_status)
VALUES (
    'Admin AryaBook',
    'admin@aryabook.local',
    '$2y$10$D7ou9CnUNsf39L7QCEu/huoARLdelt/VR4hE8N7aUStcwrt.5Hziq',
    'admin',
    'gratis'
)
ON DUPLICATE KEY UPDATE role = VALUES(role);
