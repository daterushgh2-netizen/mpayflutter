<?php
/**
 * Diagnostic script to check Flutterwave configuration
 * Place this file in: /home/movvack/public_html/assets/libraries/webview/flutterwave/
 * 
 * Access via: https://apiservice.movvack.com/assets/libraries/webview/flutterwave/flutterwave-diagnostic.php
 */

// Load common.php to get database access
// Path: /home/movvack/public_html/assets/libraries/webview/flutterwave/
// Need to go up 4 levels to /home/movvack/public_html/
$base_path = dirname(dirname(dirname(dirname(dirname(__FILE__)))));
$common_file = $base_path . '/common.php';

echo "Base path: " . $base_path . "\n";
echo "Common file: " . $common_file . "\n";
echo "File exists: " . (file_exists($common_file) ? 'YES' : 'NO') . "\n\n";

if (!file_exists($common_file)) {
    echo "ERROR: common.php not found at: " . $common_file . "\n";
    echo "\nTrying alternative paths...\n";
    
    $alt_paths = array(
        '/home/movvack/public_html/common.php',
        dirname(dirname(dirname(dirname(__FILE__)))) . '/common.php',
    );
    
    foreach ($alt_paths as $path) {
        echo "Checking: " . $path . " - " . (file_exists($path) ? 'FOUND' : 'NOT FOUND') . "\n";
        if (file_exists($path)) {
            $common_file = $path;
            break;
        }
    }
}

if (!file_exists($common_file)) {
    echo "FATAL: Could not find common.php in any location\n";
    exit;
}

require_once $common_file;

header('Content-Type: text/plain; charset=utf-8');

echo "================================================================\n";
echo "FLUTTERWAVE CONFIGURATION DIAGNOSTIC\n";
echo "================================================================\n\n";

// Get the global $obj
global $obj;

if (!isset($obj)) {
    echo "ERROR: Database object not initialized\n";
    exit;
}

echo "OK: Database object available\n\n";

// Query all Flutterwave configs
$result = $obj->MySQLSelect("SELECT vName, vValue FROM configurations_payment WHERE vName LIKE 'FLUTTERWAVE%' OR vName = 'SYSTEM_PAYMENT_ENVIRONMENT' ORDER BY vName");

if (empty($result)) {
    echo "ERROR: No Flutterwave configurations found in database\n";
    exit;
}

echo "CONFIGURATIONS FROM DATABASE:\n";
echo "----------------------------------------------------------------\n";

$configs = array();
foreach ($result as $row) {
    $configs[$row['vName']] = $row['vValue'];
    $name = $row['vName'];
    $value = $row['vValue'];
    $length = strlen($value);
    
    // Mask sensitive values
    $display_value = $value;
    if (strpos($name, 'SECRET') !== false || strpos($name, 'ENCRYPTION') !== false || strpos($name, 'PUBLIC') !== false) {
        if (strlen($value) > 10) {
            $display_value = substr($value, 0, 10) . '... (' . strlen($value) . ' chars)';
        }
    }
    
    echo sprintf("%-50s : %s\n", $name, $display_value);
}

echo "\n================================================================\n";
echo "VALIDATION CHECKS:\n";
echo "================================================================\n\n";

// Check environment
$environment = isset($configs['SYSTEM_PAYMENT_ENVIRONMENT']) ? $configs['SYSTEM_PAYMENT_ENVIRONMENT'] : 'Test';
echo "1. Environment: " . $environment . "\n";

// Check which keys are loaded based on environment
if ($environment === 'Live' || $environment === 'live') {
    echo "   --> Loading LIVE keys\n";
    $pub_key = isset($configs['FLUTTERWAVE_PUBLIC_KEY_LIVE']) ? $configs['FLUTTERWAVE_PUBLIC_KEY_LIVE'] : '';
    $sec_key = isset($configs['FLUTTERWAVE_SECRET_KEY_LIVE']) ? $configs['FLUTTERWAVE_SECRET_KEY_LIVE'] : '';
    $enc_key = isset($configs['FLUTTERWAVE_ENCRYPTION_KEY_LIVE']) ? $configs['FLUTTERWAVE_ENCRYPTION_KEY_LIVE'] : '';
} else {
    echo "   --> Loading SANDBOX keys\n";
    $pub_key = isset($configs['FLUTTERWAVE_PUBLIC_KEY_SANDBOX']) ? $configs['FLUTTERWAVE_PUBLIC_KEY_SANDBOX'] : '';
    $sec_key = isset($configs['FLUTTERWAVE_SECRET_KEY_SANDBOX']) ? $configs['FLUTTERWAVE_SECRET_KEY_SANDBOX'] : '';
    $enc_key = isset($configs['FLUTTERWAVE_ENCRYPTION_KEY_SANDBOX']) ? $configs['FLUTTERWAVE_ENCRYPTION_KEY_SANDBOX'] : '';
}

