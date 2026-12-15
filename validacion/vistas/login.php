<?php
session_start();

require_once(__DIR__ . '/../includes/funciones.php');
    
if (isset($_SESSION['gamemaster_id'])) {
    header('Location: salas.php');
    exit();
}

$mensaje = '';
if (isset($_GET['error']) && $_GET['error'] === 'campos') {
    $mensaje = 'Escribe el usuario y la contraseña.';
} elseif (isset($_GET['error']) && $_GET['error'] === 'credenciales') {
    $mensaje = 'El usuario o la contraseña no son correctos.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../css/estilos.css?v=pj2-alertas-blanco">
    <title>Login </title>
</head>
<body class="login-page">

<main class="login-contenedor">
    <section class="login-mensaje" aria-label="Información de Gaming Center">
        <div>
            <span class="login-etiqueta">Control de las salas</span>
            <h2>Reserva las salas
                <strong>del mejor Gaming Center</strong>
            </h2>
            <p class="login-descripcion">
                Consulta los módulos, ocupa una sala y controla tus sesiones desde un solo lugar.
            </p>
        </div>
    </section>

    <section class="login-contenido" aria-labelledby="titulo-login">
        <div class="login-caja">
            <header class="login-cabecera">
                <h1 id="titulo-login">Iniciar sesión</h1>
            </header>

            <form id="form-login" action="../procesos/login.php" method="post" novalidate>
                <div class="login-campo">
                    <label for="username">Usuario</label>
                    <input type="text" id="username" name="username" autocomplete="username" placeholder="Introduce tu usuario" required>
                    <span id="error-username" role="alert"></span>
                </div>

                <div class="login-campo">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password" autocomplete="current-password" placeholder="Introduce tu contraseña" required>
                    <span id="error-password" role="alert"></span>
                </div>

                <?php if ($mensaje !== '') { ?>
                    <p class="login-error" role="alert"><?php echo escapar($mensaje); ?></p>
                <?php } ?>

                <button type="submit">Acceder</button>
            </form>
        </div>
    </section>
</main>
<!-- con el defer ejecuta antes la pagina antes de ejecutar el script -->
<script src="../js/validar_login.js" defer></script>
</body>

</html>