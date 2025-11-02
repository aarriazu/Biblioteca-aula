<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/i18n.php';
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

//Si ya hay sesión activa redirige según rol
if (isset($_SESSION['user'])) {
    $rol = $_SESSION['user']['role'] ?? null;
    if ($rol === ROLE_ADMIN) { header('Location: admin.php'); exit; }
    if ($rol === ROLE_PROFESOR) { header('Location: profesor.php'); exit; }
    if ($rol === ROLE_ALUMNO) { header('Location: alumno.php'); exit; }
}

$tab = $_GET['tab'] ?? (($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login_alumno') ? 'student' : 'staff');

?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="assets/styles.css">
    <title><?= e(trad('app.title')) ?></title>
</head>
<body>
<div class="lang-switcher">
    <a href="?tab=<?= e($tab) ?>&lang=es"><?= e(trad('nav.lang.es')) ?></a>
    <a href="?tab=<?= e($tab) ?>&lang=ca"><?= e(trad('nav.lang.ca')) ?></a>
</div>
<div class="container">

    <?php if (!empty($error)): ?><p class="message" style="background:#ffe7e7; color:#b00; border-color:#f3c0c0;"><?= e($error) ?></p><?php endif; ?>

    <nav class="tabs" aria-label="Login tabs">
        <a href="?tab=staff" class="<?= $tab === 'staff' ? 'active' : '' ?>"><?= e(trad('staff.title')) ?></a>
        <a href="?tab=student" class="<?= $tab === 'student' ? 'active' : '' ?>"><?= e(trad('student.title')) ?></a>
    </nav>

    <div class="tab-pane" style="display: <?= $tab === 'staff' ? 'block' : 'none' ?>;">
        <div class="section">
            <h2><?= e(trad('staff.title')) ?></h2>
            <form method="post" action="">
                <input type="hidden" name="action" value="login_staff">
                <label><?= e(trad('label.user')) ?>:
                    <input type="text" name="user" required>
                </label>
                <label><?= e(trad('label.password')) ?>:
                    <input type="password" name="password" required>
                </label>
                <button type="submit"><?= e(trad('button.login')) ?></button>
            </form>
        </div>
    </div>

    <div class="tab-pane" style="display: <?= $tab === 'student' ? 'block' : 'none' ?>;">
        <div class="section">
            <h2><?= e(trad('student.title')) ?></h2>
            <form method="post" action="">
                <input type="hidden" name="action" value="login_alumno">
                <label><?= e(trad('student.name')) ?>:
                    <input type="text" name="alumno_nombre" required>
                </label>
                <button type="submit"><?= e(trad('button.login.student')) ?></button>
            </form>
        </div>
    </div>
</div>
</body>
</html>