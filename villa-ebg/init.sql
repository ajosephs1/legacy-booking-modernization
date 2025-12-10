CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(255) NOT NULL,
    party_size INT NOT NULL,
    event_name VARCHAR(255) NOT NULL,
    booking_date DATE NOT NULL,
    status VARCHAR(50) DEFAULT 'confirmed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO
    bookings (
        customer_name,
        party_size,
        event_name,
        booking_date,
        status
    )
VALUES (
        'Andrea Iniesta',
        4,
        'Vacation',
        '2025-12-23',
        'confirmed'
    ),
    (
        'Mark Cuban',
        1,
        'Business Conference',
        '2025-12-5',
        'confirmed'
    ),
    (
        'John Doe',
        2,
        'Vacation',
        '2025-12-7',
        'pending'
    )