<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/i18n.php';

//Verificar que el rol es el indicado
ensure_role(ROLE_PROFESOR);

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$userId = $_SESSION['user']['id'] ?? null;

$query = $pdo->prepare('SELECT id, nombre, clase_id FROM profesor WHERE user_id = :uid LIMIT 1');
$query->execute([':uid' => $userId]);
$profesor = $query->fetch();

$claseId = $profesor['clase_id'] ?? null;

//Asignacion de libros
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    //Asignar libro
    if ($_POST['action'] === 'assignBook') {
        $alumnoId = isset($_POST['alumno_id']) ? (int)$_POST['alumno_id'] : 0;
        $bookId   = isset($_POST['book_id']) ? (int)$_POST['book_id'] : 0;

        if ($alumnoId > 0 && $bookId > 0) {
            $userId = $_SESSION['user']['id'] ?? null;
            $query = $pdo->prepare('SELECT clase_id FROM profesor WHERE user_id = :uid LIMIT 1');
            $query->execute([':uid' => $userId]);
            $prof = $query->fetch();
            $profClaseId = $prof['clase_id'] ?? null;

            $query = $pdo->prepare('
                UPDATE libro
                SET alumnoAsignado = :aid,
                    asignado = 1,
                    fechaAsignacion = NOW()
                WHERE id = :bid AND claseAsignada = :cid
                LIMIT 1
            ');
            $query->execute([
                ':aid' => $alumnoId,
                ':bid' => $bookId,
                ':cid' => $profClaseId
            ]);
        }

        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }

    //Desasignar libro
    if ($_POST['action'] === 'unassign_book') {
        $bookId = isset($_POST['book_id']) ? (int)$_POST['book_id'] : 0;

        if ($bookId > 0) {
            $userId = $_SESSION['user']['id'] ?? null;
            $query = $pdo->prepare('SELECT clase_id FROM Profesor WHERE user_id = :uid LIMIT 1');
            $query->execute([':uid' => $userId]);
            $prof = $query->fetch();
            $profClaseId = $prof['clase_id'] ?? null;

            $query = $pdo->prepare('
                UPDATE libro
                SET alumnoAsignado = NULL,
                    asignado = 0,
                    fechaAsignacion = NULL
                WHERE id = :bid AND claseAsignada = :cid
                LIMIT 1
            ');
            $query->execute([
                ':bid' => $bookId,
                ':cid' => $profClaseId
            ]);
        }

        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

//Obtener nombre de la clase
$claseNombre = null;
if ($claseId) {
    $query = $pdo->prepare('SELECT nombre FROM Clase WHERE id = :cid LIMIT 1');
    $query->execute([':cid' => $claseId]);
    $clase = $query->fetch();
    $claseNombre = $clase['nombre'] ?? null;
}

//Obtener libros de la clase
$query = $pdo->prepare('SELECT id, nombre FROM Libro WHERE claseAsignada = :cid AND asignado = 0 ORDER BY nombre');
$query->execute([':cid' => $claseId]);
$booksForClass = $query->fetchAll();

//Obtener alumnos de la clase y sus libros asignados
$query = $pdo->prepare('
    SELECT
      a.id AS alumno_id,
      a.nombre AS alumno_nombre,
      l.id AS libro_id,
      l.nombre AS libro_nombre,
      l.fechaAsignacion
    FROM alumno a
    LEFT JOIN libro l ON l.alumnoAsignado = a.id
    WHERE a.clase_id = :cid
    ORDER BY a.nombre, l.fechaAsignacion
');
$query->execute([':cid' => $claseId]);
$rows = $query->fetchAll();

//Agrupar por alumno
$alumnos = [];
foreach ($rows as $r) {
    $aid = $r['alumno_id'];
    if (!isset($alumnos[$aid])) {
        $alumnos[$aid] = [
            'id' => $aid,
            'nombre' => $r['alumno_nombre'],
            'libros' => []
        ];
    }
    if ($r['libro_id'] !== null) {
        $alumnos[$aid]['libros'][] = [
            'id' => $r['libro_id'],
            'nombre' => $r['libro_nombre'],
            'fechaAsignacion' => $r['fechaAsignacion']
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="assets/styles.css">
    <title><?= e(trad('prof.title')) ?></title>
</head>
<body>
<div class="lang-switcher">
    <a href="?lang=es"><?= e(trad('nav.lang.es')) ?></a>
    <a href="?lang=ca"><?= e(trad('nav.lang.ca')) ?></a>
</div>
<div class="container">
    <h1><?= e(strtr(trad('prof.heading'), ['{name}' => $profesor['nombre']])) ?></h1>
    <?php if ($claseNombre): ?>
        <p><?= e(strtr(trad('prof.class'), ['{name}' => $claseNombre])) ?></p>
    <?php endif; ?>

    <?php if (empty($alumnos)): ?>
        <p><?= e(trad('prof.no_students')) ?></p>
    <?php else: ?>
        <?php
        $now = new DateTime();
        foreach ($alumnos as $alumno):
        ?>
            <section>
                <h2><?= e($alumno['nombre'] ?? 'Alumno') ?></h2>

                <?php if (empty($alumno['libros'])): ?>
                    <p><?= e(trad('prof.no_books')) ?></p>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th><?= e(trad('prof.book_name')) ?></th>
                                <th><?= e(trad('prof.assignment_date')) ?></th>
                                <th><?= e(trad('prof.due_date')) ?></th>
                                <th><?= e(trad('prof.action')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($alumno['libros'] as $libro):
                            $fa = $libro['fechaAsignacion'] ? new DateTime($libro['fechaAsignacion']) : null;
                            $devolucion = $fa ? (clone $fa)->modify('+14 days') : null;
                            $isOverdue = $devolucion ? ($now > $devolucion) : false;
                        ?>
                            <tr class="<?= $isOverdue ? 'overdue' : '' ?>">
                                <td><?= e($libro['nombre']) ?></td>
                                <td><?= $fa ? e($fa->format('Y-m-d H:i')) : 'N/A' ?></td>
                                <td><?= $devolucion ? e($devolucion->format('Y-m-d H:i')) : 'N/A' ?></td>
                                <td>
                                    <!--Formulario para desasignar libro-->
                                    <form method="post" action="" onsubmit='return confirm("<?= e(trad('prof.unassign.confirm')) ?>");'>
                                        <input type="hidden" name="action" value="unassign_book">
                                        <input type="hidden" name="book_id" value="<?= e($libro['id']) ?>">
                                        <button class="btn-danger"><?= e(trad('prof.unassign')) ?></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>

                <!--Formulario para asignar libro a alumno-->
                <form class="assign-form" method="post" action="">
                    <input type="hidden" name="action" value="assignBook">
                    <input type="hidden" name="alumno_id" value="<?= e($alumno['id']) ?>">
                    <label>
                        <?= e(trad('prof.book')) ?>:
                        <select name="book_id" required>
                            <option value=""><?= e(trad('prof.select_book')) ?></option>
                            <?php foreach ($booksForClass as $b): ?>
                                <option value="<?= e($b['id']) ?>"><?= e($b['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <button type="submit"><?= e(trad('prof.assign')) ?></button>
                </form>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>

    <p class="topbar"><a href="?action=logout"><?= e(trad('nav.logout')) ?></a></p>
</div>
</body>
</html>