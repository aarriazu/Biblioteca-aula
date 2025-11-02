<?php
//Iniciar la sesion
if (session_status() === PHP_SESSION_NONE) {
    $needSession = false;

    if (!empty($_COOKIE[session_name()])) {
        $needSession = true;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && in_array($_POST['action'], ['login_staff','login_alumno'], true)) {
        $needSession = true;
    }

    $SUPPORTED_LANGS_SESSION = ['es','ca'];
    if (isset($_GET['lang']) && in_array($_GET['lang'], $SUPPORTED_LANGS_SESSION, true)) {
        $needSession = true;
    }

    if ($needSession) {
        session_start();
    }
    
    if (isset($_GET['lang']) && in_array($_GET['lang'], $SUPPORTED_LANGS_SESSION, true)) {
        $_SESSION['lang'] = $_GET['lang'];
    }
}

require_once __DIR__ . '/db.php';

//Constantes de rol
define('ROLE_ADMIN', 'admin');
define('ROLE_PROFESOR', 'profesor');
define('ROLE_ALUMNO', 'alumno');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    //Login de admin y profesor
    if ($_POST['action'] === 'login_staff') {
        $userInput = trim((string)($_POST['user'] ?? ''));
        $passInput = $_POST['password'] ?? '';

        if ($userInput === '' || $passInput === '') {
            $error = 'Faltan credenciales.';
        } else {
            $query = $pdo->prepare("SELECT id, nombre AS user, contrasena AS password, rol FROM usuario WHERE nombre = :user AND rol IN ('admin','profesor') LIMIT 1");
            $query->execute([':user' => $userInput]);
            $row = $query->fetch();

            if ($row) {
                $stored = $row['password'];
                $ok = false;
                if (password_verify($passInput, $stored)) $ok = true;
                elseif (hash_equals($stored, $passInput)) $ok = true;
                
                if ($ok) {
                    if (session_status() === PHP_SESSION_NONE) session_start();
                    session_regenerate_id(true);
                    $_SESSION['user'] = [
                        'id' => $row['id'],
                        'user' => $row['user'],
                        'role' => $row['rol']
                    ];
                    if ($row['rol'] === ROLE_ADMIN) header('Location: admin.php');
                    else header('Location: profesor.php');
                    exit;
                } else {
                    $error = 'Credenciales incorrectas.';
                }
            } else {
                $error = 'Usuario no encontrado o no es staff.';
            }
        }
    }

    //Login de alumno
    if ($_POST['action'] === 'login_alumno') {
        $alumnoName = trim((string)($_POST['alumno_nombre'] ?? ''));

        if ($alumnoName === '') {
            $error = 'Introduce tu nombre.';
        } else {
            $query = $pdo->prepare("SELECT id, nombre AS user, contrasena AS password, rol FROM usuario WHERE nombre = :name AND rol = 'alumno' LIMIT 1");
            $query->execute([':name' => $alumnoName]);
            $row = $query->fetch();

            if ($row) {
                $stored = $row['password'];
                $ok = false;
                if (password_verify('alumno', $stored)) $ok = true;
                elseif (hash_equals($stored, 'alumno')) $ok = true;

                if ($ok) {
                    if (session_status() === PHP_SESSION_NONE) session_start();
                    session_regenerate_id(true);
                    $_SESSION['user'] = [
                        'id' => $row['id'],
                        'user' => $row['user'],
                        'role' => 'alumno'
                    ];
                    header('Location: alumno.php');
                    exit;
                } else {
                    $error = 'No se puede autenticar alumno (contraseña por defecto no coincide).';
                }
            } else {
                $error = 'Alumno no encontrado.';
            }
        }
    }
}

//Logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_unset();
    session_destroy();

    header('Location: index.php');
    exit;
}


//Redirige al usuario a la pagina correspondiente segun su rol
function ensure_role(string $role, string $redirect = 'index.php'): void
{
    if (session_status() === PHP_SESSION_NONE) {
        if (!empty($_COOKIE[session_name()])) {
            session_start();
        } else {
            header('Location: ' . $redirect);
            exit;
        }
    }

    if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? null) !== $role) {
        header('Location: ' . $redirect);
        exit;
    }
}
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function current_role(): ?string
{
    return $_SESSION['user']['role'] ?? null;
}

function is_role(string $role): bool
{
    if (isset($_SESSION['user'])) {
        return ($_SESSION['user']['role'] ?? null) === $role;
    }
    return false;
}
?>