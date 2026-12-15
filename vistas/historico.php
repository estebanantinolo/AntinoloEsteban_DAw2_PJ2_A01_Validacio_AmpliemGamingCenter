<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../includes/funciones.php');
require_once(__DIR__ . '/../validaciones/validar_filtros.php');
require_once(__DIR__ . '/../config/conexion.php');

$salaId = $_GET['sala_id'] ?? '';
$modulId = $_GET['modul_id'] ?? '';
$gamemasterId = $_GET['gamemaster_id'] ?? '';
$estadoFiltro = $_GET['estado'] ?? '';
$desde = $_GET['desde'] ?? '';
$hasta = $_GET['hasta'] ?? '';
$mensaje = '';

if (!validarIdFiltro($salaId) || !validarIdFiltro($modulId) || !validarIdFiltro($gamemasterId)) {
    $mensaje = 'Los filtros indicados no son válidos.';
    $salaId = '';
    $modulId = '';
}

$sql = 'SELECT id, nom FROM sales ORDER BY id';
$stmt = $conn->prepare($sql);
$stmt->execute();
$salas = $stmt->fetchAll();

$sql = 'SELECT id, nom FROM moduls ORDER BY id';
$stmt = $conn->prepare($sql);
$stmt->execute();
$modulos = $stmt->fetchAll();

$stmt = $conn->query('SELECT id, username FROM gamemasters ORDER BY username');
$gamemasters = $stmt->fetchAll();

$sql = 'SELECT o.id, s.nom AS sala_nom, m.nom AS modul_nom, m.tipus,
               o.num_jugadors, o.data_inici, o.data_fi, o.estado, g.username
        FROM ocupacions o
        INNER JOIN moduls m ON m.id = o.modul_id
        INNER JOIN sales s ON s.id = m.sala_id
        LEFT JOIN gamemasters g ON g.id = o.gamemaster_id';

$condiciones = array();
if ($salaId !== '') {
    $condiciones[] = 's.id = :sala_id';
}
if ($modulId !== '') {
    $condiciones[] = 'm.id = :modul_id';
}
if ($gamemasterId !== '') {
    $condiciones[] = 'o.gamemaster_id = :gamemaster_id';
}
// NUB: añadimos las reservas canceladas para que sigan consultables desde el histórico.
if (in_array($estadoFiltro, array('reservada', 'ocupada', 'finalizada', 'cancelada'), true)) {
    $condiciones[] = 'o.estado = :estado';
}
if ($desde !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) {
    $condiciones[] = 'DATE(o.data_inici) >= :desde';
}
if ($hasta !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) {
    $condiciones[] = 'DATE(o.data_inici) <= :hasta';
}
if (count($condiciones) > 0) {
    $sql .= ' WHERE ' . implode(' AND ', $condiciones);
}
$sql .= ' ORDER BY o.data_inici DESC';

$stmt = $conn->prepare($sql);
if ($salaId !== '') {
    $stmt->bindParam(':sala_id', $salaId, PDO::PARAM_INT);
}
if ($modulId !== '') {
    $stmt->bindParam(':modul_id', $modulId, PDO::PARAM_INT);
}
if ($gamemasterId !== '') {
    $stmt->bindParam(':gamemaster_id', $gamemasterId, PDO::PARAM_INT);
}
if (in_array($estadoFiltro, array('reservada', 'ocupada', 'finalizada', 'cancelada'), true)) {
    $stmt->bindParam(':estado', $estadoFiltro);
}
if ($desde !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) {
    $stmt->bindParam(':desde', $desde);
}
if ($hasta !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) {
    $stmt->bindParam(':hasta', $hasta);
}
$stmt->execute();
$ocupaciones = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Histórico | Gaming Center</title>
    <link rel="stylesheet" href="../css/estilos.css?v=pj2-alertas-blanco">
