<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/i18n.php';

//Verificar que el rol es el indicado
ensure_role(ROLE_ADMIN);

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

//Determinar pestaña activa
$tab = $_GET['tab'] ?? 'class';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    //Asignar libro a clase
    if ($action === 'assign_to_class') {
        $classId = isset($_POST['class_id']) ? (int)$_POST['class_id'] : 0;
        $bookId  = isset($_POST['book_id']) ? (int)$_POST['book_id'] : 0;
        if ($classId > 0 && $bookId > 0) {
            $query = $pdo->prepare('UPDATE libro SET claseAsignada = :cid WHERE id = :bid');
            $query->execute([':cid' => $classId, ':bid' => $bookId]);
        }
        header('Location: admin.php?class_id=' . $classId . '&tab=class');
        exit;
    }

    //Desasignar libro de una clase 
    if ($action === 'unassign_from_class') {
        $classId = isset($_POST['class_id']) ? (int)$_POST['class_id'] : 0;
        $bookId = isset($_POST['book_id']) ? (int)$_POST['book_id'] : 0;
        if ($classId > 0 && $bookId > 0) {
            $query = $pdo->prepare('UPDATE libro SET alumnoAsignado = NULL, asignado = 0, fechaAsignacion = NULL, claseAsignada = NULL WHERE id = :bid AND claseAsignada = :cid');
            $query->execute([':bid' => $bookId, ':cid' => $classId]);
        }
        header('Location: admin.php?class_id=' . $classId . '&tab=class');
        exit;
    }

    //Previsualizacion de importar clase desde CSV
    if ($action === 'import_class_csv') {
        if (empty($_FILES['csv_file']) || !isset($_FILES['csv_file']['error']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
            header('Location: admin.php?tab=class&msg=import-empty');
            exit;
        }

        $tmp = $_FILES['csv_file']['tmp_name'];
        $fh = @fopen($tmp, 'r');
        if (!$fh) {
            header('Location: admin.php?tab=class&msg=import-invalid');
            exit;
        }

        $rows = [];
        while (($data = fgetcsv($fh, 0, ',')) !== false) {
            $data = array_map(fn($v) => trim((string)$v), $data);
            if (count($data) === 1 && $data[0] === '') continue;
            $rows[] = $data;
        }
        fclose($fh);

        if (count($rows) < 2) {
            header('Location: admin.php?tab=class&msg=import-invalid');
            exit;
        }

        $className = trim((string)($rows[0][0] ?? ''));
        $profRow = $rows[1] ?? [];
        if ($className === '' || count($profRow) < 3) {
            header('Location: admin.php?tab=class&msg=import-invalid');
            exit;
        }

        $profDisplayName = trim((string)$profRow[0]);
        $profUsername = trim((string)$profRow[1]);
        $profPass = (string)$profRow[2];
        if ($profDisplayName === '' || $profUsername === '' || $profPass === '') {
            header('Location: admin.php?tab=class&msg=import-invalid');
            exit;
        }

        $alumnos = [];
        for ($i = 2; $i < count($rows); $i++) {
            $row = $rows[$i];
            if (count($row) < 2) { header('Location: admin.php?tab=class&msg=import-invalid'); exit; }
            $name = trim((string)($row[0] ?? ''));
            $user = trim((string)($row[1] ?? ''));
            if ($name === '' || $user === '') { header('Location: admin.php?tab=class&msg=import-invalid'); exit; }
            $alumnos[] = ['nombre' => $name, 'usuario' => $user];
        }

        $conflicts = [
            'class_exists' => false,
            'prof_user_exists' => false,
            'alumnos_user_exists' => []
        ];

        $query = $pdo->prepare('SELECT id FROM clase WHERE nombre = :n LIMIT 1');
        $query ->execute([':n' => $className]);
        if ($query ->fetch()) { $conflicts['class_exists'] = true; }

        $query = $pdo->prepare('SELECT id FROM usuario WHERE nombre = :u LIMIT 1');
        $query->execute([':u' => $profUsername]);
        if ($query->fetch()) { $conflicts['prof_user_exists'] = true; }

        if (!empty($alumnos)) {
            $alumnoUsers = array_map(fn($a) => $a['usuario'], $alumnos);
            $placeholders = implode(',', array_fill(0, count($alumnoUsers), '?'));
            $query = $pdo->prepare("SELECT nombre FROM usuario WHERE nombre IN ($placeholders)");
            $query->execute($alumnoUsers);
            $dups = $query->fetchAll();
            if (!empty($dups)) {
                $conflicts['alumnos_user_exists'] = array_map(fn($r) => $r['nombre'], $dups);
            }
        }

        //Guardar previsualización en sesión
        $_SESSION['pending_class_import'] = [
            'className' => $className,
            'prof' => ['display' => $profDisplayName, 'user' => $profUsername, 'pass' => $profPass],
            'alumnos' => $alumnos,
            'conflicts' => $conflicts,
        ];

        header('Location: admin.php?tab=class&preview=1&msg=import-preview-ready');
        exit;
    }

    //Confirmar importación de clase desde la previsualización
    if ($action === 'confirm_import_class') {
        $pending = $_SESSION['pending_class_import'] ?? null;
        if (!$pending) {
            header('Location: admin.php?tab=class&msg=import-preview-missing');
            exit;
        }

        $className = $pending['className'] ?? '';
        $prof = $pending['prof'] ?? [];
        $alumnos = $pending['alumnos'] ?? [];

        try {
            $pdo->beginTransaction();

            //Revalidar conflictos justo antes de insertar
            $query = $pdo->prepare('SELECT id FROM clase WHERE nombre = :n LIMIT 1');
            $query->execute([':n' => $className]);
            if ($query->fetch()) { throw new Exception('class-exists'); }

            $query = $pdo->prepare('SELECT id FROM usuario WHERE nombre = :u LIMIT 1');
            $query->execute([':u' => $prof['user']]);
            if ($query->fetch()) { throw new Exception('prof-exists'); }

            if (!empty($alumnos)) {
                $alumnoUsers = array_map(fn($a) => $a['usuario'], $alumnos);
                $placeholders = implode(',', array_fill(0, count($alumnoUsers), '?'));
                $query = $pdo->prepare("SELECT 1 FROM usuario WHERE nombre IN ($placeholders) LIMIT 1");
                $query->execute($alumnoUsers);
                if ($query->fetch()) { throw new Exception('alumnos-exist'); }
            }

            //Insertar clase
            $query = $pdo->prepare('INSERT INTO clase (nombre) VALUES (:n)');
            $query->execute([':n' => $className]);
            $classId = (int)$pdo->lastInsertId();

            //Insertar profesor
            $query = $pdo->prepare("INSERT INTO usuario (nombre, contrasena, rol) VALUES (:n, :p, 'profesor')");
            $query->execute([':n' => $prof['user'], ':p' => $prof['pass']]);
            $profUserId = (int)$pdo->lastInsertId();

            $query = $pdo->prepare('INSERT INTO profesor (user_id, nombre, clase_id) VALUES (:uid, :nom, :cid)');
            $query->execute([':uid' => $profUserId, ':nom' => $prof['display'], ':cid' => $classId]);

            //Insertar alumnos
            if (!empty($alumnos)) {
                $queryInsertAlumnoUser = $pdo->prepare("INSERT INTO usuario (nombre, contrasena, rol) VALUES (:n, 'alumno', 'alumno')");
                $queryInsertAlumno = $pdo->prepare('INSERT INTO alumno (user_id, nombre, clase_id) VALUES (:uid, :nom, :cid)');
                foreach ($alumnos as $al) {
                    $queryInsertAlumnoUser->execute([':n' => $al['usuario']]);
                    $aluUserId = (int)$pdo->lastInsertId();
                    $queryInsertAlumno->execute([':uid' => $aluUserId, ':nom' => $al['nombre'], ':cid' => $classId]);
                }
            }

            $pdo->commit();
            unset($_SESSION['pending_class_import']);
            header('Location: admin.php?tab=class&class_id=' . $classId . '&msg=import-ok-created');
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            header('Location: admin.php?tab=class&msg=import-error');
            exit;
        }
    }

    //Cancelar importacion
    if ($action === 'cancel_import_class') {
        unset($_SESSION['pending_class_import']);
        header('Location: admin.php?tab=class&msg=import-preview-canceled');
        exit;
    }

    //Dar de baja una clase
    if ($action === 'delete_class') {
        $classId = isset($_POST['class_id']) ? (int)$_POST['class_id'] : 0;
        if ($classId > 0) {
            try {
                $pdo->beginTransaction();

                //Obtener ids de alumnos
                $query = $pdo->prepare('SELECT id FROM alumno WHERE clase_id = :cid');
                $query->execute([':cid' => $classId]);
                $alumnosIds = array_column($query->fetchAll(), 'id');

                //Desasignar libros de esos alumnos
                if (!empty($alumnosIds)) {
                    $placeholders = implode(',', array_fill(0, count($alumnosIds), '?'));
                    $query = "UPDATE libro SET alumnoAsignado = NULL, asignado = 0, fechaAsignacion = NULL WHERE alumnoAsignado IN ($placeholders)";
                    $stmtUnassignStudents = $pdo->prepare($query);
                    $stmtUnassignStudents->execute($alumnosIds);
                }

                //Desasignar libros
                $query = $pdo->prepare('UPDATE libro SET claseAsignada = NULL WHERE claseAsignada = :cid');
                $query->execute([':cid' => $classId]);

                $query = $pdo->prepare('SELECT user_id FROM profesor WHERE clase_id = :cid');
                $query->execute([':cid' => $classId]);
                $profUserIds = array_column($query->fetchAll(), 'user_id');

                $query = $pdo->prepare('SELECT user_id FROM alumno WHERE clase_id = :cid');
                $query->execute([':cid' => $classId]);
                $alumnoUserIds = array_column($query->fetchAll(), 'user_id');

                //Eliminar profesor
                $query = $pdo->prepare('DELETE FROM profesor WHERE clase_id = :cid');
                $query->execute([':cid' => $classId]);

                //Eliminar alumnos de la clase
                $query = $pdo->prepare('DELETE FROM alumno WHERE clase_id = :cid');
                $query->execute([':cid' => $classId]);

                //Eliminar usuarios vinculados (profesor y alumnos)
                $allUserIds = array_values(array_unique(array_merge($profUserIds, $alumnoUserIds)));
                if (!empty($allUserIds)) {
                    $placeholders = implode(',', array_fill(0, count($allUserIds), '?'));
                    $query = $pdo->prepare("DELETE FROM usuario WHERE id IN ($placeholders)");
                    $query->execute($allUserIds);
                }

                //Eliminar la clase
                $query = $pdo->prepare('DELETE FROM clase WHERE id = :cid');
                $query->execute([':cid' => $classId]);

                $pdo->commit();
                header('Location: admin.php?tab=class&msg=class-deleted');
                exit;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                header('Location: admin.php?tab=class&msg=class-delete-error');
                exit;
            }
        } else {
            header('Location: admin.php?tab=class&msg=class-id-missing');
            exit;
        }
    }

    //Insertar nuevo libro
    if ($action === 'create_book') {
        $name = trim((string)($_POST['book_name'] ?? ''));
        if ($name === '') {
            header('Location: admin.php?tab=books&msg=book-name-missing');
            exit;
        }
        try {
            $query = $pdo->prepare('INSERT INTO libro (nombre) VALUES (:name)');
            $query->execute([':name' => $name]);
            header('Location: admin.php?tab=books&msg=book-created');
            exit;
        } catch (Throwable $e) {
            header('Location: admin.php?tab=books&msg=book-create-error');
            exit;
        }
    }

    //Dar de baja un libro si no está asignado a ninguna clase
    if ($action === 'delete_book') {
        $bookId  = isset($_POST['book_id']) ? (int)$_POST['book_id'] : 0;
        if ($bookId <= 0) {
            header('Location: admin.php?tab=books&msg=book-id-missing');
            exit;
        }
        try {
            $query = $pdo->prepare('DELETE FROM libro WHERE id = :bid AND claseAsignada IS NULL');
            $query->execute([':bid' => $bookId]);
            if ($query->rowCount() > 0) {
                header('Location: admin.php?tab=books&msg=book-deleted');
            } else {
                header('Location: admin.php?tab=books&msg=book-not-deleted');
            }
            exit;
        } catch (Throwable $e) {
            header('Location: admin.php?tab=books&msg=book-delete-error');
            exit;
        }
    }
}

