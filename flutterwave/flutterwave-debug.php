<?php
/**
 * Flutterwave Payment Debug Script - Simple Version
 * Place in: /home/movvack/public_html/assets/libraries/webview/flutterwave/
 */

$debug_log = __DIR__ . '/debug.log';

// Start logging immediately
file_put_contents($debug_log, "\n" . str_repeat("=", 80) . "\n", FILE_APPEND);
file_put_contents($debug_log, "DEBUG REQUEST - " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);
file_put_contents($debug_log, str_repeat("=", 80) . "\n", FILE_APPEND);

try {
    file_put_contents($debug_log, "[STEP 1] Starting debug script\n", FILE_APPEND);
    
    // Load common.php - CORRECT PATH
    // From: /home/movvack/public_html/assets/libraries/webview/flutterwave/
    // To:   /home/movvack/public_html/
    // That's dirname 5 times
    $base_path = dirname(dirname(dirname(dirname(dirname(__FILE__)))));
    $common_file = $base_path . '/common.php';
    
    file_put_contents($debug_log, "[STEP 2] Base path: " . $base_path . "\n", FILE_APPEND);
    file_put_contents($debug_log, "[STEP 3] Common file: " . $common_file . "\n", FILE_APPEND);
    file_put_contents($debug_log, "[STEP 4] File exists: " . (file_exists($common_file) ? 'YES' : 'NO') . "\n", FILE_APPEND);
    
    if (!file_exists($common_file)) {
        file_put_contents($debug_log, "[ERROR] common.php not found!\n", FILE_APPEND);
        file_put_contents($debug_log, "[INFO] Trying alternative paths...\n", FILE_APPEND);
        
        $alt_paths = array(
            '/home/movvack/public_html/common.php',
            dirname(dirname(dirname(dirname(__FILE__)))) . '/common.php',
            dirname(dirname(dirname(__FILE__))) . '/common.php',
        );
        
        foreach ($alt_paths as $path) {
            file_put_contents($debug_log, "[CHECK] " . $path . " - " . (file_exists($path) ? 'FOUND' : 'NOT FOUND') . "\n", FILE_APPEND);
            if (file_exists($path)) {
                $common_file = $path;
                file_put_contents($debug_log, "[SUCCESS] Using: " . $path . "\n", FILE_APPEND);
                break;
            }
        }
    }
    
    if (!file_exists($common_file)) {
        file_put_contents($debug_log, "[FATAL] common.php not found in any location!\n", FILE_APPEND);
        http_response_code(500);
        header('Content-Type: text/plain');
        echo "ERROR: common.php not found. Checked: " . $common_file;
        exit;
    }
    
    file_put_contents($debug_log, "[STEP 5] Including common.php from: " . $common_file . "\n", FILE_APPEND);
    require_once $common_file;
    file_put_contents($debug_log, "[STEP 6] common.php included successfully\n", FILE_APPEND);
    
    // Get database object
    global $obj;
    file_put_contents($debug_log, "[STEP 7] DB object available: " . (isset($obj) ? 'YES' : 'NO') . "\n", FILE_APPEND);
    
    if (!isset($obj)) {
        file_put_contents($debug_log, "[ERROR] Database object not available!\n", FILE_APPEND);
        http_response_code(500);
        header('Content-Type: text/plain');
        echo "ERROR: Database object not available";
        exit;
    }
    
    // Query configuration
    file_put_contents($debug_log, "[STEP 8] Querying Flutterwave config\n", FILE_APPEND);
    
    $query = "SELECT vName, vValue FROM configurations_payment WHERE vName IN ('SYSTEM_PAYMENT_ENVIRONMENT', 'FLUTTERWAVE_STATUS', 'FLUTTERWAVE_PUBLIC_KEY_LIVE', 'FLUTTERWAVE_SECRET_KEY_LIVE', 'FLUTTERWAVE_ENCRYPTION_KEY_LIVE')";
    file_put_contents($debug_log, "[QUERY] " . $query . "\n", FILE_APPEND);
    
    $result = $obj->MySQLSelect($query);
    
    file_put_contents($debug_log, "[STEP 9] Query result count: " . count($result) . "\n", FILE_APPEND);
    
    if (empty($result)) {
        file_put_contents($debug_log, "[ERROR] Query returned no results!\n", FILE_APPEND);
    }
    
    $configs = array();
    foreach ($result as $row) {
        $configs[$row['vName']] = $row['vValue'];
        file_put_contents($debug_log, "  Config: " . $row['vName'] . " = " . substr($row['vValue'], 0, 40) . "...\n", FILE_APPEND);
    }
    
    // Check each config value
    file_put_contents($debug_log, "\n[VALIDATION]\n", FILE_APPEND);
    
    $env = isset($configs['SYSTEM_PAYMENT_ENVIRONMENT']) ? $configs['SYSTEM_PAYMENT_ENVIRONMENT'] : 'NOT SET';
    file_put_contents($debug_log, "1. Environment: " . $env . "\n", FILE_APPEND);
    
    $status = isset($configs['FLUTTERWAVE_STATUS']) ? $configs['FLUTTERWAVE_STATUS'] : 'NOT SET';
    file_put_contents($debug_log, "2. Status: " . $status . "\n", FILE_APPEND);
    
    $pub_key = isset($configs['FLUTTERWAVE_PUBLIC_KEY_LIVE']) ? $configs['FLUTTERWAVE_PUBLIC_KEY_LIVE'] : '';
    file_put_contents($debug_log, "3. Public Key Length: " . strlen($pub_key) . "\n", FILE_APPEND);
    file_put_contents($debug_log, "   Public Key Value: " . $pub_key . "\n", FILE_APPEND);
    
    $sec_key = isset($configs['FLUTTERWAVE_SECRET_KEY_LIVE']) ? $configs['FLUTTERWAVE_SECRET_KEY_LIVE'] : '';
    file_put_contents($debug_log, "4. Secret Key Length: " . strlen($sec_key) . "\n", FILE_APPEND);
    file_put_contents($debug_log, "   Secret Key Value: " . $sec_key . "\n", FILE_APPEND);
    
    $enc_key = isset($configs['FLUTTERWAVE_ENCRYPTION_KEY_LIVE']) ? $configs['FLUTTERWAVE_ENCRYPTION_KEY_LIVE'] : '';
    file_put_contents($debug_log, "5. Encryption Key Length: " . strlen($enc_key) . "\n", FILE_APPEND);
    file_put_contents($debug_log, "   Encryption Key Value: " . $enc_key . "\n", FILE_APPEND);
    
    // Check if all conditions pass
    file_put_contents($debug_log, "\n[CHECKS]\n", FILE_APPEND);
    
    $check1 = ($status === 'Active');
    $check2 = (!empty($pub_key));
    $check3 = (!empty($sec_key));
    $check4 = (!empty($enc_key));
    $check5 = (strlen($enc_key) === 24);
    
    file_put_contents($debug_log, "Status === 'Active': " . ($check1 ? 'YES' : 'NO') . " (actual: '" . $status . "')\n", FILE_APPEND);
    file_put_contents($debug_log, "Public Key not empty: " . ($check2 ? 'YES' : 'NO') . "\n", FILE_APPEND);
    file_put_contents($debug_log, "Secret Key not empty: " . ($check3 ? 'YES' : 'NO') . "\n", FILE_APPEND);
    file_put_contents($debug_log, "Encryption Key not empty: " . ($check4 ? 'YES' : 'NO') . "\n", FILE_APPEND);
    file_put_contents($debug_log, "Encryption Key length === 24: " . ($check5 ? 'YES' : 'NO') . " (actual: " . strlen($enc_key) . ")\n", FILE_APPEND);
    
    $is_active = $check1 && $check2 && $check3 && $check4 && $check5;
    file_put_contents($debug_log, "\nOverall isActive: " . ($is_active ? 'YES - GATEWAY READY' : 'NO - GATEWAY NOT READY') . "\n", FILE_APPEND);
    
    if (!$is_active) {
        file_put_contents($debug_log, "\nFAILED CHECKS:\n", FILE_APPEND);
        if (!$check1) file_put_contents($debug_log, "  - Status is not 'Active'\n", FILE_APPEND);
        if (!$check2) file_put_contents($debug_log, "  - Public key is empty\n", FILE_APPEND);
        if (!$check3) file_put_contents($debug_log, "  - Secret key is empty\n", FILE_APPEND);
        if (!$check4) file_put_contents($debug_log, "  - Encryption key is empty\n", FILE_APPEND);
        if (!$check5) file_put_contents($debug_log, "  - Encryption key is not 24 chars\n", FILE_APPEND);
    }
    
    file_put_contents($debug_log, "\n[END] Debug complete\n", FILE_APPEND);
    
    // Output result
    http_response_code(200);
    header('Content-Type: application/json');
    
    echo json_encode(array(
        'success' => true,
        'environment' => $env,
        'status' => $status,
        'public_key_length' => strlen($pub_key),
        'secret_key_length' => strlen($sec_key),
        'encryption_key_length' => strlen($enc_key),
        'encryption_key_value' => $enc_key,
        'is_active' => $is_active,
        'checks' => array(
            'status_active' => $check1,
            'pub_key_set' => $check2,
            'sec_key_set' => $check3,
            'enc_key_set' => $check4,
            'enc_key_24_chars' => $check5
        ),
        'message' => 'Check debug.log for full details'
    ));

} catch (Exception $e) {
    file_put_contents($debug_log, "\n[EXCEPTION] " . $e->getMessage() . "\n", FILE_APPEND);
    file_put_contents($debug_log, "[FILE] " . $e->getFile() . "\n", FILE_APPEND);
    file_put_contents($debug_log, "[LINE] " . $e->getLine() . "\n", FILE_APPEND);
    file_put_contents($debug_log, "[TRACE]\n" . $e->getTraceAsString() . "\n", FILE_APPEND);
    
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(array(
        'success' => false,
        'error' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ));
}
?>