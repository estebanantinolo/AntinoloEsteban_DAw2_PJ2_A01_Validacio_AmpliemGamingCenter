<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../includes/roles.php');
require_once(__DIR__ . '/../includes/funciones.php');
require_once(__DIR__ . '/../config/conexion.php');

exigirRol(array('administrador', 'gamemaster', 'gerente'));


$mensajes = array(
    // añadir nuevos mensajes
    'cancelado' => 'reserva cancelada',
    'actualizada' => 'El horario de la reserva se ha actualizado.',
    'sin_cambios' => 'El horario ya tenía esos valores.',
    // 'reserva' => 'No se pudo gestionar: la reserva no existe, ya ha empezado o no tienes permiso.',
    'franja' => 'Han de ser mas tarde al dia de hoy',
    'conflicto' => 'Ese horario coincide con otra ocupación o reserva.',
    'capacidad' => 'El módulo ya no tiene capacidad para los jugadores de esta reserva.'
);
$mensaje = '';
if (isset($_GET['ok']) && is_string($_GET['ok']) && isset($mensajes[$_GET['ok']])) {
    $mensaje = $mensajes[$_GET['ok']];
    
} elseif (isset($_GET['error']) && is_string($_GET['error']) && isset($mensajes[$_GET['error']])) {
    $mensaje = $mensajes[$_GET['error']];
}

$puedeGestionarTodas = in_array($_SESSION['rol'], array('administrador', 'gerente'), true);

$sql = "SELECT o.id, o.gamemaster_id, o.num_jugadors, o.data_inici, o.data_fi,
               s.nom AS sala_nom, m.nom AS modul_nom, m.tipus, g.username
        FROM ocupacions o
        INNER JOIN moduls m ON m.id = o.modul_id
        INNER JOIN sales s ON s.id = m.sala_id
        LEFT JOIN gamemasters g ON g.id = o.gamemaster_id
        /* las que son posteriores a la data de hoy */
        WHERE o.estado = 'reservada' AND o.data_inici > NOW()
        ORDER BY o.data_inici";
$stmt = $conn->prepare($sql);
$stmt->execute();
$reservas = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservas | Gaming Center</title>
    <link rel="stylesheet" href="../css/estilos.css?v=panel-gerencia-incidencias">
</head>
<body>
    <header>
        <h1>Reservas futuras</h1>
        <p>Sesión: <?php echo escapar($_SESSION['nombre']); ?> (<?php echo escapar($_SESSION['username']); ?>)</p>
        <nav>            
            <a href="salas.php">Salas</a>
            <a href="historico.php">Histórico</a>
            <a href="../procesos/logout.php">Cerrar sesión</a>
        </nav>
    </header>

    <?php if ($mensaje !== '') { ?>
        <p role="status"><?php echo escapar($mensaje); ?></p>
    <?php } ?>

    <section>
        <h2>Listado de reservas</h2>
        <table>
            <thead>
                <tr>
                    <th>Sala</th>
                    <th>Módulo</th>
                    <th>Tipo</th>
                    <th>Jugadores</th>
                    <th>Gamemaster</th>
                    <th>Inicio</th>
                    <th>Fin</th>
                    <!-- nuevo boton para validación -->
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reservas as $reserva) { ?>
                    <tr>
                        <td data-label="Sala"><?php echo escapar($reserva['sala_nom']); ?></td>
                        <td data-label="Módulo"><?php echo escapar($reserva['modul_nom']); ?></td>
                        <td data-label="Tipo"><?php echo escapar($reserva['tipus']); ?></td>
                        <td data-label="Jugadores"><?php echo escapar($reserva['num_jugadors']); ?></td>
                        <td data-label="Gamemaster"><?php echo escapar($reserva['username'] ?? 'Cuenta eliminada'); ?></td>
                        <td data-label="Inicio"><?php echo escapar($reserva['data_inici']); ?></td>
                        <td data-label="Fin"><?php echo escapar($reserva['data_fi']); ?></td>


                        <!-- validacion -->
                        <td data-label="Acción">
                            
                            <?php if ($puedeGestionarTodas || (int) $reserva['gamemaster_id'] === (int) $_SESSION['gamemaster_id']) { ?>
                                <form action="../procesos/actualizar_reserva.php" method="post" data-confirm="¿Guardar el nuevo horario de esta reserva?">
                                    <button type="submit">Guardar horario</button>
                                </form>

                                <form action="../procesos/cancelar_reserva.php" method="post" data-confirm="¿Cancelar esta reserva futura?">
                                    <input type="hidden" name="ocupacion_id" value="<?php echo escapar($reserva['id']); ?>">
                                    <input type="hidden" name="origen" value="reservas">
                                    <button type="submit">Cancelar reserva</button>
                                </form>







                            <?php } else { ?>
                                Solo el responsable, gerencia o administración pueden modificarla.
                            <?php } ?>

                        </td>


                    </tr>
                <?php } ?>
                <?php if (!$reservas) { ?>
                    <tr><td colspan="8">No hay reservas futuras.</td></tr>
                <?php } ?>
            </tbody>
        </table>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../js/confirmar.js" defer></script>
</body>
</html>
