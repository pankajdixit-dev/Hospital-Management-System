<?php
/**
 * 1-Click Cloudflare D1 Database Setup & Diagnostic Tool
 * Hospital Management System (EMR)
 */

require_once __DIR__ . '/importance.php';

$action = isset($_GET['action']) ? $_GET['action'] : (isset($_POST['action']) ? $_POST['action'] : '');
$isCli = (php_sapi_name() === 'cli');

$accountId = Config::getCfAccountId();
$databaseId = Config::getCfDatabaseId();
$dbName = Config::getDbName();
$apiToken = Config::getCfApiToken();

$connStatus = false;
$connError = '';
$d1Meta = [];
$tablesFound = [];
$adminExists = false;
$doctorExists = false;
$importMessage = '';
$importSuccess = false;

$refreshStatus = function() use (&$connStatus, &$connError, &$d1Meta, &$tablesFound, &$adminExists, &$doctorExists, &$dbName, $apiToken) {
    $tablesFound = [];
    $adminExists = false;
    $doctorExists = false;

    if ($apiToken === '') {
        $connStatus = false;
        $connError = 'CF_API_TOKEN environment variable is not set.';
        return;
    }

    try {
        $d1Meta = Db::d1Metadata();
        if (!empty($d1Meta['name'])) {
            $dbName = $d1Meta['name'];
        }
        $stmt = Db::d1Query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE '_cf_%' AND name != 'sqlite_sequence' ORDER BY name");
        $connStatus = true;
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $tablesFound[] = $row['name'];
        }

        $required = ['appointment', 'hiv', 'outbreaks', 'patients', 'users'];
        if (in_array('users', $tablesFound, true)) {
            $chkCols = Db::d1Query("PRAGMA table_info(users)");
            $cols = [];
            while ($col = $chkCols->fetch(PDO::FETCH_ASSOC)) {
                $cols[] = $col['name'];
            }
            if (in_array('email', $cols, true) && in_array('status', $cols, true) && in_array('token', $cols, true)) {
                $chkAdmin = Db::d1Query("SELECT id FROM users WHERE (email = 'bensontesting@gmail.com' OR email = 'admin@admin.com') AND status = 1");
                $adminExists = ($chkAdmin && $chkAdmin->rowCount() > 0);

                $chkDoc = Db::d1Query("SELECT id FROM users WHERE status = 2");
                $doctorExists = ($chkDoc && $chkDoc->rowCount() > 0);
            }
        }
    } catch (Exception $e) {
        $connStatus = false;
        $connError = $e->getMessage();
    }
};

$refreshStatus();

// Handle Import
if ($action === 'import' || ($isCli && in_array('--import', $argv ?? []))) {
    if (!$connStatus && $apiToken === '') {
        $importMessage = "Cannot import: CF_API_TOKEN is missing.";
    } else {
        $sqlPath = __DIR__ . '/database/hospital_d1.sql';
        if (!file_exists($sqlPath)) {
            $sqlPath = __DIR__ . '/Hospital_Management_System/database/hospital_d1.sql';
        }

        if (!file_exists($sqlPath)) {
            $importMessage = "Error: Database dump file 'database/hospital_d1.sql' not found!";
        } else {
            try {
                $sqlContent = file_get_contents($sqlPath);
                Db::d1ExecRaw($sqlContent);
                $refreshStatus();
                $importSuccess = true;
                $importMessage = "Cloudflare D1 database initialized successfully! " . count($tablesFound) . " tables verified.";
            } catch (Exception $e) {
                $importSuccess = false;
                $importMessage = "Import failed: " . $e->getMessage();
            }
        }
    }
}

