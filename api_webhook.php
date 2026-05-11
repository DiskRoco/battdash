<?php
require_once __DIR__ . '/config.php';

$debug = false;
$logFile = __DIR__ . '/debug_incoming.txt';

///////////////////////////////////////////

$deviceSign = ['pixel3' => 'key1', 
                'galaxys10' => 'key2',
                'nothing2' => 'key3',
                'redminote8' => 'key4'];
                
$deviceName = ['pixel3' => "Pixel 3",
                'galaxys10' => "Galaxy S10",
                'nothing2' => 'Nothing 2',
                'redminote8' => 'Redmi Note 8'];

///////////////////////////////////////////

// if $debug set true, show .txt file and bypass Sign check
if (isset($_GET['log'])) {
    if ($debug) {
        header('Content-Type: text/plain; charset=utf-8');
        if (file_exists($logFile)) {
            readfile($logFile);
        } else {
            echo "No debug log yet.";
        }
    } else header("Location: " . $appUrl);
    exit;
}

// Set response header to JSON
header('Content-Type: application/json');

// Only allow POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Procress POST data
$raw  = file_get_contents('php://input');
$postJSON = [];
$decoded = json_decode($raw, true);
if (json_last_error() === JSON_ERROR_NONE) {
    $postJSON = $decoded;
} elseif (!empty($_POST)) {
    $postJSON = $_POST;
} else {
    http_response_code(500);
    exit('SYSERROR');
}

// Check required parameters
$type = $_GET['type'] ?? NULL;
$device = $_GET['device'] ?? NULL;
if (!isset($type) || !isset($device)) {
    if (!$debug) {
        http_response_code(401);
        echo json_encode(['error' => 'type or device is not set']);
        exit;
    }
    
}

// Sign verification
class Sign
{
    private string $secret;
    public function __construct($secret)
    {
        $this->secret = $secret;
    }

    public function generateSign($timestamp): string
    {
        $beforeSign = $timestamp . "\n" . $this->secret;
        $sign = hash_hmac('sha256', $beforeSign, $this->secret, true);
        return urlencode(base64_encode($sign));
    }
}

$correctSign = new Sign($deviceSign[$device]);

$requestSign = $postJSON['sign'];
$signTimestamp = $postJSON['timestamp'];

if ($requestSign !== $correctSign -> generateSign($signTimestamp)) {
    if (!$debug) {
        http_response_code(402);
        echo json_encode(['error' => 'signature invailed']);
        exit;
    }
    
}

// Main 
if ($type === 'batt') {
    parse_str($raw, $output);
    $content = $output['content'];
    preg_match('/剩余电量：(\d+)/u', $content, $battery_match);
    preg_match('/当前温度：([\d.]+℃)/u', $content, $temp_match);
    preg_match('/电池状态：([^\n\r]+)/u', $content, $charge_match);
    $battery = $battery_match[1] ?? '-1';
    $temperature = $temp_match[1] ?? 'N/A';
    $charging = $charge_match[1] ?? '放电中';
    $isCharging = 0;
    
    if ($charging === '充电中') $isCharging = 1; 
    
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("
            INSERT INTO devices (DeviceName, BatteryLevel, Temperature, Charging, LastUpdated)
            VALUES (:name, :batt, :temp, :chg, NOW())
            ON DUPLICATE KEY UPDATE
                BatteryLevel = VALUES(BatteryLevel),
                Temperature  = VALUES(Temperature),
                Charging = VALUES(Charging),
                LastUpdated  = NOW()
        ");
        $stmt->execute([
            ':name' => $deviceName[$device],
            ':batt' => $battery,
            ':temp'  => $temperature,
            ':chg' => $isCharging,
        ]);
    
        echo json_encode(['status' => 'ok', 'device' => $data['DeviceName'], 'charging' => $charging]);
    } catch (PDOException $e) {
        http_response_code(509);
        echo json_encode(['error' => 'Database error']);
    }
};


// You can customize your own debug logic and format the log content as you like, 
// or simply remove this block
if ($debug) {
    $entry = sprintf("[%s] %s\n", date('Y-m-d H:i:s'), $raw);
    file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
}




