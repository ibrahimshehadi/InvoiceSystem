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

$error = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_csrf_is_valid()) {
        $error = app_t('request_expired');
    } else {
        $phone = auth_normalize_phone((string) ($_POST['phone_number'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if (!auth_is_valid_phone($phone) || $password === '') {
            $error = app_t('login_invalid_input');
        } else {
            try {
                $stmt = $pdo->prepare('SELECT * FROM users WHERE phone_number = ? LIMIT 1');
                $stmt->execute([$phone]);
                $user = $stmt->fetch();

                if ($user !== false && password_verify($password, (string) $user['password_hash'])) {
                    auth_sign_in($user);
                    header('Location: index.php');
                    exit;
                }

                $error = app_t('login_failed');
            } catch (PDOException) {
                $error = app_t('db_failed');
            }
        }
    }
}
?>
<!doctype html>
<html lang="<?= auth_h(app_lang()) ?>" dir="<?= auth_h(app_dir()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= auth_h(app_t('login_title')) ?></title>
    <link rel="stylesheet" href="styles.css?v=show-password-20260711">
</head>
<body class="auth-page">
    <?= app_language_switch() ?>
    <main class="auth-shell">
        <section class="auth-panel">
            <div class="auth-brand">
                <img src="assets/mark.svg" alt="" width="48" height="48">
                <div>
                    <strong><?= auth_h(app_t('login')) ?></strong>
                    <span><?= auth_h(app_t('login_subtitle')) ?></span>
                </div>
            </div>

            <?php if ($error !== ''): ?>
                <div class="auth-alert" role="alert"><?= auth_h($error) ?></div>
            <?php endif; ?>

            <form class="auth-form" method="post">
                <?= auth_csrf_input() ?>
                <label>
                    <?= auth_h(app_t('phone_number')) ?>
                    <input name="phone_number" type="tel" value="<?= auth_h($phone) ?>" inputmode="tel" autocomplete="tel" placeholder="96170123456" required>
                </label>
                <label>
                    <?= auth_h(app_t('password')) ?>
                    <span class="password-field">
                        <input id="loginPassword" name="password" type="password" autocomplete="current-password" required>
                        <button
                            class="password-toggle"
                            type="button"
                            data-target="loginPassword"
                            data-show-label="<?= auth_h(app_t('show_password')) ?>"
                            data-hide-label="<?= auth_h(app_t('hide_password')) ?>"
                            aria-label="<?= auth_h(app_t('show_password')) ?>"
                        ><?= auth_h(app_t('show_password')) ?></button>
                    </span>
                </label>
                <button type="submit"><?= auth_h(app_t('login')) ?></button>
            </form>

            <p class="auth-switch">
                <?= auth_h(app_t('new_account_prompt')) ?> <a href="register.php"><?= auth_h(app_t('create_new_account')) ?></a>
            </p>
        </section>
    </main>
    <script>
        document.querySelectorAll(".password-toggle").forEach((toggle) => {
            toggle.addEventListener("click", () => {
                const input = document.getElementById(toggle.dataset.target);
                if (!input) {
                    return;
                }

                const shouldShow = input.type === "password";
                input.type = shouldShow ? "text" : "password";
                const label = shouldShow ? toggle.dataset.hideLabel : toggle.dataset.showLabel;
                toggle.textContent = label;
                toggle.setAttribute("aria-label", label);
            });
        });
    </script>
</body>
</html>
