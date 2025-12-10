<?php
// Wait for MySQL to be ready (simple retry logic)
$maxRetries = 5;
$retry = 0;
while ($retry < $maxRetries) {
    try {
        // Try connecting to mysql service
        $db = new PDO('mysql:host=mysql;dbname=bookings', 'root', 'rootroot');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        break;
    } catch (PDOException $e) {
        $retry++;
        if ($retry >= $maxRetries) {
            die("<h1>Database connection failed after $maxRetries attempts</h1><p>Error: " . htmlspecialchars($e->getMessage()) . "</p><p>Check that MySQL container is running: <code>docker ps</code></p>");
        }
        sleep(2);
    }
}

// Microservice API URL
$microserviceUrl = getenv('MICROSERVICE_URL') ?: 'http://microservice_nginx:80';
$message = '';
$messageType = '';

// Handle form submission - send to microservice
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bookingData = [
        'customerName' => $_POST['customer_name'],
        'partySize' => (int)$_POST['party_size'],
        'eventName' => $_POST['event_name'],
        'bookingDate' => $_POST['booking_date'] . ' 12:00:00',
        'status' => 'confirmed'
    ];
    
    // Call microservice API
    $ch = curl_init($microserviceUrl . '/api/bookings');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($bookingData));
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    unset($ch);
    
    if ($httpCode === 201) {
    $message = "✓ Booking created successfully via microservice!";
    $messageType = "success";
} else {
    // More detailed error info
    $errorDetails = [
        'HTTP Code' => $httpCode,
        'cURL Error' => $curlError,
        'Response' => $response,
        'URL' => $microserviceUrl . '/api/bookings'
    ];
    $message = "⚠ Error creating booking. Details: " . print_r($errorDetails, true);
    $messageType = "error";
}
    header('Location: index.php?msg=' . urlencode($message) . '&type=' . $messageType);
    exit;
}

// Display message from redirect
if (isset($_GET['msg'])) {
    $message = $_GET['msg'];
    $messageType = $_GET['type'] ?? 'info';
}

// Fetch legacy bookings from local database
$legacyBookings = $db->query("SELECT * FROM bookings ORDER BY booking_date DESC")->fetchAll();

// Fetch new bookings from microservice
$newBookings = [];
$ch = curl_init($microserviceUrl . '/api/bookings');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
unset($ch);

if ($httpCode === 200 && $response) {
    $newBookings = json_decode($response, true) ?? [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Villa EBG - Legacy Booking System</title>
    <link rel="stylesheet" href="./styles/index.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="container">
        <h1>VILLA EBG</h1>
        <p style="color: #666; margin-bottom: 20px; font-size: 14px;">
            🔄 Modernization POC: Monolith → Microservice Migration Pattern
        </p>
        <img src="./assets/ebg-villas.webp" alt="Villas in tropical landscape" class="villa_img">
        
        <?php if ($message): ?>
            <div class="message <?= $messageType ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" class="form">
            <h3>Create New Booking <span class="badge microservice">→ Microservice API</span></h3>
            <div class="form-note">
                💡 New bookings are now routed through the Symfony microservice
            </div>
            <label>
                Name
                <input type="text" name="customer_name" required>
            </label>
            <label>
                Party Size
                <input type="number" name="party_size" min="1" required>
            </label>
            <label>
                Event
                <input type="text" name="event_name" required>
            </label>
            <label>
                Date
                <input type="date" name="booking_date" required>
            </label>
            <button type="submit">Create Booking</button>
        </form>
        
        <!-- New Bookings from Microservice -->
        <div class="section-title">
            <h2>New Bookings</h2>
            <span class="badge microservice">Microservice (Symfony API)</span>
            <span class="badge" style="background: #17a2b8; color: white;">
                <?= count($newBookings) ?> total
            </span>
        </div>
        
        <?php if (empty($newBookings)): ?>
            <p style="color: #666; margin-bottom: 30px;">
                No bookings in microservice yet. Create one using the form above!
            </p>
        <?php else: ?>
            <div class="bookings">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Guests</th>
                            <th>Event</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($newBookings as $b): ?>
                            <tr>
                                <td><?= $b['id'] ?></td>
                                <td><?= htmlspecialchars($b['customerName']) ?></td>
                                <td><?= $b['partySize'] ?></td>
                                <td><?= htmlspecialchars($b['eventName']) ?></td>
                                <td><?= date('M j, Y', strtotime($b['bookingDate'])) ?></td>
                                <td><?= ucfirst($b['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        
        <!-- Legacy Bookings from Monolith -->
        <div class="section-title">
            <h2>Legacy Bookings</h2>
            <span class="badge legacy">Monolith Database</span>
            <span class="badge" style="background: #17a2b8; color: white;">
                <?= count($legacyBookings) ?> total
            </span>
        </div>
        
        <?php if (empty($legacyBookings)): ?>
            <p style="color: #666;">No legacy bookings found.</p>
        <?php else: ?>
            <div class="bookings">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Guests</th>
                            <th>Event</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($legacyBookings as $b): ?>
                            <tr>
                                <td><?= $b['id'] ?></td>
                                <td><?= htmlspecialchars($b['customer_name']) ?></td>
                                <td><?= $b['party_size'] ?></td>
                                <td><?= htmlspecialchars($b['event_name']) ?></td>
                                <td><?= date('M j, Y', strtotime($b['booking_date'])) ?></td>
                                <td><?= ucfirst($b['status']) ?></td>
                                <td><?= date('M j, Y', strtotime($b['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>