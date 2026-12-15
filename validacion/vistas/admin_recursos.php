<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../includes/roles.php');
require_once(__DIR__ . '/../includes/funciones.php');
require_once(__DIR__ . '/../config/conexion.php');

exigirRol(array('administrador'));

$nombre = trim($_GET['nombre'] ?? '');
$tipo = $_GET['tipo'] ?? '';
$mensaje = $_GET['mensaje'] ?? '';
$tiposSala = array('PC Standard', 'Simuladors/Consoles', 'VIP');

$sql = 'SELECT id, nom, tipus, imagen FROM sales WHERE 1 = 1';
$parametros = array();
if ($nombre !== '') {
    $sql .= ' AND nom LIKE :nombre';
    $parametros[':nombre'] = '%' . $nombre . '%';
}
if (in_array($tipo, $tiposSala, true)) {
    $sql .= ' AND tipus = :tipo';
    $parametros[':tipo'] = $tipo;
}
$sql .= ' ORDER BY nom';
$stmt = $conn->prepare($sql);
$stmt->execute($parametros);
$salas = $stmt->fetchAll();

$stmt = $conn->query('SELECT id, nom FROM sales ORDER BY nom');
$todasSalas = $stmt->fetchAll();
$stmt = $conn->query('SELECT id, nom, sala_id, tipus FROM moduls ORDER BY nom');
$modulos = $stmt->fetchAll();

$filtroPuesto = trim($_GET['puesto'] ?? '');
$filtroEstado = $_GET['estado'] ?? '';
$filtroModulo = $_GET['modulo'] ?? '';
$sql = 'SELECT l.id, l.codigo, l.estado, l.modul_id, m.nom AS modul_nom FROM llocs_joc l LEFT JOIN moduls m ON m.id = l.modul_id WHERE 1 = 1';
$parametros = array();
if ($filtroPuesto !== '') {
    $sql .= ' AND l.codigo LIKE :codigo';
    $parametros[':codigo'] = '%' . $filtroPuesto . '%';
}
if (in_array($filtroEstado, array('operativo', 'averiado'), true)) {
    $sql .= ' AND l.estado = :estado';
    $parametros[':estado'] = $filtroEstado;
}
if ($filtroModulo !== '' && ctype_digit((string) $filtroModulo)) {
    $sql .= ' AND l.modul_id = :modulo';
    $parametros[':modulo'] = (int) $filtroModulo;
}
$sql .= ' ORDER BY l.codigo';
$stmt = $conn->prepare($sql);
$stmt->execute($parametros);
$puestos = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recursos | Gaming Center</title>
    <link rel="stylesheet" href="../css/estilos.css?v=pj2-alertas-blanco">