//Obtener lista de clases para el dropdown
$classesQuery = $pdo->query('SELECT id, nombre FROM clase ORDER BY nombre')->fetchAll();

$selectedClassId = isset($_GET['class_id']) ? (int)$_GET['class_id'] : null;
$classInfo = null;
$profesor = null;
$alumnos = [];
$booksAssigned = [];
$booksUnassigned = [];

if ($selectedClassId) {
    // Info de la clase
    $query = $pdo->prepare('SELECT id, nombre FROM clase WHERE id = :cid LIMIT 1');
    $query->execute([':cid' => $selectedClassId]);
    $classInfo = $query->fetch();

    $query = $pdo->prepare('
        SELECT pr.id AS profesor_id, pr.nombre AS profesor_nombre, u.nombre AS usuario_nombre
        FROM profesor pr
        LEFT JOIN usuario u ON u.id = pr.user_id
        WHERE pr.clase_id = :cid
        LIMIT 1
    ');
    $query->execute([':cid' => $selectedClassId]);
    $profesor = $query->fetch();

    $query = $pdo->prepare('SELECT id, nombre FROM alumno WHERE clase_id = :cid ORDER BY nombre');
    $query->execute([':cid' => $selectedClassId]);
    $alumnos = $query->fetchAll();

    $query = $pdo->prepare('
        SELECT l.id, l.nombre, l.alumnoAsignado, l.fechaAsignacion, al.nombre AS alumno_nombre
        FROM libro l
        LEFT JOIN alumno al ON al.id = l.alumnoAsignado
        WHERE l.claseAsignada = :cid
        ORDER BY l.nombre
    ');
    $query->execute([':cid' => $selectedClassId]);
    $booksAssigned = $query->fetchAll();

    $query = $pdo->prepare('SELECT id, nombre FROM libro WHERE claseAsignada IS NULL ORDER BY nombre');
    $query->execute();
    $booksUnassigned = $query->fetchAll();
}

//Lista de libros
$allBooks = $pdo->query('
    SELECT
        l.id,
        l.nombre,
        l.claseAsignada,
        c.nombre AS clase_nombre,
        l.alumnoAsignado,
        a.nombre AS alumno_nombre,
        l.fechaAsignacion
    FROM libro l
    LEFT JOIN clase c ON c.id = l.claseAsignada
    LEFT JOIN alumno a ON a.id = l.alumnoAsignado
    ORDER BY l.nombre
')->fetchAll();

//Estadisticas
//Conteo de alumnos por clase
$classStudents = $pdo->query('
    SELECT c.id, c.nombre AS clase, COUNT(a.id) AS total_alumnos
    FROM clase c
    LEFT JOIN alumno a ON a.clase_id = c.id
    GROUP BY c.id, c.nombre
    ORDER BY c.nombre
')->fetchAll();
$reportClassLabels = array_map(fn($r) => $r['clase'], $classStudents);
$reportClassValues = array_map(fn($r) => (int)$r['total_alumnos'], $classStudents);

//Libros por clase
$booksByClass = $pdo->query('
    SELECT c.id, c.nombre AS clase, COUNT(l.id) AS total_libros
    FROM clase c
    LEFT JOIN libro l ON l.claseAsignada = c.id
    GROUP BY c.id, c.nombre
    ORDER BY c.nombre
')->fetchAll();
$reportBooksLabels = array_map(fn($r) => $r['clase'], $booksByClass);
$reportBooksValues = array_map(fn($r) => (int)$r['total_libros'], $booksByClass);
$query = $pdo->query('SELECT COUNT(*) AS total FROM libro WHERE claseAsignada IS NULL');
$noClassCount = (int)($query->fetch()['total'] ?? 0);
if ($noClassCount > 0) {
    $reportBooksLabels[] = trad('reports.no_class_label');
    $reportBooksValues[] = $noClassCount;
}
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="assets/styles.css">
    <title><?= e(trad('admin.title')) ?></title>
</head>
<body>
<div class="lang-switcher">
    <a href="?tab=<?= e($tab) ?>&lang=es"><?= e(trad('nav.lang.es')) ?></a>
    <a href="?tab=<?= e($tab) ?>&lang=ca"><?= e(trad('nav.lang.ca')) ?></a>
</div>
<div class="container">
    <h1><?= e(trad('admin.heading')) ?></h1>
    <p><a href="?action=logout"><?= e(trad('nav.logout')) ?></a></p>

    <nav class="tabs" aria-label="Admin tabs">
        <a href="?tab=class<?= $selectedClassId ? '&class_id=' . e($selectedClassId) : '' ?>" class="<?= $tab === 'class' ? 'active' : '' ?>"><?= e(trad('tab.classes')) ?></a>
    <a href="?tab=books" class="<?= $tab === 'books' ? 'active' : '' ?>"><?= e(trad('tab.books')) ?></a>
    <a href="?tab=reports" class="<?= $tab === 'reports' ? 'active' : '' ?>"><?= e(trad('tab.reports')) ?></a>
    </nav>

    <div class="tab-pane" style="display: <?= $tab === 'class' ? 'block' : 'none' ?>;">
        <?php if (!empty($_GET['msg'])): ?>
            <p class="message">
                <?php
                $messages = [
                    'import-preview-ready' => trad('msg.import_preview_ready'),
                    'import-ok-created' => trad('msg.import_ok_created'),
                    'import-empty' => trad('msg.import_empty'),
                    'import-invalid' => trad('msg.import_invalid'),
                    'import-preview-missing' => trad('msg.import_preview_missing'),
                    'import-preview-canceled' => trad('msg.import_preview_canceled'),
                    'import-class-exists' => trad('msg.import_class_exists'),
                    'import-prof-exists' => trad('msg.import_prof_exists'),
                    'import-alumnos-exist' => trad('msg.import_alumnos_exist'),
                    'import-error' => trad('msg.import_error'),
                    'class-deleted' => trad('msg.class_deleted'),
                    'class-delete-error' => trad('msg.class_delete_error'),
                    'class-id-missing' => trad('msg.class_id_missing'),
                ];
                $code = (string)($_GET['msg'] ?? '');
                echo e($messages[$code] ?? '');
                ?>
            </p>
        <?php endif; ?>

        <!--Pestaña Clases-->

        <!--Gestion de clases-->
        <div class="section">
            <form method="get" action="">
                <label><?= e(trad('admin.select_class')) ?>:
                    <select name="class_id" onchange="this.form.submit()">
                        <option value=""><?= e(trad('select.choose')) ?></option>
                        <?php foreach ($classesQuery as $c): ?>
                            <option value="<?= e($c['id']) ?>" <?= ($selectedClassId == $c['id']) ? 'selected' : '' ?>>
                                <?= e($c['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <input type="hidden" name="tab" value="class">
                <noscript><button type="submit"><?= e(trad('admin.view')) ?></button></noscript>
            </form>
        </div>

        <?php
            $pendingPreview = $_SESSION['pending_class_import'] ?? null;
            if (isset($_GET['preview']) && $pendingPreview):
        ?>
            <div class="section" style="border:1px dashed #999; padding:12px; background:#fafafa">
                <h2><?= e(trad('admin.import.preview_title')) ?></h2>
                <p><strong><?= e(trad('admin.import.preview.class')) ?>:</strong> <?= e($pendingPreview['className'] ?? '') ?></p>
                <p><strong><?= e(trad('admin.import.preview.teacher')) ?>:</strong> <?= e($pendingPreview['prof']['display'] ?? '') ?> (<?= e(trad('admin.import.preview.username')) ?>: <?= e($pendingPreview['prof']['user'] ?? '') ?>)</p>
                <p><strong><?= e(trad('admin.import.preview.students')) ?>:</strong> <?= isset($pendingPreview['alumnos']) ? count($pendingPreview['alumnos']) : 0 ?></p>
                <?php if (!empty($pendingPreview['alumnos'])): ?>
                    <ul>
                        <?php foreach ($pendingPreview['alumnos'] as $al): ?>
                            <li><?= e($al['nombre']) ?> (<?= e(trad('admin.import.preview.username')) ?>: <?= e($al['usuario']) ?>)</li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <?php
                    $conf = $pendingPreview['conflicts'] ?? ['class_exists'=>false,'prof_user_exists'=>false,'alumnos_user_exists'=>[]];
                    $hasConf = ($conf['class_exists'] ?? false) || ($conf['prof_user_exists'] ?? false) || !empty($conf['alumnos_user_exists']);
                ?>
                <?php if ($hasConf): ?>
                    <div style="color:#b00;">
                        <p><?= e(trad('admin.import.preview.conflicts_title')) ?></p>
                        <ul>
                            <?php if (!empty($conf['class_exists'])): ?>
                                <li><?= e(strtr(trad('admin.import.preview.class_exists'), ['{class}' => $pendingPreview['className']])) ?></li>
                            <?php endif; ?>
                            <?php if (!empty($conf['prof_user_exists'])): ?>
                                <li><?= e(strtr(trad('admin.import.preview.prof_exists'), ['{user}' => $pendingPreview['prof']['user']])) ?></li>
                            <?php endif; ?>
                            <?php if (!empty($conf['alumnos_user_exists'])): ?>
                                <li><?= e(strtr(trad('admin.import.preview.alumnos_exist'), ['{users}' => implode(', ', $conf['alumnos_user_exists'])])) ?></li>
                            <?php endif; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                <div style="display:flex; gap:8px;">
                    <?php if (!$hasConf): ?>
                        <form method="post" action="">
                            <input type="hidden" name="action" value="confirm_import_class">
                            <button type="submit"><?= e(trad('admin.import.preview.confirm')) ?></button>
                        </form>
                    <?php endif; ?>
                    <form method="post" action="">
                        <input type="hidden" name="action" value="cancel_import_class">
                        <button type="submit"><?= e(trad('admin.import.preview.discard')) ?></button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($selectedClassId && $classInfo): ?>
            <div class="section">
                <h2><?= e(trad('admin.class')) ?>: <?= e($classInfo['nombre']) ?></h2>
                <p><?= e(trad('admin.teacher')) ?>: <?= e($profesor['profesor_nombre'] ?? $profesor['usuario_nombre'] ?? '—') ?></p>
            </div>

            <div class="section">
                <h3><?= e(trad('admin.students')) ?></h3>
                <?php if (empty($alumnos)): ?>
                    <p><?= e(trad('admin.no_students')) ?></p>
                <?php else: ?>
                    <ul>
                        <?php foreach ($alumnos as $al): ?>
                            <li><?= e($al['nombre']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <div class="section">
                <h3><?= e(trad('admin.assigned_books')) ?></h3>
                <?php if (empty($booksAssigned)): ?>
                    <p><?= e(trad('admin.no_books_in_class')) ?></p>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th><?= e(trad('book.name')) ?></th>
                                <th><?= e(trad('book.assigned_to_student')) ?></th>
                                <th><?= e(trad('book.due_date')) ?></th>
                                <th><?= e(trad('action')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $now = new DateTime();
                            foreach ($booksAssigned as $book):
                                $fa = $book['fechaAsignacion'] ? new DateTime($book['fechaAsignacion']) : null;
                                $devolucion = $fa ? (clone $fa)->modify('+14 days') : null;
                                $isOverdue = $devolucion ? ($now > $devolucion) : false;
                            ?>
                            <tr class="<?= $isOverdue ? 'overdue' : '' ?>">
                                <td><?= e($book['nombre']) ?></td>
                                <td><?= $book['alumnoAsignado'] ? e($book['alumno_nombre']) : '—' ?></td>
                                <td><?= $devolucion ? e($devolucion->format('Y-m-d H:i')) : '—' ?></td>
                                <td>
                                    <form method="post" action="" onsubmit='return confirm("<?= e(trad('prof.unassign.confirm')) ?>");' style="display:inline">
                                        <input type="hidden" name="action" value="unassign_from_class">
                                        <input type="hidden" name="class_id" value="<?= e($selectedClassId) ?>">
                                        <input type="hidden" name="book_id" value="<?= e($book['id']) ?>">
                                        <button type="submit" class="btn-danger"><?= e(trad('unassign')) ?></button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <div class="section">
                <h3><?= e(trad('admin.assign_books_section')) ?></h3>
                <?php if (empty($booksUnassigned)): ?>
                    <p><?= e(trad('admin.no_unassigned_books')) ?></p>
                <?php else: ?>
                    <form method="post" action="">
                        <input type="hidden" name="action" value="assign_to_class">
                        <input type="hidden" name="class_id" value="<?= e($selectedClassId) ?>">
                        <label><?= e(trad('prof.book')) ?>:
                            <select name="book_id" required>
                                <option value=""><?= e(trad('prof.select_book')) ?></option>
                                <?php foreach ($booksUnassigned as $b): ?>
                                    <option value="<?= e($b['id']) ?>"><?= e($b['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <button type="submit"><?= e(trad('admin.assign')) ?></button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>    

        <hr>

        <!--Alta y baja de clases-->
        <h2><?= e(trad('admin.class_operations')) ?></h2>

        <!--Importar nueva clase desde CSV-->
        <div class="section">
            <h3><?= e(trad('admin.import_csv')) ?></h3>
            <form method="post" action="" enctype="multipart/form-data">
                <input type="hidden" name="action" value="import_class_csv">
                <label><?= e(trad('admin.csv.file')) ?>:
                    <input type="file" name="csv_file" accept=".csv" required>
                </label>
                <button type="submit"><?= e(trad('admin.import_csv.button')) ?></button>
            </form>
            <small>
                <?= nl2br(e(trad('admin.csv.format'))) ?>
            </small>
        </div>

        <!--Dar de baja una clase-->
        <div class="section">
            <h3><?= e(trad('admin.delete_class')) ?></h3>
            <form method="post" action="" onsubmit='return confirm("<?= e(trad('admin.delete_class.confirm')) ?>");'>
                <input type="hidden" name="action" value="delete_class">
                <label><?= e(trad('admin.delete_class.label')) ?>:
                    <select name="class_id" required>
                        <option value=""><?= e(trad('select.choose')) ?></option>
                        <?php foreach ($classesQuery as $c): ?>
                            <option value="<?= e($c['id']) ?>"><?= e($c['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button type="submit" class="btn-danger"><?= e(trad('admin.delete_class.button')) ?></button>
            </form>
            <small><?= e(trad('admin.delete_class.note')) ?></small>
        </div>
    </div>

    <!--Pestaña Libros-->
    <div class="tab-pane" style="display: <?= $tab === 'books' ? 'block' : 'none' ?>;">
        <?php if (!empty($_GET['msg'])): ?>
            <p class="message">
                <?php
                $messagesUsers = [
                    'book-created' => trad('msg.book_created'),
                    'book-create-error' => trad('msg.book_create_error'),
                    'book-name-missing' => trad('msg.book_name_missing'),
                    'book-deleted' => trad('msg.book_deleted'),
                    'book-not-deleted' => trad('msg.book_not_deleted'),
                    'book-delete-error' => trad('msg.book_delete_error'),
                    'book-id-missing' => trad('msg.book_id_missing'),
                ];
                $codeU = (string)($_GET['msg'] ?? '');
                echo e($messagesUsers[$codeU] ?? '');
                ?>
            </p>
        <?php endif; ?>

        <div class="section">
            <h2><?= e(trad('books.title')) ?></h2>
            <?php if (empty($allBooks)): ?>
                <p><?= e(trad('books.none')) ?></p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th><?= e(trad('book.name')) ?></th>
                            <th><?= e(trad('books.assigned_to_class')) ?></th>
                            <th><?= e(trad('books.assigned_to_student')) ?></th>
                            <th><?= e(trad('books.due_date')) ?></th>
                            <th><?= e(trad('books.action')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $now = new DateTime(); ?>
                        <?php foreach ($allBooks as $lb): ?>
                            <?php
                                $fa = $lb['fechaAsignacion'] ? new DateTime($lb['fechaAsignacion']) : null;
                                $devolucion = $fa ? (clone $fa)->modify('+14 days') : null;
                                $isOverdue = $devolucion ? ($now > $devolucion) : false;
                            ?>
                            <tr class="<?= $isOverdue ? 'overdue' : '' ?>">
                                <td><?= e($lb['nombre']) ?></td>
                                <td><?= $lb['claseAsignada'] ? e($lb['clase_nombre'] ?? '') : '—' ?></td>
                                <td><?= $lb['alumnoAsignado'] ? e($lb['alumno_nombre'] ?? '') : '—' ?></td>
                                <td><?= $devolucion ? e($devolucion->format('Y-m-d H:i')) : '—' ?></td>
                                <td>
                                    <?php if (empty($lb['claseAsignada'])): ?>
                                        <form method="post" action="admin.php?tab=books" onsubmit='return confirm("<?= e(trad('books.delete.confirm')) ?>");' style="display:inline">
                                            <input type="hidden" name="action" value="delete_book">
                                            <input type="hidden" name="book_id" value="<?= e($lb['id']) ?>">
                                            <button type="submit" class="btn-danger"><?= e(trad('books.delete')) ?></button>
                                        </form>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <div class="section">
            <h3><?= e(trad('books.add_new')) ?></h3>
            <form method="post" action="admin.php?tab=books">
                <input type="hidden" name="action" value="create_book">
                <label><?= e(trad('books.name')) ?>:
                    <input type="text" name="book_name" required>
                </label>
                <button type="submit"><?= e(trad('books.add')) ?></button>
            </form>
        </div>
    </div>

    <!--Pestaña Estadisticas-->
    <div class="tab-pane" style="display: <?= $tab === 'reports' ? 'block' : 'none' ?>;">
        <h2><?= e(trad('reports.title')) ?></h2>
        <div class="section">
            <h3><?= e(trad('reports.students_per_class')) ?></h3>
            <?php if (empty($reportClassLabels)): ?>
                <p><?= e(trad('reports.no_data_classes')) ?></p>
            <?php else: ?>
                <canvas id="chartAlumnosPorClase" height="140"></canvas>
            <?php endif; ?>
        </div>

        <div class="section">
            <h3><?= e(trad('reports.books_per_class')) ?></h3>
            <?php if (empty($reportBooksLabels)): ?>
                <p><?= e(trad('reports.no_data_books')) ?></p>
            <?php else: ?>
                <canvas id="chartLibrosPorClase" height="140"></canvas>
            <?php endif; ?>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
        (function(){
            const labelsClases = <?= json_encode($reportClassLabels, JSON_UNESCAPED_UNICODE) ?>;
            const dataAlumnos = <?= json_encode($reportClassValues, JSON_UNESCAPED_UNICODE) ?>;
            const labelsLibros = <?= json_encode($reportBooksLabels, JSON_UNESCAPED_UNICODE) ?>;
            const dataLibros = <?= json_encode($reportBooksValues, JSON_UNESCAPED_UNICODE) ?>;

            if (labelsClases && labelsClases.length && document.getElementById('chartAlumnosPorClase')) {
                const ctx1 = document.getElementById('chartAlumnosPorClase').getContext('2d');
                new Chart(ctx1, {
                    type: 'bar',
                    data: {
                        labels: labelsClases,
                        datasets: [{
                            label: <?= json_encode(trad('reports.dataset.alumnos'), JSON_UNESCAPED_UNICODE) ?>,
                            data: dataAlumnos,
                            backgroundColor: 'rgba(54, 162, 235, 0.5)',
                            borderColor: 'rgba(54, 162, 235, 1)',
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        scales: {
                            y: { beginAtZero: true, ticks: { precision: 0 } }
                        }
                    }
                });
            }

            if (labelsLibros && labelsLibros.length && document.getElementById('chartLibrosPorClase')) {
                const colors = [
                    '#4dc9f6','#f67019','#f53794','#537bc4','#acc236','#166a8f',
                    '#00a950','#58595b','#8549ba','#ffcd56','#36a2eb','#ff6384'
                ];
                const bgColors = labelsLibros.map((_, i) => colors[i % colors.length]);

                const ctx2 = document.getElementById('chartLibrosPorClase').getContext('2d');
                new Chart(ctx2, {
                    type: 'pie',
                    data: {
                        labels: labelsLibros,
                        datasets: [{
                            data: dataLibros,
                            backgroundColor: bgColors
                        }]
                    },
                    options: { responsive: true }
                });
            }
        })();
        </script>
    </div>
    
</div>
</body>
</html>