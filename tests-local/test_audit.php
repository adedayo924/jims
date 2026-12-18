<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');
require "app/bootstrap.php";
use App\Core\Request;
use App\Core\Auth;
use App\Controllers\AuditLogController;

$request = Request::capture();
$controller = new AuditLogController();
try {
    $result = $controller->index($request);
    echo "Result length: " . strlen($result) . "\n";
    echo "First 500 chars: " . substr($result, 0, 500) . "\n";
} catch (Throwable $e) {
    echo "Exception: " . $e->getMessage() . "\n";
    echo "Trace: " . substr($e->getTraceAsString(), 0, 500) . "\n";
}
?>