if ($isCli) {
    echo "=====================================================\n";
    echo " Hospital Management System - Cloudflare D1 Status\n";
    echo "=====================================================\n";
    echo "Account ID:  {$accountId}\n";
    echo "Database ID: {$databaseId}\n";
    echo "Database:    {$dbName}\n";
    echo "Connection:  " . ($connStatus ? "ONLINE (Cloudflare D1 REST API)" : "FAILED ({$connError})") . "\n";
    echo "Tables (" . count($tablesFound) . "): " . implode(', ', $tablesFound) . "\n";
    echo "Admin User:  " . ($adminExists ? "READY" : "NOT FOUND") . "\n";
    echo "Doctor User: " . ($doctorExists ? "READY" : "NOT FOUND") . "\n";
    if ($importMessage) {
        echo "Import:      {$importMessage}\n";
    }
    echo "=====================================================\n";
    exit($connStatus ? 0 : 1);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cloudflare D1 Setup & Diagnostics - Hospital Management System</title>
    <link rel="stylesheet" href="css/bootstrap.css">
    <style>
        body { background: #f0f2f5; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; padding-top: 30px; }
        .setup-card { background: #fff; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); margin-bottom: 25px; padding: 25px; }
        .status-box { padding: 15px; border-radius: 6px; margin-bottom: 15px; }
    </style>
</head>
<body>
<div class="container" style="max-width: 900px;">
    <div class="text-center" style="margin-bottom: 30px;">
        <h2>🏥 Hospital Management System (EMR)</h2>
        <p class="text-muted">Cloudflare D1 Database Setup &amp; Diagnostics</p>
    </div>

    <?php if ($importMessage): ?>
        <div class="alert <?php echo $importSuccess ? 'alert-success' : 'alert-danger'; ?> alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <strong><?php echo $importSuccess ? '✔ SUCCESS:' : '✖ NOTICE:'; ?></strong> <?php echo htmlspecialchars($importMessage); ?>
        </div>
    <?php endif; ?>

    <div class="setup-card">
        <h4 style="border-bottom: 2px solid #eee; padding-bottom: 10px; margin-bottom: 20px;">
            📡 Cloudflare D1 Status
        </h4>

        <div class="row text-center">
            <div class="col-md-3 col-sm-6">
                <div class="status-box" style="background-color: <?php echo $connStatus ? '#d4edda' : '#f8d7da'; ?>; color: <?php echo $connStatus ? '#155724' : '#721c24'; ?>;">
                    <div style="font-size: 24px; font-weight: bold;"><?php echo $connStatus ? 'Connected' : 'Offline'; ?></div>
                    <small>D1 REST API</small>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="status-box" style="background-color: #d1ecf1; color: #0c5460;">
                    <div style="font-size: 24px; font-weight: bold;">HTTPS</div>
                    <small>TLS Transport</small>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="status-box" style="background-color: #e2e3e5; color: #383d41;">
                    <div style="font-size: 24px; font-weight: bold;"><?php echo count($tablesFound); ?> Tables</div>
                    <small>Database Schema</small>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="status-box" style="background-color: <?php echo $adminExists ? '#d4edda' : '#fff3cd'; ?>; color: <?php echo $adminExists ? '#155724' : '#856404'; ?>;">
                    <div style="font-size: 24px; font-weight: bold;"><?php echo $adminExists ? 'Ready' : 'Missing'; ?></div>
                    <small>Admin Account</small>
                </div>
            </div>
        </div>

        <table class="table table-bordered" style="margin-top: 15px;">
            <tr>
                <th style="width: 200px;">Cloudflare Account ID</th>
                <td><code><?php echo htmlspecialchars($accountId); ?></code></td>
            </tr>
            <tr>
                <th>D1 Database ID</th>
                <td><code><?php echo htmlspecialchars($databaseId); ?></code></td>
            </tr>
            <tr>
                <th>Database Name</th>
                <td><code><?php echo htmlspecialchars($dbName); ?></code></td>
            </tr>
            <tr>
                <th>API Token</th>
                <td><?php echo $apiToken !== '' ? '<span class="text-success">Configured</span>' : '<span class="text-danger">Missing (Set CF_API_TOKEN)</span>'; ?></td>
            </tr>
            <?php if ($connError): ?>
            <tr>
                <th>Connection Error</th>
                <td><span class="text-danger"><?php echo htmlspecialchars($connError); ?></span></td>
            </tr>
            <?php endif; ?>
            <tr>
                <th>Existing Tables</th>
                <td>
                    <?php if (!empty($tablesFound)): ?>
                        <?php foreach ($tablesFound as $tbl): ?>
                            <span class="label label-info" style="font-size: 12px; margin-right: 5px;"><?php echo htmlspecialchars($tbl); ?></span>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <span class="text-warning">No tables found. Click "1-Click Import / Refresh Database" below.</span>
                    <?php endif; ?>
                </td>
            </tr>
        </table>

        <div style="margin-top: 25px;" class="text-center">
            <form method="post" action="db_setup.php" style="display: inline-block;">
                <input type="hidden" name="action" value="import">
                <button type="submit" class="btn btn-primary btn-lg" onclick="return confirm('Initialize / Seed Hospital Management System tables in Cloudflare D1?');">
                    ⚡ 1-Click Import / Refresh Database
                </button>
            </form>

            <a href="login.php" class="btn btn-success btn-lg" style="margin-left: 10px;">
                🔐 Proceed to Login Page &rarr;
            </a>

            <a href="db_setup.php" class="btn btn-default btn-lg" style="margin-left: 10px;">
                🔄 Re-check Status
            </a>
        </div>
    </div>

    <div class="setup-card">
        <h4 style="border-bottom: 2px solid #eee; padding-bottom: 10px; margin-bottom: 15px;">
            🔑 Default Login Credentials
        </h4>
        <div class="row">
            <div class="col-md-6">
                <div class="well">
                    <h5><strong>👑 System Administrator</strong></h5>
                    <p><strong>URL:</strong> <a href="login.php?attempt=1">login.php?attempt=1</a></p>
                    <p><strong>Email:</strong> <code>bensontesting@gmail.com</code> (or <code>admin@admin.com</code>)</p>
                    <p><strong>Password:</strong> <code>programming</code> (or <code>admin123</code>)</p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="well">
                    <h5><strong>👨‍⚕️ Doctor</strong></h5>
                    <p><strong>URL:</strong> <a href="login.php?attempt=2">login.php?attempt=2</a></p>
                    <p><strong>Email:</strong> <code>totonajoyce@gmail.com</code></p>
                    <p><strong>Password:</strong> <code>12345</code></p>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
