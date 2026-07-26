<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_helpers.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

if (isset($_GET['restart'])) {
    unset($_SESSION['phone_signup']);
    header('Location: register.php');
    exit;
}

$error = '';
$notice = '';
$signup = $_SESSION['phone_signup'] ?? null;
$step = is_array($signup) ? (string) ($signup['step'] ?? 'verify') : 'details';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if (!auth_csrf_is_valid()) {
        $error = app_t('request_expired');
    } else try {
        if ($action === 'start_signup') {
            $fullName = trim((string) ($_POST['full_name'] ?? ''));
            $phone = auth_normalize_phone((string) ($_POST['phone_number'] ?? ''));

            if ($fullName === '' || !auth_is_valid_phone($phone)) {
                $error = app_t('valid_name_phone');
                $step = 'details';
            } else {
                $stmt = $pdo->prepare('SELECT id FROM users WHERE phone_number = ? LIMIT 1');
                $stmt->execute([$phone]);

                if ($stmt->fetch() !== false) {
                    $error = app_t('phone_exists');
                    $step = 'details';
                } else {
                    $code = (string) random_int(100000, 999999);
                    $message = app_t('verification_message') . " {$code}";

                    $_SESSION['phone_signup'] = [
                        'step' => 'verify',
                        'full_name' => $fullName,
                        'phone_number' => $phone,
                        'code_hash' => password_hash($code, PASSWORD_DEFAULT),
                        'expires_at' => time() + 600,
                        'whatsapp_url' => auth_whatsapp_url($phone, $message),
                    ];

                    $signup = $_SESSION['phone_signup'];
                    $step = 'verify';
                    $notice = app_t('code_ready');
                }
            }
        }

        if ($action === 'resend_code' && is_array($signup)) {
            $code = (string) random_int(100000, 999999);
            $message = app_t('verification_message') . " {$code}";

            $_SESSION['phone_signup']['code_hash'] = password_hash($code, PASSWORD_DEFAULT);
            $_SESSION['phone_signup']['expires_at'] = time() + 600;
            $_SESSION['phone_signup']['whatsapp_url'] = auth_whatsapp_url((string) $signup['phone_number'], $message);

            $signup = $_SESSION['phone_signup'];
            $step = 'verify';
            $notice = app_t('new_code_ready');
        }

        if ($action === 'verify_phone' && is_array($signup)) {
            $code = trim((string) ($_POST['verification_code'] ?? ''));

            if (time() > (int) $signup['expires_at']) {
                $error = app_t('code_expired');
                $step = 'verify';
            } elseif (!password_verify($code, (string) $signup['code_hash'])) {
                $error = app_t('code_invalid');
                $step = 'verify';
            } else {
                $_SESSION['phone_signup']['step'] = 'password';
                $_SESSION['phone_signup']['verified_at'] = time();
                $signup = $_SESSION['phone_signup'];
                $step = 'password';
                $notice = app_t('phone_verified');
            }
        }

        if ($action === 'set_password' && is_array($signup)) {
            $password = (string) ($_POST['password'] ?? '');
            $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

            if (($signup['step'] ?? '') !== 'password') {
                $error = app_t('confirm_phone_first');
                $step = 'verify';
            } elseif (strlen($password) < 6) {
                $error = app_t('password_short');
                $step = 'password';
            } elseif ($password !== $confirmPassword) {
                $error = app_t('password_mismatch');
                $step = 'password';
            } else {
                $stmt = $pdo->prepare('SELECT id FROM users WHERE phone_number = ? LIMIT 1');
                $stmt->execute([(string) $signup['phone_number']]);

                if ($stmt->fetch() !== false) {
                    unset($_SESSION['phone_signup']);
                    $error = app_t('phone_now_registered');
                    $step = 'details';
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO users (full_name, phone_number, password_hash, phone_verified_at) VALUES (?, ?, ?, NOW())'
                    );
                    $stmt->execute([
                        (string) $signup['full_name'],
                        (string) $signup['phone_number'],
                        password_hash($password, PASSWORD_DEFAULT),
                    ]);

                    auth_sign_in([
                        'id' => (int) $pdo->lastInsertId(),
                        'full_name' => (string) $signup['full_name'],
                    ]);
                    unset($_SESSION['phone_signup']);
                    header('Location: index.php');
                    exit;
                }
            }
        }
    } catch (PDOException) {
        $error = app_t('db_failed');
    }
}

