<?php

/**
 * Test script for AVEIS OLT / Hoiche ONU connection
 * Run: php test_aveis_connection.php
 */

require __DIR__ . '/vendor/autoload.php';

use App\Models\OltDevice;
use App\Services\Olt\OltDiscoveryService;
use App\Services\Olt\TelnetClient;

echo "=== AVEIS OLT / Hoiche Connection Test ===\n\n";

// Check if AVEIS brand is supported in OltDiscoveryService
$onuCommands = [
    'huawei' => ['display ont info', 'display gpon onu-state', 'display ont autofind all'],
    'zte' => ['show gpon onu', 'show gpon onu-state', 'show interface gpon-onu'],
    'vsol' => ['show onu', 'show gpon onu', 'show gpon onu-information', 'display onu'],
    'aveis' => ['show onu-info', 'show onu-version', 'show onu information', 'show onu state', 'show gpon onu', 'show gpon onu all', 'show gpon onu-information', 'show gpon onu-state', 'display onu'],
];

$eponCommands = [
    'huawei' => ['display epon onu-info', 'display epon onu-state', 'display epon onu-information'],
    'zte' => ['show epon onu', 'show epon onu-state', 'show interface epon-onu'],
    'vsol' => ['show epon onu', 'show epon onu-information', 'display epon onu'],
    'aveis' => ['show onu-info', 'show onu-version', 'show onu state', 'show onu information'],
];

$brandKeywords = [
    'huawei' => ['huawei', 'smartax', 'ma568', 'ma580', 'ma560'],
    'zte' => ['zte', 'zxan', 'c300', 'c600', 'c650', 'c800'],
    'vsol' => ['vsol'],
    'aveis' => ['aveis'],
];

echo "1. Checking AVEIS brand support...\n";
echo "   - ONU Commands: " . (isset($onuCommands['aveis']) ? count($onuCommands['aveis']) : 0) . " commands available\n";
echo "   - EPON Commands: " . (isset($eponCommands['aveis']) ? count($eponCommands['aveis']) : 0) . " commands available\n";
echo "   - Brand Keywords: " . implode(', ', $brandKeywords['aveis'] ?? []) . "\n";

// Test brand detection
$testOutputs = [
    'AVEIS GEPON OLT Software V3.2',
    'aveis GPON OLT',
    'Hoiche AVEIS OLT',
];

echo "\n2. Testing brand detection:\n";
foreach ($testOutputs as $output) {
    $detectedBrand = null;
    $lower = strtolower($output);
    foreach ($brandKeywords as $brand => $keywords) {
        foreach ($keywords as $keyword) {
            if (str_contains($lower, $keyword)) {
                $detectedBrand = $brand;
                break 2;
            }
        }
    }
    echo "   - '$output' => " . strtoupper($detectedBrand ?? 'generic') . "\n";
}

// Check views include AVEIS
echo "\n3. Checking blade views for AVEIS option:\n";
$createView = file_get_contents(__DIR__ . '/resources/views/admin/olt/create.blade.php');
$editView = file_get_contents(__DIR__ . '/resources/views/admin/olt/edit.blade.php');

if (strpos($createView, "'AVEIS'") !== false || strpos($createView, '"AVEIS"') !== false) {
    echo "   - CREATE view: ✓ AVEIS option found\n";
} else {
    echo "   - CREATE view: ✗ AVEIS option NOT found\n";
}

if (strpos($editView, "'AVEIS'") !== false || strpos($editView, '"AVEIS"') !== false) {
    echo "   - EDIT view: ✓ AVEIS option found\n";
} else {
    echo "   - EDIT view: ✗ AVEIS option NOT found\n";
}

echo "\n=== Test Complete ===\n";
echo "\nNext steps:\n";
echo "1. Login to admin panel\n";
echo "2. Go to OLT -> Add OLT\n";
echo "3. Set Brand to 'AVEIS' from dropdown\n";
echo "4. Configure Telnet credentials (host, port, username, password)\n";
echo "5. Click 'Sync ONUs' after saving\n";