</head>
<body class="admin-recursos">
    <header>
        <h1>Gestión de recursos</h1>
        <p>Sesión: <?php echo escapar($_SESSION['nombre']); ?> (<?php echo escapar($_SESSION['username']); ?>)</p>
        <nav>
            
            <a href="salas.php">Salas</a><a href="admin_usuarios.php">Usuarios</a><a href="../procesos/logout.php">Cerrar sesión</a>
        </nav>
    </header>
    <?php if ($mensaje !== '') { ?><p role="status"><?php echo escapar($mensaje); ?></p><?php } ?>

    <section>
        <h2>Salas</h2>
        <form action="../procesos/guardar_recurso.php" method="post" enctype="multipart/form-data">
            <input type="hidden" name="accion" value="crear_sala">
            <label>Nombre <input name="nom" maxlength="30" required></label>
            <label>Tipo <select name="tipus" required><?php foreach ($tiposSala as $opcion) { ?><option value="<?php echo escapar($opcion); ?>"><?php echo escapar($opcion); ?></option><?php } ?></select></label>
            <label>Imagen <input type="file" name="imagen" accept="image/png,image/jpeg,image/webp"></label>
            <button type="submit">Crear sala</button>
        </form>
        <form action="admin_recursos.php" method="get" class="form-filtros">
            <label>Nombre <input name="nombre" value="<?php echo escapar($nombre); ?>"></label>
            <label>Tipo <select name="tipo"><option value="">Todos</option><?php foreach ($tiposSala as $opcion) { ?><option value="<?php echo escapar($opcion); ?>" <?php echo $tipo === $opcion ? 'selected' : ''; ?>><?php echo escapar($opcion); ?></option><?php } ?></select></label>
            <button type="submit">Filtrar salas</button>
            <a href="admin_recursos.php">Limpiar</a>
        </form>
        <?php foreach ($salas as $sala) { ?>
            <article class="recurso-fila">
                <form action="../procesos/guardar_recurso.php" method="post" enctype="multipart/form-data" data-confirm="Guardar los cambios de la sala.">
                    <input type="hidden" name="accion" value="guardar_sala">
                    <input type="hidden" name="id" value="<?php echo (int) $sala['id']; ?>">
                    <label>Nombre <input name="nom" value="<?php echo escapar($sala['nom']); ?>" maxlength="30" required></label>
                    <label>Tipo <select name="tipus" required><?php foreach ($tiposSala as $opcion) { ?><option value="<?php echo escapar($opcion); ?>" <?php echo $sala['tipus'] === $opcion ? 'selected' : ''; ?>><?php echo escapar($opcion); ?></option><?php } ?></select></label>
                    <label>Cambiar imagen <input type="file" name="imagen" accept="image/png,image/jpeg,image/webp"></label>
                    <?php if ($sala['imagen']) { ?><div class="imagen-sala-contenedor"><img class="imagen-sala" src="../<?php echo escapar($sala['imagen']); ?>" alt="Imagen de <?php echo escapar($sala['nom']); ?>"></div><?php } ?>
                    <button type="submit">Guardar sala</button>
                </form>
                <form action="../procesos/guardar_recurso.php" method="post" data-confirm="Eliminar sala solo si no contiene módulos.">
                    <input type="hidden" name="accion" value="eliminar_sala"><input type="hidden" name="id" value="<?php echo (int) $sala['id']; ?>">
                    <button type="submit">Eliminar sala</button>
                </form>
            </article>
        <?php } ?>
        <?php if (!$salas) { ?><p>No hay salas para esos filtros.</p><?php } ?>
    </section>

    <section>
        <h2>Módulos</h2>
        <form action="../procesos/guardar_recurso.php" method="post">
            <input type="hidden" name="accion" value="crear_modulo">
            <label>Sala <select name="sala_id" required><?php foreach ($todasSalas as $sala) { ?><option value="<?php echo (int) $sala['id']; ?>"><?php echo escapar($sala['nom']); ?></option><?php } ?></select></label>
            <label>Nombre <input name="nom" maxlength="40" required></label>
            <label>Tipo <input name="tipus" maxlength="40" required></label>
            <button type="submit">Crear módulo</button>
        </form>
        <table><thead><tr><th>Sala</th><th>Módulo</th><th>Tipo</th><th>Puestos operativos</th><th>Acciones</th></tr></thead><tbody>
        <?php foreach ($modulos as $modulo) { ?>
            <?php $stmt = $conn->prepare("SELECT COUNT(*) FROM llocs_joc WHERE modul_id = :id AND estado = 'operativo'"); $stmt->execute(array(':id' => $modulo['id'])); $capacidad = (int) $stmt->fetchColumn(); ?>
            <tr>
                <td><?php echo escapar($todasSalas[array_search($modulo['sala_id'], array_column($todasSalas, 'id'))]['nom'] ?? ''); ?></td>
                <td><form id="modulo-<?php echo (int) $modulo['id']; ?>" action="../procesos/guardar_recurso.php" method="post" data-confirm="Guardar los cambios del módulo."><input type="hidden" name="accion" value="guardar_modulo"><input type="hidden" name="id" value="<?php echo (int) $modulo['id']; ?>"></form><input form="modulo-<?php echo (int) $modulo['id']; ?>" name="nom" value="<?php echo escapar($modulo['nom']); ?>" required></td>
                <td><input form="modulo-<?php echo (int) $modulo['id']; ?>" name="tipus" value="<?php echo escapar($modulo['tipus']); ?>" required></td>
                <td><?php echo $capacidad; ?></td>
                <td><select form="modulo-<?php echo (int) $modulo['id']; ?>" name="sala_id" required><?php foreach ($todasSalas as $sala) { ?><option value="<?php echo (int) $sala['id']; ?>" <?php echo (int) $modulo['sala_id'] === (int) $sala['id'] ? 'selected' : ''; ?>><?php echo escapar($sala['nom']); ?></option><?php } ?></select><button form="modulo-<?php echo (int) $modulo['id']; ?>" type="submit">Guardar</button>
                    <form action="../procesos/guardar_recurso.php" method="post" data-confirm="El módulo solo se elimina si no tiene historial ni puestos."><input type="hidden" name="accion" value="eliminar_modulo"><input type="hidden" name="id" value="<?php echo (int) $modulo['id']; ?>"><button type="submit">Eliminar</button></form></td>
            </tr>
        <?php } ?>
        </tbody></table>
    </section>

    <section>
        <h2>Inventario de puestos de juego</h2>
        <form action="../procesos/guardar_recurso.php" method="post">
            <input type="hidden" name="accion" value="crear_puesto">
            <label>Código <input name="codigo" maxlength="20" required></label>
            <label>Módulo <select name="modul_id"><option value="">Sin asignar</option><?php foreach ($modulos as $modulo) { ?><option value="<?php echo (int) $modulo['id']; ?>"><?php echo escapar($modulo['nom']); ?></option><?php } ?></select></label>
            <button type="submit">Añadir puesto</button>
        </form>
        <form action="admin_recursos.php" method="get" class="form-filtros">
            <label>Código <input name="puesto" value="<?php echo escapar($filtroPuesto); ?>"></label>
            <label>Estado <select name="estado"><option value="">Todos</option><option value="operativo" <?php echo $filtroEstado === 'operativo' ? 'selected' : ''; ?>>Operativo</option><option value="averiado" <?php echo $filtroEstado === 'averiado' ? 'selected' : ''; ?>>Averiado</option></select></label>
            <label>Módulo <select name="modulo"><option value="">Todos</option><?php foreach ($modulos as $modulo) { ?><option value="<?php echo (int) $modulo['id']; ?>" <?php echo (string) $filtroModulo === (string) $modulo['id'] ? 'selected' : ''; ?>><?php echo escapar($modulo['nom']); ?></option><?php } ?></select></label>
            <button type="submit">Filtrar inventario</button>
        </form>
        <table><thead><tr><th>Código</th><th>Módulo</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>
        <?php foreach ($puestos as $puesto) { ?>
            <tr>
                <td><form id="puesto-<?php echo (int) $puesto['id']; ?>" action="../procesos/guardar_recurso.php" method="post" data-confirm="Guardar los cambios del puesto."><input type="hidden" name="accion" value="guardar_puesto"><input type="hidden" name="id" value="<?php echo (int) $puesto['id']; ?>"></form><input form="puesto-<?php echo (int) $puesto['id']; ?>" name="codigo" value="<?php echo escapar($puesto['codigo']); ?>" required></td>
                <td><select form="puesto-<?php echo (int) $puesto['id']; ?>" name="modul_id"><option value="">Sin asignar</option><?php foreach ($modulos as $modulo) { ?><option value="<?php echo (int) $modulo['id']; ?>" <?php echo (int) $puesto['modul_id'] === (int) $modulo['id'] ? 'selected' : ''; ?>><?php echo escapar($modulo['nom']); ?></option><?php } ?></select></td>
                <td><?php echo escapar($puesto['estado']); ?></td>
                <td><button form="puesto-<?php echo (int) $puesto['id']; ?>" type="submit">Guardar</button><form action="../procesos/guardar_recurso.php" method="post" data-confirm="Eliminar este puesto del inventario."><input type="hidden" name="accion" value="eliminar_puesto"><input type="hidden" name="id" value="<?php echo (int) $puesto['id']; ?>"><button type="submit">Eliminar</button></form></td>
            </tr>
        <?php } ?>
        <?php if (!$puestos) { ?><tr><td colspan="4">No hay puestos para esos filtros.</td></tr><?php } ?>
        </tbody></table>
    </section>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../js/confirmar.js" defer></script>
</body>
</html>