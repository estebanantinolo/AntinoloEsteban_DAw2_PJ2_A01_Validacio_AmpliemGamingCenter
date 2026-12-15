<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../includes/roles.php');
require_once(__DIR__ . '/../includes/funciones.php');
require_once(__DIR__ . '/../config/conexion.php');

exigirRol(array('mantenimiento'));
$codigo = trim($_GET['codigo'] ?? '');
$estado = $_GET['estado'] ?? '';
$sql = 'SELECT l.id, l.codigo, l.estado, l.modul_id, m.nom AS modul_nom, s.nom AS sala_nom
        FROM llocs_joc l LEFT JOIN moduls m ON m.id = l.modul_id LEFT JOIN sales s ON s.id = m.sala_id WHERE 1 = 1';
$parametros = array();
if ($codigo !== '') {
    $sql .= ' AND l.codigo LIKE :codigo';
    $parametros[':codigo'] = '%' . $codigo . '%';
}
if (in_array($estado, array('operativo', 'averiado'), true)) {
    $sql .= ' AND l.estado = :estado';
    $parametros[':estado'] = $estado;
}
$sql .= ' ORDER BY l.estado, l.codigo';
$stmt = $conn->prepare($sql);
$stmt->execute($parametros);
$puestos = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Mantenimiento | Gaming Center</title><link rel="stylesheet" href="../css/estilos.css?v=panel-gerencia-incidencias"></head>
<body>
    <header><h1>Mantenimiento de puestos</h1><p>Sesión: <?php echo escapar($_SESSION['nombre']); ?> (<?php echo escapar($_SESSION['username']); ?>)</p><nav>
        <?php
        // BUN: para limitar el botón a ciertos roles, deja aquí solo los roles permitidos.
        if (in_array($_SESSION['rol'], array('administrador', 'gamemaster', 'gerente', 'mantenimiento'), true)) { ?>
            <a href="ejemplo_crud.php">Ejemplo CRUD</a>
        <?php } ?>
        <a href="salas.php">Salas</a><a href="incidencias.php">Incidencias</a><a href="../procesos/logout.php">Cerrar sesión</a>
    </nav></header>
    <?php if (isset($_GET['mensaje'])) { ?><p role="status"><?php echo escapar($_GET['mensaje']); ?></p><?php } ?>
    <section>
        <h2>Inventario</h2>
        <form action="mantenimiento.php" method="get" class="form-filtros">
            <label>Código <input name="codigo" value="<?php echo escapar($codigo); ?>"></label>
            <label>Estado <select name="estado"><option value="">Todos</option><option value="operativo" <?php echo $estado === 'operativo' ? 'selected' : ''; ?>>Operativo</option><option value="averiado" <?php echo $estado === 'averiado' ? 'selected' : ''; ?>>Averiado</option></select></label>
            <button type="submit">Filtrar</button><a href="mantenimiento.php">Limpiar</a>
        </form>
        <table><thead><tr><th>Puesto</th><th>Sala</th><th>Módulo</th><th>Estado</th><th>Acción</th></tr></thead><tbody>
        <?php foreach ($puestos as $puesto) { ?>
            <tr><td><?php echo escapar($puesto['codigo']); ?></td><td><?php echo escapar($puesto['sala_nom'] ?? 'Inventario libre'); ?></td><td><?php echo escapar($puesto['modul_nom'] ?? 'Sin asignar'); ?></td><td><?php echo escapar($puesto['estado']); ?></td><td>
                <form action="../procesos/cambiar_estado_puesto.php" method="post" data-confirm="El puesto solo cambiará si no tiene una ocupación o reserva activa.">
                    <input type="hidden" name="id" value="<?php echo (int) $puesto['id']; ?>">
                    <?php if ($puesto['estado'] === 'operativo') { ?><input type="hidden" name="estado" value="averiado"><button type="submit">Retirar por avería</button><?php } else { ?><input type="hidden" name="estado" value="operativo"><button type="submit">Marcar reparado</button><?php } ?>
                </form>
            </td></tr>
        <?php } ?>
        <?php if (!$puestos) { ?><tr><td colspan="5">No hay puestos para esos filtros.</td></tr><?php } ?>
        </tbody></table>
    </section>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script><script src="../js/confirmar.js" defer></script>
</body>
</html>