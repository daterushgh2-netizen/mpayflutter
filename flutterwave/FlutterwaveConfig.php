<?php
/**
 * FlutterwaveConfig.php (FULLY CORRECTED WITH DEBUG LOGGING)
 * Fixed encryption key derivation logic with detailed diagnostics
 */

class FlutterwaveConfig {
    public $status;
    public $environment;
    public $publicKey;
    public $secretKey;
    public $encryptionKey;
    public $minTransactionAmount = 1;
    public $maxTransactionAmount = 999999;
    public $defaultCurrency = 'USD';
    public $autoRefundEnabled = false;
    public $retryAttempts = 3;
    public $apiTimeout = 30;
    public $mobileMoneyyEnabled = true;

    private static $instance = null;

    private function __construct() {
        $this->loadConfig();
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function loadConfig() {
        global $obj;

        // Get all configuration values
        $configs = [];
        $result = $obj->MySQLSelect("SELECT vName, vValue FROM configurations_payment WHERE vName LIKE 'FLUTTERWAVE%'");
        
        foreach ($result as $row) {
            $configs[$row['vName']] = $row['vValue'];
        }

        // Log raw config load
        error_log('[FlutterwaveConfig] Raw configs loaded: ' . json_encode($configs));

        // Determine environment (Test/Live)
        $environment = $configs['SYSTEM_PAYMENT_ENVIRONMENT'] ?? 'Test';
        $this->environment = $environment;
        error_log('[FlutterwaveConfig] Environment: ' . $environment);

        // Load keys based on environment
        if ($environment === 'Live' || $environment === 'live') {
            $this->publicKey = $configs['FLUTTERWAVE_PUBLIC_KEY_LIVE'] ?? '';
            $this->secretKey = $configs['FLUTTERWAVE_SECRET_KEY_LIVE'] ?? '';
            $this->encryptionKey = $configs['FLUTTERWAVE_ENCRYPTION_KEY_LIVE'] ?? '';
            error_log('[FlutterwaveConfig] Loading LIVE keys');
        } else {
            $this->publicKey = $configs['FLUTTERWAVE_PUBLIC_KEY_SANDBOX'] ?? '';
            $this->secretKey = $configs['FLUTTERWAVE_SECRET_KEY_SANDBOX'] ?? '';
            $this->encryptionKey = $configs['FLUTTERWAVE_ENCRYPTION_KEY_SANDBOX'] ?? '';
            error_log('[FlutterwaveConfig] Loading SANDBOX keys');
        }

        error_log('[FlutterwaveConfig] Loaded keys:');
        error_log('[FlutterwaveConfig]   publicKey length: ' . strlen($this->publicKey));
        error_log('[FlutterwaveConfig]   secretKey length: ' . strlen($this->secretKey));
        error_log('[FlutterwaveConfig]   encryptionKey length: ' . strlen($this->encryptionKey));
        error_log('[FlutterwaveConfig]   encryptionKey value: ' . $this->encryptionKey);

        // If encryption key is not properly set, derive it from secret key
        if (empty($this->encryptionKey) || strlen($this->encryptionKey) !== 24) {
            error_log('[FlutterwaveConfig] Encryption key invalid, attempting derivation');
            $derived = $this->deriveEncryptionKey($this->secretKey);
            if ($derived) {
                $this->encryptionKey = $derived;
                error_log('[FlutterwaveConfig] Encryption key derived successfully: ' . $this->encryptionKey);
            } else {
                error_log('[FlutterwaveConfig] Failed to derive encryption key');
            }
        }

        $this->status = $configs['FLUTTERWAVE_STATUS'] ?? 'Inactive';
        error_log('[FlutterwaveConfig] Status: ' . $this->status);
        
        // Min/Max amounts
        if (!empty($configs['FLUTTERWAVE_MIN_AMOUNT'])) {
            $this->minTransactionAmount = (float)$configs['FLUTTERWAVE_MIN_AMOUNT'];
        }
        if (!empty($configs['FLUTTERWAVE_MAX_AMOUNT'])) {
            $this->maxTransactionAmount = (float)$configs['FLUTTERWAVE_MAX_AMOUNT'];
        }

        $this->autoRefundEnabled = ($configs['FLUTTERWAVE_AUTO_REFUND'] ?? 'No') === 'Yes';
    }

    /**
     * Derive 24-character encryption key from secret key
     * 
     * Flutterwave secret key format:
     *   SANDBOX: FLWSECK_TEST-[24chars]-X
     *   LIVE:    FLWSECK-[32chars]-[additional]-X
     * 
     * We need to extract EXACTLY 24 alphanumeric characters between first and last dash
     * 
     * @param string $secretKey The full secret key from Flutterwave
     * @return string The 24-character encryption key, or empty string if invalid
     */
    private function deriveEncryptionKey($secretKey) {
        if (empty($secretKey)) {
            error_log('[FlutterwaveConfig] deriveEncryptionKey: empty secret key');
            return '';
        }

        error_log('[FlutterwaveConfig] deriveEncryptionKey: attempting to derive from key length ' . strlen($secretKey));

        // Find positions of first and last dash
        $firstDashPos = strpos($secretKey, '-');
        $lastDashPos = strrpos($secretKey, '-');
        
        // Validate: must have at least two dashes
        if ($firstDashPos === false || $lastDashPos === false || $firstDashPos === $lastDashPos) {
            error_log('[FlutterwaveConfig] deriveEncryptionKey: invalid format - missing dashes. firstDash=' . $firstDashPos . ', lastDash=' . $lastDashPos);
            return '';
        }
        
        // Extract the content between first and last dash
        $encryptionKey = substr($secretKey, $firstDashPos + 1, $lastDashPos - $firstDashPos - 1);
        
        error_log('[FlutterwaveConfig] deriveEncryptionKey: extracted key length: ' . strlen($encryptionKey) . ', value: ' . $encryptionKey);
        
        // Validate: must be exactly 24 characters
        if (strlen($encryptionKey) !== 24) {
            error_log('[FlutterwaveConfig] deriveEncryptionKey: invalid length ' . strlen($encryptionKey) . ' (expected 24)');
            return '';
        }
        
        // Validate: must be alphanumeric only (no dashes, spaces, special chars)
        if (!preg_match('/^[a-z0-9]{24}$/i', $encryptionKey)) {
            error_log('[FlutterwaveConfig] deriveEncryptionKey: contains non-alphanumeric characters');
            return '';
        }
        
        error_log('[FlutterwaveConfig] deriveEncryptionKey: success! Key = ' . $encryptionKey);
        return $encryptionKey;
    }

    public function isActive() {
        $statusOk = $this->status === 'Active';
        $publicKeyOk = !empty($this->publicKey);
        $secretKeyOk = !empty($this->secretKey);
        $encryptionKeyOk = !empty($this->encryptionKey);
        $encryptionLengthOk = strlen($this->encryptionKey) === 24;

        error_log('[FlutterwaveConfig] isActive() check:');
        error_log('[FlutterwaveConfig]   status === "Active": ' . ($statusOk ? 'YES' : 'NO') . ' (actual: ' . $this->status . ')');
        error_log('[FlutterwaveConfig]   publicKey not empty: ' . ($publicKeyOk ? 'YES' : 'NO') . ' (length: ' . strlen($this->publicKey) . ')');
        error_log('[FlutterwaveConfig]   secretKey not empty: ' . ($secretKeyOk ? 'YES' : 'NO') . ' (length: ' . strlen($this->secretKey) . ')');
        error_log('[FlutterwaveConfig]   encryptionKey not empty: ' . ($encryptionKeyOk ? 'YES' : 'NO') . ' (length: ' . strlen($this->encryptionKey) . ')');
        error_log('[FlutterwaveConfig]   encryptionKey length === 24: ' . ($encryptionLengthOk ? 'YES' : 'NO') . ' (actual: ' . strlen($this->encryptionKey) . ')');
        error_log('[FlutterwaveConfig]   OVERALL RESULT: ' . (($statusOk && $publicKeyOk && $secretKeyOk && $encryptionKeyOk && $encryptionLengthOk) ? 'ACTIVE' : 'NOT ACTIVE'));

        return $statusOk && $publicKeyOk && $secretKeyOk && $encryptionKeyOk && $encryptionLengthOk;
    }

    public function enabledPaymentOptions() {
        return [
            'card',
            'account',
            'ussd',
            'qr',
            'mobilemoneyghana',
            'mobilemoneyrwanda',
            'mobilemoneyug',
            'mobilemoneytanzania',
            'mobilemoneyfranco'
        ];
    }
}
?>