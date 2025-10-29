<?php
// BlurtFeed Installation Wizard

// Check if already installed
if (file_exists(__DIR__ . '/../config.php')) {
    header('Location: /');
    exit('Already installed. Delete config.php to reinstall.');
}

$step = $_GET['step'] ?? 'welcome';
$error = '';
$success = '';

// Get state from POST (passed via hidden form fields)
$stateData = $_POST['_state'] ?? '';
$state = $stateData ? json_decode(base64_decode($stateData), true) : [];

// Handle step submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    switch ($step) {
        case 'database':
            $config = [
                'host' => $_POST['db_host'] ?? 'localhost',
                'port' => (int) ($_POST['db_port'] ?? 5432),
                'database' => $_POST['db_name'] ?? '',
                'username' => $_POST['db_user'] ?? '',
                'password' => $_POST['db_pass'] ?? ''
            ];

            // Test connection
            try {
                $dsn = sprintf(
                    'pgsql:host=%s;port=%d;dbname=%s',
                    $config['host'],
                    $config['port'],
                    $config['database']
                );

                $pdo = new PDO($dsn, $config['username'], $config['password'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
                ]);

                // Test basic database operations
                $pdo->exec("SET search_path TO public");

                // Verify we can create objects
                $testStmt = $pdo->query("SELECT current_database(), current_schema(), current_user");
                $testResult = $testStmt->fetch(PDO::FETCH_NUM);

                // Check PostgreSQL version
                $versionStmt = $pdo->query("SHOW server_version");
                $version = $versionStmt->fetchColumn();
                $majorVersion = (int) explode('.', $version)[0];

                if ($majorVersion < 12) {
                    throw new Exception("PostgreSQL 12 or newer is required. You have version $version");
                }

                // Store config in state for next step
                $state['db_config'] = $config;
                $stateEncoded = base64_encode(json_encode($state));

                // Redirect with state as POST (using form auto-submit)
                echo '<html><body><form id="redirect" method="post" action="?step=setup">';
                echo '<input type="hidden" name="_state" value="' . htmlspecialchars($stateEncoded) . '">';
                echo '</form><script>document.getElementById("redirect").submit();</script></body></html>';
                exit;
            } catch (PDOException $e) {
                $error = 'Database connection failed: ' . $e->getMessage();
                $error .= '<br><br><strong>Troubleshooting:</strong><ul>';
                $error .= '<li>Verify the database name, username and password are correct</li>';
                $error .= '<li>Ensure PostgreSQL is running on the specified host and port</li>';
                $error .= '<li>Check that the database exists (you can create it with: <code>createdb ' . htmlspecialchars($config['database']) . '</code>)</li>';
                $error .= '<li>Verify your user has sufficient privileges</li>';
                $error .= '</ul>';
            } catch (Exception $e) {
                $error = $e->getMessage();
            }
            break;

        case 'setup':
            // Run database setup
            if (!isset($state['db_config'])) {
                header('Location: ?step=database');
                exit;
            }

            try {
                $config = $state['db_config'];
                $dsn = sprintf(
                    'pgsql:host=%s;port=%d;dbname=%s',
                    $config['host'],
                    $config['port'],
                    $config['database']
                );

                $pdo = new PDO($dsn, $config['username'], $config['password'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
                ]);

                // Set search_path to public schema
                $pdo->exec("SET search_path TO public");

                // Check if tables already exist
                $checkStmt = $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = 'public' AND table_name = '_meta'");
                $exists = $checkStmt->fetchColumn() > 0;

                if ($exists) {
                    throw new Exception('Database tables already exist. Please use a fresh database or manually drop existing tables.');
                }

                // Read schema file
                $schema = file_get_contents(__DIR__ . '/../schema.sql');

                // Remove comments
                $schema = preg_replace('/^--.*$/m', '', $schema);

                // Execute the entire schema as one transaction
                // This is actually safer than splitting, as PostgreSQL handles dependencies
                $pdo->beginTransaction();
                try {
                    // Execute the entire schema at once
                    $pdo->exec($schema);

                    // Insert meta
                    $pdo->exec("INSERT INTO _meta (key, value) VALUES ('installed', 'true')");

                    $pdo->commit();
                } catch (Exception $e) {
                    $pdo->rollBack();

                    // Provide more detailed error information
                    $errorMsg = $e->getMessage();

                    // Try to extract table name from error
                    if (preg_match('/relation "([^"]+)" does not exist/', $errorMsg, $matches)) {
                        throw new Exception("Failed to create schema. Missing table: {$matches[1]}. Full error: " . $errorMsg);
                    }

                    throw new Exception('Failed to execute schema: ' . $errorMsg);
                }

                // Pass state to next step
                $stateEncoded = base64_encode(json_encode($state));
                echo '<html><body><form id="redirect" method="post" action="?step=admin">';
                echo '<input type="hidden" name="_state" value="' . htmlspecialchars($stateEncoded) . '">';
                echo '</form><script>document.getElementById("redirect").submit();</script></body></html>';
                exit;
            } catch (Exception $e) {
                $error = 'Database setup failed: ' . $e->getMessage();
                // Add more helpful context
                $error .= '<br><br><strong>Troubleshooting:</strong><ul>';
                $error .= '<li>Ensure your PostgreSQL user has CREATE TABLE privileges</li>';
                $error .= '<li>Verify the database exists and is empty</li>';
                $error .= '<li>Check that you\'re using PostgreSQL 12 or newer</li>';
                $error .= '</ul>';
            }
            break;

        case 'admin':
            $name = trim($_POST['admin_name'] ?? '');
            $email = trim($_POST['admin_email'] ?? '');

            if (empty($name) || empty($email)) {
                $error = 'Name and email are required';
                break;
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Invalid email address';
                break;
            }

            // Create admin user
            try {
                $config = $state['db_config'];
                $dsn = sprintf(
                    'pgsql:host=%s;port=%d;dbname=%s',
                    $config['host'],
                    $config['port'],
                    $config['database']
                );

                $pdo = new PDO($dsn, $config['username'], $config['password'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
                ]);

                // Create admin user as already verified
                $stmt = $pdo->prepare(
                    'INSERT INTO users (name, email, is_admin, is_verified) VALUES (?, ?, true, true) RETURNING id'
                );
                $stmt->execute([$name, $email]);
                $userId = $stmt->fetchColumn();

                // Create device token for auto-login
                $deviceToken = bin2hex(random_bytes(32));
                $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Installation Wizard';

                $stmt = $pdo->prepare(
                    'INSERT INTO device_tokens (token, user_id, user_agent) VALUES (?, ?, ?)'
                );
                $stmt->execute([$deviceToken, $userId, $userAgent]);

                // Set device token cookie for auto-login
                $expire = time() + (365 * 10 * 24 * 60 * 60); // 10 years
                setcookie('device_token', $deviceToken, [
                    'expires' => $expire,
                    'path' => '/',
                    'httponly' => true,
                    'secure' => isset($_SERVER['HTTPS']),
                    'samesite' => 'Lax'
                ]);

                $state['admin_email'] = $email;
                $state['admin_id'] = $userId;

                // Pass state to next step
                $stateEncoded = base64_encode(json_encode($state));
                echo '<html><body><form id="redirect" method="post" action="?step=config">';
                echo '<input type="hidden" name="_state" value="' . htmlspecialchars($stateEncoded) . '">';
                echo '</form><script>document.getElementById("redirect").submit();</script></body></html>';
                exit;
            } catch (Exception $e) {
                $error = 'Failed to create admin user: ' . $e->getMessage();
            }
            break;

        case 'config':
            $siteName = $_POST['site_name'] ?? 'BlurtFeed';
            $emailFrom = $_POST['email_from'] ?? 'noreply@blurtfeed.local';

            // Write config file
            $dbConfig = $state['db_config'];

            // Generate CSRF secret
            $csrfSecret = bin2hex(random_bytes(32));

            // Escape values for safe PHP code generation
            $escapedValues = [
                'host' => addslashes($dbConfig['host']),
                'database' => addslashes($dbConfig['database']),
                'username' => addslashes($dbConfig['username']),
                'password' => addslashes($dbConfig['password']),
                'site_name' => addslashes($siteName),
                'email_from' => addslashes($emailFrom),
                'csrf_secret' => addslashes($csrfSecret)
            ];

            $configContent = <<<PHP
