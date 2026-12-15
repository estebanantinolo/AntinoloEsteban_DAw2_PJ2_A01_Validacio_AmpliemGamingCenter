<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../includes/roles.php');
require_once(__DIR__ . '/../includes/funciones.php');
require_once(__DIR__ . '/../config/conexion.php');
//aqui fem el select de les sales per poder tindreles en la taula 
$sql = 'SELECT id, nom, tipus, imagen FROM sales ORDER BY id';
$stmt = $conn->prepare($sql);
$stmt->execute();
$salas = $stmt->fetchAll();

$mensajes = array(
    'ocupado' => 'El modulo ya esta ocupado ',
    'datos' => 'Revisa el módulo y el número de jugadores.',
    'modulo' => 'El módulo indicado no existe',
    'ocupacion' => 'La ocupación indicada no es válida.',
    'permiso' => 'Tu rol no tiene permiso para esa opción.',
    'franja' => 'Revisa la fecha y las horas de reserva.',
    // NUB: avisamos cuando el usuario no puede cancelar esa reserva concreta.
    'reserva' => 'No se pudo cancelar: la reserva no existe, ya ha empezado o no tienes permiso.'
);
$mensaje = '';
if (isset($_GET['ok']) && $_GET['ok'] === 'ocupado') {
    $mensaje = 'El módulo se ha marcado como ocupado.';
} elseif (isset($_GET['ok']) && $_GET['ok'] === 'liberado') {
    $mensaje = 'El módulo se ha liberado.';
} elseif (isset($_GET['ok']) && $_GET['ok'] === 'reservado') {
    $mensaje = 'La reserva se ha guardado.';
// NUB: mostramos el resultado cuando la reserva se cancela correctamente.
} elseif (isset($_GET['ok']) && $_GET['ok'] === 'cancelado') {
    $mensaje = 'La reserva se ha cancelado.';
} elseif (isset($_GET['ok']) && $_GET['ok'] === 'puesto') {
    $mensaje = 'El inventario del módulo se ha actualizado.';
} elseif (isset($_GET['error']) && isset($mensajes[$_GET['error']])) {
    $mensaje = $mensajes[$_GET['error']];
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salas | Gaming Center</title>
    <link rel="stylesheet" href="../css/estilos.css?v=panel-gerencia-incidencias">
</head>
<body>
    <header>
        <h1>Estado de las salas</h1>
        <p>Sesión: <?php echo escapar($_SESSION['nombre']); ?> (<?php echo escapar($_SESSION['username']); ?>)</p>
        <nav>
            <a href="reservas.php">Reservas</a>
            
            <a href="historico.php">Histórico de ocupaciones</a>
            <?php if ($_SESSION['rol'] === 'administrador') { ?>
                <a href="admin_usuarios.php">Usuarios</a>
                <a href="admin_recursos.php">Recursos</a>
            <?php } ?>
            
            <a href="../procesos/logout.php">Cerrar sesión</a>

        </nav>
    </header>
    <?php if ($mensaje !== '') { ?>
    <p role="status"><?php echo escapar($mensaje); ?></p>
    <?php } ?>

    <?php foreach ($salas as $sala) { ?>
        <section>
            <h2><?php echo escapar($sala['nom']); ?>: <?php echo escapar($sala['tipus']); ?></h2>
            <?php if (!empty($sala['imagen'])) { ?>
                <img class="imagen-sala" src="../<?php echo escapar($sala['imagen']); ?>" alt="Imagen de <?php echo escapar($sala['nom']); ?>">
            <?php } ?>

            <!-- Aqui trobem el select amb les taules y la seva capacitat-->
            <?php
            $salaId = $sala['id'];
                $sql = 'SELECT m.id, m.nom, m.tipus, COUNT(CASE WHEN l.estado = \'operativo\' THEN 1 END) AS capacitat
                    FROM moduls m
                    LEFT JOIN llocs_joc l ON l.modul_id = m.id
                    WHERE m.sala_id = :sala_id
                    GROUP BY m.id
                    ORDER BY m.id';
            $stmt = $conn->prepare($sql);
            $stmt->bindParam(':sala_id', $salaId, PDO::PARAM_INT);
            $stmt->execute();
            $modulos = $stmt->fetchAll();

            $capacidadTotal = 0;
            $modulosOcupados = 0;
            ?>

            <table border="1" cellpadding="5">
                <thead>
                    <tr>
                        <th>Módulo</th>
                        <th>Tipo</th>
                        <th>Capacidad</th>
                        <th>Estado</th>
                        <th>Acción</th>
                        <th>Puestos inventariados</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($modulos as $modulo) { ?>


                        <!-- Aqui fem el select per la ocupabilitat de les sales aqui trobem que cada estat de la sala es guarda a $ocuapacions y depres si es true mostre ocupat i si no lliure... -->
                        <?php
                        $moduloId = $modulo['id'];
                        $capacidadTotal = $capacidadTotal + $modulo['capacitat'];
                                                $sql = "SELECT o.id, o.num_jugadors, o.gamemaster_id, o.estado, g.username
                                                                FROM ocupacions o
                                                                LEFT JOIN gamemasters g ON g.id = o.gamemaster_id
                                                                WHERE o.modul_id = :modul_id
                                                                    AND o.estado IN ('ocupada', 'reservada')
                                                                    AND o.data_inici <= NOW()
                                                                    AND (o.data_fi IS NULL OR o.data_fi > NOW())
                                                                ORDER BY o.estado = 'ocupada' DESC
                                                                LIMIT 1";
                        $stmt = $conn->prepare($sql);
                        $stmt->bindParam(':modul_id', $moduloId, PDO::PARAM_INT);
                        $stmt->execute();
                        $ocupacion = $stmt->fetch();

                        // NUB: localizamos la siguiente reserva futura para mostrar su acción de cancelación.
                        $sql = "SELECT id, data_inici, data_fi, gamemaster_id
                            FROM ocupacions
                            WHERE modul_id = :modul_id AND estado = 'reservada' AND data_inici > NOW()
                            ORDER BY data_inici LIMIT 1";
                        $stmt = $conn->prepare($sql);
                        $stmt->bindParam(':modul_id', $moduloId, PDO::PARAM_INT);
                        $stmt->execute();
                        $reservaFutura = $stmt->fetch();

                        if ($ocupacion) {
                            $modulosOcupados = $modulosOcupados + 1;
                            if ($ocupacion['gamemaster_id']) {
                                $sql = 'SELECT username FROM gamemasters WHERE id = :gamemaster_id';
                                $stmt = $conn->prepare($sql);
                                $stmt->bindParam(':gamemaster_id', $ocupacion['gamemaster_id'], PDO::PARAM_INT);
                                $stmt->execute();
                                $gamemaster = $stmt->fetch();
                            } else {
                                $gamemaster = array('username' => 'sin asignar');
                            }
                        }
                        ?>

                        <tr>
                            <td data-label="Módulo"><?php echo escapar($modulo['nom']); ?></td>
                            <td data-label="Tipo"><?php echo escapar($modulo['tipus']); ?></td>
                            <td data-label="Capacidad"><?php echo escapar($modulo['capacitat']); ?></td>

                            <td data-label="Estado">
                                <?php if ($ocupacion) { ?>
                                    <?php if ($ocupacion['estado'] === 'reservada') { ?>
                                        Ocupado por reserva de <?php echo escapar($gamemaster['username']); ?>
                                    <?php } else { ?>
                                        Ocupado por <?php echo escapar($gamemaster['username']); ?> (<?php echo escapar($ocupacion['num_jugadors']); ?> jugadores)
                                    <?php } ?>
                                <?php } elseif ($reservaFutura) { ?>
                                    <!-- NUB: se muestra el tramo que se podrá cancelar en la columna de acciones. -->
                                    Reservado desde <?php echo escapar($reservaFutura['data_inici']); ?> hasta <?php echo escapar($reservaFutura['data_fi']); ?>
                                <?php } else { ?>
                                    Libre
                                <?php } ?>
                            </td>

                            <td class="acciones-modulo" data-label="Acción">
                                <?php if ($reservaFutura) { ?>
                                    <?php if (in_array($_SESSION['rol'], array('administrador', 'gerente'), true) || (int) $reservaFutura['gamemaster_id'] === (int) $_SESSION['gamemaster_id']) { ?>
                                        <!-- UBN: el creador y gerencia o administración pueden cancelar esta reserva futura. -->
                                        <form class="form-cancelar-reserva" action="../procesos/cancelar_reserva.php" method="post" data-confirm="¿Cancelar esta reserva futura?">
                                            <input type="hidden" name="ocupacion_id" value="<?php echo escapar($reservaFutura['id']); ?>">
                                            <button type="submit">Cancelar reserva</button>
                                        </form>
                                    <?php } else { ?>
                                        <p>Solo quien creó la reserva o administración puede cancelarla.</p>
                                    <?php } ?>
                                <?php } ?>
                                <?php if ($ocupacion) { ?>
                                    <?php if ((int) $ocupacion['gamemaster_id'] === (int) $_SESSION['gamemaster_id']) { ?>
                                        <form action="../procesos/liberar.php" method="post" data-confirm="Finalizar la ocupación de este módulo.">
                                            <input type="hidden" name="ocupacion_id" value="<?php echo escapar($ocupacion['id']); ?>">
                                            <button type="submit">Liberar módulo</button>
                                        </form>
                                    <?php } else { ?>
                                        No puedes modificar el puesto, ha sido ocupado por otro gamemaster.
                                    <?php } ?>
                                <?php } else { ?>
                                    <?php if (!$reservaFutura) { ?>
                                        <form class="form-ocupacion" action="../procesos/ocupar.php" method="post" novalidate>
                                            <input type="hidden" name="modul_id" value="<?php echo escapar($modulo['id']); ?>">
                                            <strong class="titulo-formulario">Ocupación inmediata</strong>
                                            <label for="jugadores-<?php echo escapar($modulo['id']); ?>">Jugadores:</label>
                                            <input type="number" id="jugadores-<?php echo escapar($modulo['id']); ?>" name="num_jugadores" min="1" max="<?php echo escapar($modulo['capacitat']); ?>" required>
                                            <span class="error-jugadores" role="alert" aria-live="polite"></span>
                                            <button type="submit">Ocupar</button>
                                        </form>
                                    <?php } else { ?>
                                        <p>Hay una reserva futura; no se puede iniciar una ocupación sin hora de fin.</p>
                                    <?php } ?>
                                    <?php if (in_array($_SESSION['rol'], array('administrador', 'gamemaster', 'gerente'), true)) { ?>
                                        <form class="form-reserva" action="../procesos/reservar.php" method="post">
                                            <input type="hidden" name="modul_id" value="<?php echo escapar($modulo['id']); ?>">
                                            <strong class="titulo-formulario">Reserva programada</strong>
                                            <label>Jugadores <input type="number" name="num_jugadores" min="1" max="<?php echo escapar($modulo['capacitat']); ?>" required></label>
                                            <label>Inicio <input type="datetime-local" name="inicio" required></label>
                                            <label>Fin <input type="datetime-local" name="fin" required></label>
                                            <button type="submit">Reservar</button>
                                        </form>
                                    <?php } ?>
                                <?php } ?>
                            </td>
                            <td data-label="Puestos inventariados">
                                <?php
                                $stmt = $conn->prepare('SELECT id, codigo FROM llocs_joc WHERE modul_id = :id ORDER BY codigo');
                                $stmt->execute(array(':id' => $modulo['id']));
                                $puestosModulo = $stmt->fetchAll();
                                foreach ($puestosModulo as $puesto) { ?>
                                    <div class="puesto-asignado"><span><?php echo escapar($puesto['codigo']); ?></span><?php if (in_array($_SESSION['rol'], array('administrador', 'gamemaster', 'gerente'), true)) { ?>
                                        <form class="form-puesto" action="../procesos/asignar_puesto.php" method="post" data-confirm="Retirar este puesto del módulo si está libre.">
                                            <input type="hidden" name="accion" value="retirar"><input type="hidden" name="puesto_id" value="<?php echo (int) $puesto['id']; ?>"><button type="submit">Retirar</button>
                                        </form><?php } ?></div>
                                <?php }
                                if (in_array($_SESSION['rol'], array('administrador', 'gamemaster', 'gerente'), true)) {
                                    $stmt = $conn->query("SELECT id, codigo FROM llocs_joc WHERE modul_id IS NULL AND estado = 'operativo' ORDER BY codigo");
                                    $puestosLibres = $stmt->fetchAll();
                                    if ($puestosLibres) { ?>
                                        <form class="form-puesto" action="../procesos/asignar_puesto.php" method="post" data-confirm="Asignar el puesto libre a este módulo.">
                                            <input type="hidden" name="accion" value="asignar"><input type="hidden" name="modul_id" value="<?php echo (int) $modulo['id']; ?>">
                                            <label>Puesto libre <select name="puesto_id" required><?php foreach ($puestosLibres as $puestoLibre) { ?><option value="<?php echo (int) $puestoLibre['id']; ?>"><?php echo escapar($puestoLibre['codigo']); ?></option><?php } ?></select></label>
                                            <button type="submit">Añadir</button>
                                        </form>
                                    <?php }
                                } ?>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
                <p>
                    <!-- muestra las salas que quedan libres y los modulos libres  -->
                Capacidad total operativa: <?php echo escapar($capacidadTotal); ?> puestos.
                Módulos ocupados: <?php echo escapar($modulosOcupados); ?> de <?php echo escapar(count($modulos)); ?>.
                </p>
        </section>
        
    <?php } ?>
<script src="../js/validar_ocupacion.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../js/confirmar.js" defer></script>
</body>
</html>