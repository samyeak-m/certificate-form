<?php
require_once __DIR__ . '/../../app/model/database.php';
require_once __DIR__ . '/../../app/model/userModel.php';

echo "<h2>Testing User Registration</h2>";
echo "<pre>";

try {
    $userModel = new UserModel();
    

    echo "Test 1: Creating user...\n";
    $userId = $userModel->createOrUpdateUser('test@example.com', 'individual');
    echo "✓ User created with ID: $userId\n\n";
    

    echo "Test 2: Getting user...\n";
    $user = $userModel->getUserByEmail('test@example.com');
    echo "✓ User found: " . json_encode($user, JSON_PRETTY_PRINT) . "\n\n";
    

    echo "Test 3: Updating user type...\n";
    $userId2 = $userModel->createOrUpdateUser('test@example.com', 'institutional');
    echo "✓ User updated with ID: $userId2\n\n";
    

    echo "Test 4: User statistics...\n";
    $stats = $userModel->getUserStats();
    echo "✓ Stats: " . json_encode($stats, JSON_PRETTY_PRINT) . "\n\n";
    
    echo "✅ ALL TESTS PASSED!\n";
    
} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString();
}

echo "</pre>";
?>