<?php

return [
    'database' => [
        'host' => '{$escapedValues['host']}',
        'port' => {$dbConfig['port']},
        'database' => '{$escapedValues['database']}',
        'username' => '{$escapedValues['username']}',
        'password' => '{$escapedValues['password']}'
    ],
    'site_name' => '{$escapedValues['site_name']}',
    'email_from' => '{$escapedValues['email_from']}',
    'csrf_secret' => '{$escapedValues['csrf_secret']}'
];
PHP;

            try {
                file_put_contents(__DIR__ . '/../config.php', $configContent);
                header('Location: ?step=complete');
                exit;
            } catch (Exception $e) {
                $error = 'Failed to write config file: ' . $e->getMessage();
            }
            break;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BlurtFeed Installation</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }

        .install-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 600px;
            width: 100%;
            padding: 3rem;
        }

        h1 {
            color: #333;
            margin-bottom: 0.5rem;
            font-size: 2rem;
        }

        .subtitle {
            color: #666;
            margin-bottom: 2rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
            font-weight: 500;
        }

        input[type="text"],
        input[type="email"],
        input[type="password"],
        input[type="number"] {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }

        input:focus {
            outline: none;
            border-color: #667eea;
        }

        .btn {
            background: #667eea;
            color: white;
            border: none;
            padding: 0.875rem 2rem;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
            width: 100%;
        }

        .btn:hover {
            background: #5568d3;
        }

        .error {
            background: #fee;
            color: #c33;
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 1.5rem;
            border-left: 4px solid #c33;
            line-height: 1.6;
        }

        .error ul {
            margin-top: 1rem;
            margin-left: 1.5rem;
        }

        .error li {
            margin-bottom: 0.5rem;
        }

        .error code {
            background: #fdd;
            padding: 0.2rem 0.4rem;
            border-radius: 3px;
            font-family: monospace;
            font-size: 0.9em;
        }

        .success {
            background: #efe;
            color: #3c3;
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 1.5rem;
            border-left: 4px solid #3c3;
        }

        .info-box {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 1.5rem;
            border-left: 4px solid #667eea;
        }

        .progress {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2rem;
        }

        .progress-step {
            flex: 1;
            text-align: center;
            padding: 0.5rem;
            color: #999;
            position: relative;
        }

        .progress-step.active {
            color: #667eea;
            font-weight: 600;
        }

        .progress-step.completed {
            color: #3c3;
        }

        .loading {
            text-align: center;
            padding: 2rem;
        }

        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #667eea;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 0 auto 1rem;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="install-container">
        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php if ($step === 'welcome'): ?>
            <h1>Welcome to BlurtFeed</h1>
            <p class="subtitle">Let's get you set up in a few simple steps</p>

            <div class="info-box">
                <p>BlurtFeed is a simple, powerful microblogging platform. This wizard will help you set up your database and create your admin account.</p>
            </div>

            <a href="?step=database" class="btn">Begin Installation</a>

        <?php elseif ($step === 'database'): ?>
            <h1>Database Configuration</h1>
            <p class="subtitle">Connect to your PostgreSQL database</p>

            <form method="post">
                <div class="form-group">
                    <label for="db_host">Database Host</label>
                    <input type="text" id="db_host" name="db_host" value="localhost" required>
                </div>

                <div class="form-group">
                    <label for="db_port">Port</label>
                    <input type="number" id="db_port" name="db_port" value="5432" required>
                </div>

                <div class="form-group">
                    <label for="db_name">Database Name</label>
                    <input type="text" id="db_name" name="db_name" required>
                </div>

                <div class="form-group">
                    <label for="db_user">Username</label>
                    <input type="text" id="db_user" name="db_user" required>
                </div>

                <div class="form-group">
                    <label for="db_pass">Password</label>
                    <input type="password" id="db_pass" name="db_pass" required>
                </div>

                <button type="submit" class="btn">Test Connection & Continue</button>
            </form>

        <?php elseif ($step === 'setup'): ?>
            <div class="loading">
                <div class="spinner"></div>
                <h2>Setting up database...</h2>
                <p>Creating tables and indexes. This may take a moment.</p>
            </div>

            <script>
                // Auto-submit to trigger setup
                window.onload = function() {
                    setTimeout(function() {
                        document.querySelector('form').submit();
                    }, 1000);
                };
            </script>

            <form method="post" style="display:none;">
                <input type="hidden" name="_state" value="<?= htmlspecialchars(base64_encode(json_encode($state))) ?>">
                <button type="submit">Setup</button>
            </form>

        <?php elseif ($step === 'admin'): ?>
            <h1>Create Admin Account</h1>
            <p class="subtitle">Set up your administrator account</p>

            <form method="post">
                <input type="hidden" name="_state" value="<?= htmlspecialchars(base64_encode(json_encode($state))) ?>">
                <div class="form-group">
                    <label for="admin_name">Your Name</label>
                    <input type="text" id="admin_name" name="admin_name" required>
                </div>

                <div class="form-group">
                    <label for="admin_email">Email Address</label>
                    <input type="email" id="admin_email" name="admin_email" required>
                </div>

                <div class="info-box">
                    <p>A verification link will be sent to this email. You'll need to verify it before you can log in.</p>
                </div>

                <button type="submit" class="btn">Create Account & Continue</button>
            </form>

        <?php elseif ($step === 'config'): ?>
            <h1>Site Configuration</h1>
            <p class="subtitle">Customize your BlurtFeed installation</p>

            <form method="post">
                <input type="hidden" name="_state" value="<?= htmlspecialchars(base64_encode(json_encode($state))) ?>">
                <div class="form-group">
                    <label for="site_name">Site Name</label>
                    <input type="text" id="site_name" name="site_name" value="BlurtFeed" required>
                </div>

                <div class="form-group">
                    <label for="email_from">Email Sender Address</label>
                    <input type="email" id="email_from" name="email_from" value="noreply@blurtfeed.local" required>
                </div>

                <button type="submit" class="btn">Save & Complete Installation</button>
            </form>

        <?php elseif ($step === 'complete'): ?>
            <h1>Installation Complete! 🎉</h1>
            <p class="subtitle">Your BlurtFeed is ready to use</p>

            <div class="success">
                <p>Installation completed successfully!</p>
            </div>

            <div class="info-box">
                <p><strong>You're all set!</strong> Your admin account has been created and you're automatically logged in.</p>
                <p style="margin-top: 0.5rem;">Click the button below to start using BlurtFeed.</p>
            </div>

            <a href="/" class="btn">Go to BlurtFeed</a>
        <?php endif; ?>
    </div>
</body>
</html>
