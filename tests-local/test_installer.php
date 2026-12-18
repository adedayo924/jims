<?php

declare(strict_types=1);

echo "=== INSTALLER END-TO-END TEST ===\n";

$php = 'C:\\wamp64\\bin\\php\\php8.3.28\\php.exe';
$host = '127.0.0.1';
$port = 8092;

// Start local test server
$desc = [
    0 => ['pipe', 'r'],
    1 => ['pipe', 'w'],
    2 => ['pipe', 'w'],
];
$serverProc = proc_open("\"$php\" -S $host:$port install.php", $desc, $pipes, __DIR__ . '/..');
if (!is_resource($serverProc)) {
    echo "FAILED: Could not start test server\n";
    exit(1);
}
usleep(400000); // 400ms

function curlReq(string $url, array $post = null): array
{
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $raw = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $body = substr($raw, $headerSize);
    curl_close($ch);
    return ['code' => $code, 'body' => $body];
}

// 1. Test GET install.php (should return 200 with "Application Installed & Ready")
$res1 = curlReq("http://$host:$port/install.php");
if ($res1['code'] !== 200 || !str_contains($res1['body'], 'Application Installed')) {
    echo "FAILED: Expected 200 with 'Application Installed', got {$res1['code']}\n";
    echo "Body:\n" . substr($res1['body'], 0, 1000) . "\n";
    proc_terminate($serverProc);
    exit(1);
}
echo "[1/3] GET install.php returns 200 with installed status card... PASS\n";

// 2. Test GET install.php?reinstall=1 (should return 200 with the full setup wizard)
$res2 = curlReq("http://$host:$port/install.php?reinstall=1");
if ($res2['code'] !== 200 || !str_contains($res2['body'], 'Database Configuration') || !str_contains($res2['body'], 'Complete Installation')) {
    echo "FAILED: Expected 200 with setup wizard, got {$res2['code']}\n";
    proc_terminate($serverProc);
    exit(1);
}
echo "[2/3] GET install.php?reinstall=1 returns 200 with full Setup Wizard... PASS\n";

// 3. Test POST install.php?action=test (AJAX database test)
$res3 = curlReq("http://$host:$port/install.php?action=test", [
    'db_host' => '127.0.0.1',
    'db_port' => '3306',
    'db_database' => 'jims',
    'db_username' => 'root',
    'db_password' => '',
]);
if ($res3['code'] !== 200 || !str_contains($res3['body'], 'successful')) {
    echo "FAILED: AJAX test failed, response: {$res3['body']}\n";
    proc_terminate($serverProc);
    exit(1);
}
echo "[3/3] POST install.php?action=test connects to MySQL and returns JSON success... PASS\n";

proc_terminate($serverProc);
echo ">>> ALL INSTALLER TESTS PASSED! <<<\n";
