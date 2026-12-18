<?php

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;
use App\Core\TwoFactorRecovery;
use App\Models\User;

echo "=== 2FA RECOVERY CODES VERIFICATION TEST ===\n";

Database::connect(
    config('db.host', '127.0.0.1'),
    config('db.port', '3306'),
    config('db.database', ''),
    config('db.username', 'root'),
    config('db.password', '')
);

$email = '2fa_recov_' . time() . '@test.com';
$password = 'Secret123!';
$recovery = TwoFactorRecovery::generate(8);

$userId = User::create([
    'name' => '2FA Recovery Test User',
    'email' => $email,
    'password' => password_hash($password, PASSWORD_DEFAULT),
    'role' => 'cashier',
    'is_active' => 1,
    'two_factor_secret' => 'JBSWY3DPEHPK3PXP', // standard test secret
    'two_factor_enabled' => 1,
    'two_factor_recovery_codes' => json_encode($recovery['hashed']),
]);

echo "[1/5] User created with 2FA and 8 recovery codes... PASS\n";

// Step 1: Login attempt requires 2FA
$res = Auth::attemptResult($email, $password);
if (!$res['needs_2fa']) {
    echo "FAILED: Expected needs_2fa to be true\n";
    exit(1);
}
echo "[2/5] Login password challenge triggered 2FA challenge... PASS\n";

// Step 2: Test invalid recovery code
$invalidCheck = Auth::verifyTwoFactor('INVALID-CODE');
if ($invalidCheck) {
    echo "FAILED: Invalid recovery code should have been rejected\n";
    exit(1);
}
echo "[3/5] Invalid recovery code rejected... PASS\n";

// Step 3: Test valid recovery code with lowercase and no hyphen
$firstPlain = $recovery['plain'][0];
$testInput = strtolower(str_replace('-', '', $firstPlain)); // e.g. b4c98f21
$validCheck = Auth::verifyTwoFactor($testInput);
if (!$validCheck || !Auth::check()) {
    echo "FAILED: Valid recovery code should have passed and logged in\n";
    exit(1);
}
echo "[4/5] Valid recovery code accepted, user logged in... PASS\n";

// Step 4: Verify recovery code was consumed and only 7 remain
$userRow = User::find($userId);
$remainingCodes = json_decode((string) $userRow['two_factor_recovery_codes'], true);
if (count($remainingCodes) !== 7) {
    echo "FAILED: Expected 7 remaining codes, found " . count($remainingCodes) . "\n";
    exit(1);
}

// Step 5: Verify the same code cannot be reused
Auth::logout();
$res2 = Auth::attemptResult($email, $password);
$reusedCheck = Auth::verifyTwoFactor($testInput);
if ($reusedCheck) {
    echo "FAILED: Already consumed code was accepted\n";
    exit(1);
}
echo "[5/5] Reused recovery code was rejected... PASS\n";

// Cleanup
Database::pdo()->exec("DELETE FROM users WHERE id = {$userId}");
echo ">>> ALL 5 2FA RECOVERY TESTS PASSED! <<<\n";