</head>
<body class="pagina-historico">
    <header>
        <h1>Histórico de ocupaciones</h1>
        <p>Sesión: <?php echo escapar($_SESSION['nombre']); ?> (<?php echo escapar($_SESSION['username']); ?>)</p>
        <nav>

            <a href="./salas.php">Volver a salas</a> |
            <?php if ($_SESSION['rol'] === 'administrador') { ?><a href="admin_usuarios.php">Usuarios</a><a href="admin_recursos.php">Recursos</a><?php } ?>
            <a href="../procesos/logout.php">Cerrar sesión</a>
        </nav>
    </header>

    <div class="historico-layout">
        <aside class="historico-filtros">
            <form class="form-filtros" action="historico.php" method="GET">
                <div class="filtro-campo">
                    <label for="sala_id">Sala:</label>
                    <select id="sala_id" name="sala_id">
                        <option value="">Todas</option>
                        <?php foreach ($salas as $sala) { ?>
                            <option value="<?php echo escapar($sala['id']); ?>" <?php if ((string) $salaId === (string) $sala['id']) { echo 'selected'; } ?>>
                                <?php echo escapar($sala['nom']); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="filtro-campo">
                    <label for="gamemaster_id">Gamemaster:</label>
                    <select id="gamemaster_id" name="gamemaster_id"><option value="">Todos</option>
                        <?php foreach ($gamemasters as $gamemaster) { ?><option value="<?php echo escapar($gamemaster['id']); ?>" <?php echo (string) $gamemasterId === (string) $gamemaster['id'] ? 'selected' : ''; ?>><?php echo escapar($gamemaster['username']); ?></option><?php } ?>
                    </select>
                </div>
                <div class="filtro-campo">
                    <label for="estado">Estado:</label>
                    <select id="estado" name="estado"><option value="">Todos</option>
                        <!-- NUB: incluimos el nuevo estado para poder filtrarlo en el histórico. -->
                        <?php foreach (array('reservada', 'ocupada', 'finalizada', 'cancelada') as $estado) { ?><option value="<?php echo escapar($estado); ?>" <?php echo $estadoFiltro === $estado ? 'selected' : ''; ?>><?php echo escapar(ucfirst($estado)); ?></option><?php } ?>
                    </select>
                </div>
                <div class="filtro-campo"><label for="desde">Desde:</label><input id="desde" type="date" name="desde" value="<?php echo escapar($desde); ?>"></div>
                <div class="filtro-campo"><label for="hasta">Hasta:</label><input id="hasta" type="date" name="hasta" value="<?php echo escapar($hasta); ?>"></div>

                <div class="filtro-campo">
                    <label for="modul_id">Módulo:</label>
                    <select id="modul_id" name="modul_id">
                        <option value="">Todos</option>
                        <?php foreach ($modulos as $modulo) { ?>
                            <option value="<?php echo escapar($modulo['id']); ?>" <?php if ((string) $modulId === (string) $modulo['id']) { echo 'selected'; } ?>>
                                <?php echo escapar($modulo['nom']); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="filtro-acciones">
                    <button type="submit">Filtrar</button>
                    <a href="historico.php">Limpiar filtros</a>
                </div>
            </form>
            <p class="historico-count">Ocupaciones encontradas: <?php echo count($ocupaciones); ?></p>
        </aside>

        <div class="historico-resultados">
            <?php if ($mensaje !== '') { ?>
                <p role="alert"><?php echo escapar($mensaje); ?></p>
            <?php } ?>

            <table border="1" cellpadding="5">
        <thead>
            <tr>
                <th>Sala</th>
                <th>Módulo</th>
                <th>Tipo</th>
                <th>Jugadores</th>
                <th>Gamemaster</th>
                <th>Inicio</th>
                <th>Fin</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($ocupaciones as $ocupacion) { ?>
                <tr>
                    <td data-label="Sala"><?php echo escapar($ocupacion['sala_nom']); ?></td>
                    <td data-label="Módulo"><?php echo escapar($ocupacion['modul_nom']); ?></td>
                    <td data-label="Tipo"><?php echo escapar($ocupacion['tipus']); ?></td>
                    <td data-label="Jugadores"><?php echo escapar($ocupacion['num_jugadors']); ?></td>
                    <td data-label="Gamemaster"><?php echo escapar($ocupacion['username'] ?? 'Cuenta eliminada'); ?></td>
                    <td data-label="Inicio"><?php echo escapar($ocupacion['data_inici']); ?></td>
                    <td data-label="Fin">
                        <?php if ($ocupacion['data_fi'] === null) { ?>
                            En curso
                        <?php } else { ?>
                            <?php echo escapar($ocupacion['data_fi']); ?>
                        <?php } ?>
                    </td>
                    <td data-label="Estado">
                        <?php echo escapar(ucfirst($ocupacion['estado'])); ?>
                    </td>
                </tr>
            <?php } ?>

            <?php if (count($ocupaciones) === 0) { ?>
                <tr>
                    <td colspan="8">No hay ocupaciones para los filtros seleccionados.</td>
                </tr>
            <?php } ?>
        </tbody>
            </table>
        </div>
    </div>

</body>
</html>