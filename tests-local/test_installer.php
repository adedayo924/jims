<?php

declare(strict_types=1);

echo "=== INSTALLER END-TO-END SECURITY TEST ===\n";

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

function curlReq(string $url, ?array $post = null): array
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

try {
    // 1. Anonymous GET install.php (returns 200 without leaking DB config)
    $res1 = curlReq("http://$host:$port/install.php");
    if (
        $res1['code'] !== 200
        || !str_contains($res1['body'], 'Application Installed')
        || str_contains($res1['body'], 'Reinstall or Reconfigure Database')
    ) {
        echo "FAILED: Expected locked installed status page, got {$res1['code']}\n";
        exit(1);
    }
    echo "[1/3] Anonymous GET install.php hides DB details and reinstall action... PASS\n";

    // 2. Anonymous GET install.php?reinstall=1 must remain locked
    $res2 = curlReq("http://$host:$port/install.php?reinstall=1");
    if ($res2['code'] !== 200 || str_contains($res2['body'], 'Database Configuration')) {
        echo "FAILED: Anonymous ?reinstall=1 exposed setup wizard\n";
        exit(1);
    }
    echo "[2/3] Anonymous GET install.php?reinstall=1 remains locked... PASS\n";

    // 3. Anonymous POST install.php?action=test must be rejected with 403
    $res3 = curlReq("http://$host:$port/install.php?action=test", [
        'db_host' => '127.0.0.1',
        'db_port' => '3306',
        'db_database' => 'jims',
        'db_username' => 'root',
        'db_password' => '',
    ]);
    if ($res3['code'] !== 403) {
        echo "FAILED: Expected 403 for anonymous ?action=test, got {$res3['code']} ({$res3['body']})\n";
        exit(1);
    }
    echo "[3/3] Anonymous POST install.php?action=test rejected with 403... PASS\n";
} finally {
    proc_terminate($serverProc);
}

echo ">>> ALL INSTALLER SECURITY TESTS PASSED! <<<\n";
