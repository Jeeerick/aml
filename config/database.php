<?php
// Database configuration
$host = 'localhost';
$dbname = 'aml_db';
$username = 'root';
$password = '';

// Create connection
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Set timezone
date_default_timezone_set('Asia/Manila');

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Function to automatically update item progress based on dates
function updateItemProgress($pdo) {
    $currentDate = date('Y-m-d');
    
    // Update items that should be "Open (delay)"
    $stmt = $pdo->prepare("
        UPDATE items 
        SET progress = 'Open (delay)' 
        WHERE progress = 'Open (on time)' 
        AND due_date < ? 
        AND due_date IS NOT NULL
        AND (closed_date IS NULL OR closed_date > due_date)
    ");
    $stmt->execute([$currentDate]);
    
    // Update items that should be "Open (on time)"
    $stmt = $pdo->prepare("
        UPDATE items 
        SET progress = 'Open (on time)' 
        WHERE progress = 'Open (delay)' 
        AND (due_date >= ? OR due_date IS NULL)
        AND closed_date IS NULL
    ");
    $stmt->execute([$currentDate]);
    
    // Update items that should be "Closed" (when closed_date is set)
    $stmt = $pdo->prepare("
        UPDATE items 
        SET progress = 'Closed' 
        WHERE closed_date IS NOT NULL 
        AND progress != 'Closed'
    ");
    $stmt->execute();
}

// Call the function to update progress
updateItemProgress($pdo);
?>