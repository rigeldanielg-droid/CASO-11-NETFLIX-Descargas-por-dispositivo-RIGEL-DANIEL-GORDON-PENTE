<?php
$e = fn ($v) => htmlspecialchars((string) $v);
$m = fn (int $c) => 'S/ ' . number_format($c / 100, 2);
$token = '<input type="hidden" name="token" value="' . $_SESSION['token'] . '">';
?>
<!doctype html>
<html lang="es">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Liquidación de itinerario</title>
<style>
body{font-family:system-ui,sans-serif;max-width:860px;margin:auto;padding:16px;color:#1d2b2a}
table{border-collapse:collapse;width:100%;margin:8px 0}td,th{border:1px solid #ccd;padding:6px}
input,button{padding:8px;margin:4px 0}button{background:#00594e;color:#fff;border:0;border-radius:4px}
.error{background:#fde8e8;padding:8px}
</style>
<h1>Liquidación por cambio de itinerario</h1>
<?php if ($error): ?><p class="error"><?= $e($error) ?></p><?php endif ?>
<?php if (isset($_GET['ok'])): ?><p>Comprobante: <b><?= $e($_GET['ok']) ?></b></p><?php endif ?>
<?php if ($u): ?>
<form method="post"><?= $token ?><?= $e($u['login']) ?> (<?= $e($u['rol']) ?>, <?= $e($u['sede']) ?>)
<a href="index.php">Inicio</a> <button name="accion" value="salir">Salir</button></form>
<?php endif ?>
<?php if ($vista === 'entrar'): ?>
<form method="post"><?= $token ?>
<input name="login" placeholder="usuario" required> <input type="password" name="clave" placeholder="contraseña" required>
<button name="accion" value="entrar">Entrar</button></form>
<?php elseif ($vista === 'auditoria'): ?>
<form>Desde <input type="date" name="desde" value="<?= $e($desde) ?>"> hasta <input type="date" name="hasta" value="<?= $e($hasta) ?>">
<button>Consultar</button> <button name="csv" value="1">Descargar CSV</button></form>
<?= $tabla ?>
<?php elseif ($vista === 'lista'): ?>
<table><tr><th>Solicitud</th><th>Estado</th><th>Versión</th></tr>
<?php foreach ($solicitudes as $s): ?>
<tr><td><a href="?id=<?= $s['id'] ?>"><?= $s['id'] ?></a></td><td><?= $e($s['estado']) ?></td><td><?= $s['version'] ?></td></tr>
<?php endforeach ?></table>
<?php if ($u['rol'] === 'operador'): foreach ($boletos as $b): ?>
<form method="post"><?= $token ?><h3>Nueva propuesta: <?= $e($b->codigo) ?></h3>
<input type="hidden" name="boleto" value="<?= $b->id ?>">
<?php foreach ($b->tramos as $t): ?>
<label><input type="checkbox" name="tramos[]" value="<?= $t->id ?>"> <?= $e($t->codigo) ?>: <?= $m($t->precio) ?> → <?= $t->cotizado === null ? 'vencida' : $m($t->cotizado) ?></label><br>
<?php endforeach ?>
<button name="accion" value="registrar">Enviar a revisión</button></form>
<?php endforeach; endif ?>
<?php elseif ($vista === 'solicitud'): ?>
<h2>Solicitud <?= $s['id'] ?> · <?= $e($s['codigo']) ?> · <?= $e($s['estado']) ?> · versión <?= $s['version'] ?></h2>
<h3>Precios actuales del boleto</h3>
<p><?php foreach ($boleto->tramos as $t) { echo $e($t->codigo), ': ', $m($t->precio), ' &nbsp; '; } ?></p>
<h3>Historial</h3>
<?php foreach ($versiones as $v): ?>
<h4>V<?= $v['numero'] ?> · <?= $e($v['estado']) ?> · <?= $e($v['login']) ?> · <?= $v['fecha'] ?> <?= $e($v['motivo']) ?></h4>
<table><tr><th>Tramo</th><th>Original</th><th>Propuesto</th><th>Diferencia</th></tr>
<?php foreach ($detalles as $d): if ($d['numero'] === $v['numero']): ?>
<tr><td><?= $e($d['codigo']) ?></td><td><?= $m($d['anterior']) ?></td><td><?= $m($d['nuevo']) ?></td><td><?= $m($d['diferencia']) ?></td></tr>
<?php endif; endforeach ?></table>
<p>Gestión <?= $m($v['cargo']) ?> · <b>Total <?= $m($v['diferencias'] + $v['cargo']) ?></b></p>
<?php endforeach ?>
<?php if ($s['estado'] !== 'confirmada'): ?>
<form method="post"><?= $token ?>
<input type="hidden" name="id" value="<?= $s['id'] ?>"><input type="hidden" name="version" value="<?= $s['version'] ?>">
<input type="hidden" name="clave_envio" value="<?= bin2hex(random_bytes(12)) ?>">
<?php if ($s['estado'] === 'devuelta'): foreach ($boleto->tramos as $t): ?>
<label><input type="checkbox" name="tramos[]" value="<?= $t->id ?>" checked> <?= $e($t->codigo) ?></label>
<?php endforeach ?><button name="accion" value="reenviar">Corregir y reenviar</button>
<?php else: ?>
<button name="accion" value="confirmar">Confirmar</button>
<input name="motivo" placeholder="motivo de devolución"> <button name="accion" value="devolver">Devolver</button>
<?php endif ?></form>
<?php endif; endif ?>
</html>
