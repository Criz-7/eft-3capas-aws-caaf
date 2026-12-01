<?php
/**
 * EFT CCY0010 - Arquitectura de 3 capas en AWS (CAAF)
 * Capa de aplicación: Apache + PHP sobre EC2 (ASG). Capa de datos: RDS MySQL.
 */
$config = require __DIR__ . '/config.php';

$servidor = gethostname();
$estado   = 'ERROR';
$error    = '';
$mensajes = [];
$db       = null;

mysqli_report(MYSQLI_REPORT_OFF);
$db = @new mysqli($config['db_host'], $config['db_user'], $config['db_pass'], $config['db_name'], 3306);

if ($db->connect_errno) {
    $error = 'No se pudo conectar a la base de datos.';
} else {
    $estado = 'OK';
    $db->set_charset('utf8mb4');
    $db->query('CREATE TABLE IF NOT EXISTS mensajes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        texto VARCHAR(255) NOT NULL,
        creado TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )');

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $texto = trim($_POST['mensaje'] ?? '');
        if ($texto !== '') {
            $stmt = $db->prepare('INSERT INTO mensajes (texto) VALUES (?)');
            $texto = mb_substr($texto, 0, 255);
            $stmt->bind_param('s', $texto);
            $stmt->execute();
            $stmt->close();
        }
        // Patrón Post/Redirect/Get: evita reenvío del formulario al recargar.
        header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
        exit;
    }

    $res = $db->query('SELECT texto, creado FROM mensajes ORDER BY id DESC LIMIT 20');
    if ($res) {
        while ($fila = $res->fetch_assoc()) {
            $mensajes[] = $fila;
        }
    }
}

function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

// Los recursos estáticos se sirven desde S3 si está configurado; si no, desde la instancia.
$assets = rtrim($config['assets_url'] ?? '', '/');
if ($assets === '') { $assets = 'assets'; }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Arquitectura 3 capas - <?= e($config['iniciales']) ?></title>
    <link rel="stylesheet" href="<?= e($assets) ?>/style.css">
</head>
<body>
<header>
    <img src="<?= e($assets) ?>/logo.svg" alt="Logo" width="48" height="48">
    <h1>Arquitectura 3 capas - <?= e($config['iniciales']) ?></h1>
</header>
<main>
    <section class="card">
        <p>Servido por: <strong><?= e($servidor) ?></strong></p>
        <p>Conexión a RDS: <strong class="<?= $estado === 'OK' ? 'ok' : 'fail' ?>"><?= e($estado) ?></strong></p>
        <?php if ($error): ?><p class="fail"><?= e($error) ?></p><?php endif; ?>

        <?php if ($estado === 'OK'): ?>
        <form method="post">
            <input type="text" name="mensaje" maxlength="255" placeholder="Escribe un mensaje" required>
            <button type="submit">Guardar</button>
        </form>
        <ul>
            <?php foreach ($mensajes as $m): ?>
                <li><?= e($m['texto']) ?> <small>(<?= e($m['creado']) ?>)</small></li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
