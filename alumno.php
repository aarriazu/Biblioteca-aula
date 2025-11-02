<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/i18n.php';

//Verificar que el rol es el indicado
ensure_role(ROLE_ALUMNO);

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$userId = $_SESSION['user']['id'] ?? null;

//Obtener id del alumno asociado al usuario
$query = $pdo->prepare('SELECT id, nombre FROM alumno WHERE user_id = :uid LIMIT 1');
$query->execute([':uid' => $userId]);
$alumno = $query->fetch();

$alumnoId = (int)$alumno['id'];

//Obtener libros asignados al alumno
$query = $pdo->prepare('SELECT id, nombre, fechaAsignacion FROM libro WHERE alumnoAsignado = :aid');
$query->execute([':aid' => $alumnoId]);
$libros = $query->fetchAll();

?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="assets/styles.css">
    <title><?= e(trad('alumno.title')) ?></title>
</head>
<body>
<div class="lang-switcher">
    <a href="?lang=es"><?= e(trad('nav.lang.es')) ?></a>
    <a href="?lang=ca"><?= e(trad('nav.lang.ca')) ?></a>
</div>
<div class="container">
    <h1><?= e($alumno['nombre'] ?? 'Alumno') ?></h1>

    <?php if (!$libros): ?>
        <p><?= e(trad('alumno.no_books')) ?></p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th><?= e(trad('alumno.book')) ?></th>
                    <th><?= e(trad('alumno.assignment_date')) ?></th>
                    <th><?= e(trad('alumno.due_date')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php
                $now = new DateTime();
                foreach ($libros as $libro):
                    $fa = $libro['fechaAsignacion'] ? new DateTime($libro['fechaAsignacion']) : null;
                    $devolucion = $fa ? (clone $fa)->modify('+14 days') : null;
                    $isOverdue = $devolucion ? ($now > $devolucion) : false;
                ?>
                <tr class="<?= $isOverdue ? 'overdue' : '' ?>">
                    <td><?= e($libro['nombre']) ?></td>
                    <td><?= $fa ? e($fa->format('Y-m-d H:i')) : 'N/A' ?></td>
                    <td><?= $devolucion ? e($devolucion->format('Y-m-d H:i')) : 'N/A' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <p class="topbar"><a href="?action=logout"><?= e(trad('nav.logout')) ?></a></p>
</div>
</body>
</html>