echo "\n2. Status Check:\n";
$status = isset($configs['FLUTTERWAVE_STATUS']) ? $configs['FLUTTERWAVE_STATUS'] : 'Inactive';
echo "   Status: " . $status . "\n";
if ($status === 'Active') {
    echo "   [OK] PASS\n";
} else {
    echo "   [FAIL] Must be 'Active'\n";
}

echo "\n3. Public Key Check:\n";
echo "   Length: " . strlen($pub_key) . "\n";
echo "   Empty: " . ($pub_key ? 'NO' : 'YES') . "\n";
echo "   Value: " . substr($pub_key, 0, 20) . "...\n";
if (!empty($pub_key)) {
    echo "   [OK] PASS\n";
} else {
    echo "   [FAIL] Key is empty\n";
}

echo "\n4. Secret Key Check:\n";
echo "   Length: " . strlen($sec_key) . "\n";
echo "   Empty: " . ($sec_key ? 'NO' : 'YES') . "\n";
echo "   Value: " . substr($sec_key, 0, 20) . "...\n";
if (!empty($sec_key)) {
    echo "   [OK] PASS\n";
} else {
    echo "   [FAIL] Key is empty\n";
}

echo "\n5. Encryption Key Check (from database):\n";
echo "   Length: " . strlen($enc_key) . "\n";
echo "   Empty: " . ($enc_key ? 'NO' : 'YES') . "\n";
echo "   Value: " . $enc_key . "\n";
if (strlen($enc_key) === 24) {
    echo "   [OK] PASS (24 chars)\n";
} else {
    echo "   [WARNING] Not exactly 24 chars\n";
}

// Try to derive if needed
$derived = '';
if (empty($enc_key) || strlen($enc_key) !== 24) {
    echo "\n6. Deriving Encryption Key from Secret Key:\n";
    
    $firstDashPos = strpos($sec_key, '-');
    $lastDashPos = strrpos($sec_key, '-');
    
    echo "   First dash at: " . $firstDashPos . "\n";
    echo "   Last dash at: " . $lastDashPos . "\n";
    
    if ($firstDashPos !== false && $lastDashPos !== false && $firstDashPos !== $lastDashPos) {
        $derived = substr($sec_key, $firstDashPos + 1, $lastDashPos - $firstDashPos - 1);
        echo "   Derived key: " . $derived . "\n";
        echo "   Derived length: " . strlen($derived) . "\n";
        
        if (strlen($derived) === 24 && preg_match('/^[a-z0-9]{24}$/i', $derived)) {
            echo "   [OK] PASS - Derived key is valid\n";
        } else {
            echo "   [FAIL] Derived key is invalid\n";
        }
    } else {
        echo "   [FAIL] Could not find dashes in secret key\n";
    }
}

echo "\n7. Overall Gateway Status:\n";

$enc_key_valid = (strlen($enc_key) === 24) ? true : false;
$derived_valid = (strlen($derived) === 24) ? true : false;

$all_ok = ($status === 'Active') && !empty($pub_key) && !empty($sec_key) && ($enc_key_valid || $derived_valid);

if ($all_ok) {
    echo "   [OK OK OK] GATEWAY IS ACTIVE AND READY [OK OK OK]\n";
} else {
    echo "   [FAIL FAIL FAIL] GATEWAY IS NOT READY [FAIL FAIL FAIL]\n";
    echo "\n   FAILURES:\n";
    if ($status !== 'Active') {
        echo "   - Status is not 'Active' (currently: " . $status . ")\n";
    }
    if (empty($pub_key)) {
        echo "   - Public key is empty\n";
    }
    if (empty($sec_key)) {
        echo "   - Secret key is empty\n";
    }
    if (!$enc_key_valid && !$derived_valid) {
        echo "   - Encryption key is not 24 chars (db: " . strlen($enc_key) . ", derived: " . strlen($derived) . ")\n";
    }
}

echo "\n================================================================\n";
?>