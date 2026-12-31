<?php
declare(strict_types=1);
require __DIR__ . '/../vendor/autoload.php';

use App\{ErrorNegocio, RepositorioPdo, ReporteCsv, ReporteHtml, Servicio};

session_start();
$cfg = require __DIR__ . '/../config.php';
$db = new PDO($cfg['dsn'], $cfg['usuario'], $cfg['clave'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
$repo = new RepositorioPdo($db, $cfg['fallo_prueba']);
$servicio = new Servicio($repo);
$q = function (string $sql, array $p = []) use ($db): array {
    $s = $db->prepare($sql);
    $s->execute($p);
    return $s->fetchAll();
};
$_SESSION['token'] ??= bin2hex(random_bytes(16));
$u = $_SESSION['u'] ?? null;
$error = '';

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($_SESSION['token'], $_POST['token'] ?? '')) {
            throw new ErrorNegocio('formulario no válido', 403);
        }
        $a = $_POST['accion'] ?? '';
        if ($a === 'entrar') {
            $f = $q('SELECT * FROM usuario WHERE login = ?', [$_POST['login'] ?? ''])[0] ?? null;
            if (!$f || !password_verify($_POST['clave'] ?? '', $f['hash'])) {
                throw new ErrorNegocio('credenciales incorrectas', 401);
            }
            session_regenerate_id(true);
            $_SESSION['u'] = $f;
            header('Location: index.php');
            exit;
        }
        if ($a === 'salir') {
            session_destroy();
            header('Location: index.php');
            exit;
        }
        if (!$u) {
            throw new ErrorNegocio('inicia sesión', 401);
        }
        $tramos = (array) ($_POST['tramos'] ?? []);
        if ($a === 'registrar') {
            $id = $servicio->registrar($u, (int) ($_POST['boleto'] ?? 0), $tramos);
            header("Location: index.php?id=$id");
            exit;
        }
        $id = (int) ($_POST['id'] ?? 0);
        $ok = $servicio->operar($u, $id, $a, (int) ($_POST['version'] ?? 0), $_POST['clave_envio'] ?? '', $tramos, trim($_POST['motivo'] ?? ''));
        header("Location: index.php?id=$id&ok=$ok");
        exit;
    }
} catch (ErrorNegocio $e) {
    http_response_code($e->getCode());
    $error = $e->getMessage();
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code($e->getCode() === '23000' ? 409 : 500);
    $error = 'no se guardó ningún cambio';
}

$vista = 'lista';
if (!$u) {
    $vista = 'entrar';
} elseif ($u['rol'] === 'auditor') {
    $desde = $_GET['desde'] ?? date('Y-01-01');
    $hasta = $_GET['hasta'] ?? date('Y-m-d', strtotime('+1 day'));
    $filas = $q('CALL resumen(?, ?, ?)', [$u['sede'], $desde, $hasta]);
    if (isset($_GET['csv'])) {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="resumen.csv"');
        echo (new ReporteCsv($filas))->generar();
        exit;
    }
    $tabla = (new ReporteHtml($filas))->generar();
    $vista = 'auditoria';
} elseif (isset($_GET['id'])) {
    $s = $q('SELECT s.*, b.codigo FROM solicitud s JOIN boleto b ON b.id = s.boleto_id WHERE s.id = ? AND s.sede = ?', [(int) $_GET['id'], $u['sede']])[0] ?? null;
    if ($s) {
        $boleto = $repo->boleto($s['boleto_id']);
        $versiones = $q('SELECT v.*, u.login FROM version_solicitud v JOIN usuario u ON u.id = v.usuario_id WHERE solicitud_id = ? ORDER BY numero', [$s['id']]);
        $detalles = $q('SELECT d.*, t.codigo FROM detalle d JOIN tramo t ON t.id = d.tramo_id WHERE solicitud_id = ? ORDER BY numero, tramo_id', [$s['id']]);
        $vista = 'solicitud';
    } else {
        http_response_code(403);
        $error = 'solicitud no disponible';
    }
}
if ($vista === 'lista') {
    $solicitudes = $q('SELECT * FROM solicitud WHERE sede = ? ORDER BY id', [$u['sede']]);
    $boletos = array_map(fn ($b) => $repo->boleto($b['id']), $q('SELECT id FROM boleto WHERE sede = ?', [$u['sede']]));
}
require __DIR__ . '/../vistas/pagina.php';
