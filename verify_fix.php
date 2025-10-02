<?php
require_once 'config.php';

// Test CSRF validation directly
echo "🔒 CSRF Fix Verification\n";
echo str_repeat("=", 40) . "\n";

// Test 1: Generate token
echo "Test 1: Token Generation\n";
$token = generateCSRFToken();
echo "✅ Token generated: " . substr($token, 0, 10) . "...\n";
echo "✅ Token length: " . strlen($token) . " characters\n\n";

// Test 2: Valid token validation
echo "Test 2: Valid Token Validation\n";
$_SESSION['csrf_token'] = $token;
if (validateCSRFToken($token)) {
    echo "✅ Valid token correctly accepted\n";
} else {
    echo "❌ Valid token incorrectly rejected\n";
}

// Test 3: Invalid token validation
echo "\nTest 3: Invalid Token Validation\n";
if (!validateCSRFToken('invalid_token_123')) {
    echo "✅ Invalid token correctly rejected\n";
} else {
    echo "❌ Invalid token incorrectly accepted\n";
}

// Test 4: Check session
echo "\nTest 4: Session State\n";
echo "✅ Session ID: " . session_id() . "\n";
echo "✅ CSRF token in session: " . (isset($_SESSION['csrf_token']) ? 'Yes' : 'No') . "\n";

// Test 5: API CSRF check simulation
echo "\nTest 5: API CSRF Validation Simulation\n";
$_POST['csrf_token'] = $token;
$_SERVER['REQUEST_METHOD'] = 'POST';

if (validateCSRFToken($_POST['csrf_token'])) {
    echo "✅ API CSRF validation would pass\n";
} else {
    echo "❌ API CSRF validation would fail\n";
}

echo "\n" . str_repeat("=", 40) . "\n";
echo "🎉 CSRF Fix Verification Complete!\n";
echo "\nTo test in browser:\n";
echo "• Open: http://localhost/task_scheduler/csrf_test.php\n";
echo "• Open: http://localhost/task_scheduler/index.php\n";
echo "\nThe 'Invalid CSRF token' error should now be resolved.\n";
?>