$signup = $_SESSION['phone_signup'] ?? $signup;
$fullNameValue = is_array($signup) ? (string) ($signup['full_name'] ?? '') : '';
$phoneValue = is_array($signup) ? (string) ($signup['phone_number'] ?? '') : '';
$whatsappUrl = is_array($signup) ? (string) ($signup['whatsapp_url'] ?? '') : '';
?>
<!doctype html>
<html lang="<?= auth_h(app_lang()) ?>" dir="<?= auth_h(app_dir()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= auth_h(app_t('register_title')) ?></title>
    <link rel="stylesheet" href="styles.css?v=professional-ui-20260708-6">
</head>
<body class="auth-page">
    <?= app_language_switch() ?>
    <main class="auth-shell">
        <section class="auth-panel">
            <div class="auth-brand">
                <img src="assets/mark.svg" alt="" width="48" height="48">
                <div>
                    <strong><?= auth_h(app_t('register')) ?></strong>
                    <span><?= auth_h(app_t('register_subtitle')) ?></span>
                </div>
            </div>

            <?php if ($error !== ''): ?>
                <div class="auth-alert" role="alert"><?= auth_h($error) ?></div>
            <?php endif; ?>

            <?php if ($notice !== ''): ?>
                <div class="notice" role="status"><?= auth_h($notice) ?></div>
            <?php endif; ?>

            <?php if ($step === 'details'): ?>
                <form class="auth-form" method="post">
                    <?= auth_csrf_input() ?>
                    <input type="hidden" name="action" value="start_signup">
                    <label>
                        <?= auth_h(app_t('username')) ?>
                        <input name="full_name" type="text" value="<?= auth_h($fullNameValue) ?>" autocomplete="name" required>
                    </label>
                    <label>
                        <?= auth_h(app_t('phone_number')) ?>
                        <input name="phone_number" type="tel" value="<?= auth_h($phoneValue) ?>" inputmode="tel" autocomplete="tel" placeholder="96170123456" required>
                    </label>
                    <button type="submit"><?= auth_h(app_t('register_number')) ?></button>
                </form>
            <?php elseif ($step === 'verify'): ?>
                <div class="auth-summary">
                    <strong><?= auth_h($fullNameValue) ?></strong>
                    <span><?= auth_h($phoneValue) ?></span>
                </div>

                <?php if ($whatsappUrl !== ''): ?>
                    <a class="whatsapp-action auth-wide-action" href="<?= auth_h($whatsappUrl) ?>" target="_blank" rel="noopener"><?= auth_h(app_t('send_code_whatsapp')) ?></a>
                <?php endif; ?>

                <form class="auth-form" method="post">
                    <?= auth_csrf_input() ?>
                    <input type="hidden" name="action" value="verify_phone">
                    <label>
                        <?= auth_h(app_t('verification_code')) ?>
                        <input name="verification_code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required>
                    </label>
                    <button type="submit"><?= auth_h(app_t('confirm_phone')) ?></button>
                </form>

                <form class="auth-form compact-auth-form" method="post">
                    <?= auth_csrf_input() ?>
                    <input type="hidden" name="action" value="resend_code">
                    <button type="submit" class="secondary-button"><?= auth_h(app_t('resend_code')) ?></button>
                </form>
            <?php elseif ($step === 'password'): ?>
                <div class="auth-summary">
                    <strong><?= auth_h(app_t('phone_confirmed')) ?></strong>
                    <span><?= auth_h($phoneValue) ?></span>
                </div>

                <form class="auth-form" method="post">
                    <?= auth_csrf_input() ?>
                    <input type="hidden" name="action" value="set_password">
                    <label>
                        <?= auth_h(app_t('password')) ?>
                        <input name="password" type="password" autocomplete="new-password" minlength="6" required>
                    </label>
                    <label>
                        <?= auth_h(app_t('confirm_password')) ?>
                        <input name="confirm_password" type="password" autocomplete="new-password" minlength="6" required>
                    </label>
                    <button type="submit"><?= auth_h(app_t('create_account_login')) ?></button>
                </form>
            <?php endif; ?>

            <p class="auth-switch">
                <?= auth_h(app_t('already_have_account')) ?> <a href="login.php"><?= auth_h(app_t('login')) ?></a>
                <?php if ($step !== 'details'): ?>
                    <br><a href="register.php?restart=1"><?= auth_h(app_t('change_phone')) ?></a>
                <?php endif; ?>
            </p>
        </section>
    </main>
</body>
</html>
