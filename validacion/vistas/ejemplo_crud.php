<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../includes/roles.php');
require_once(__DIR__ . '/../includes/funciones.php');
require_once(__DIR__ . '/../config/conexion.php');

// BUN: todos los roles con sesión pueden consultar este ejemplo; la escritura se limita a administración.
exigirRol(array('administrador', 'gamemaster', 'gerente', 'mantenimiento'));

// BUN: convertimos los resultados del proceso en mensajes visibles sin mostrar texto arbitrario de la URL.
$mensajes = array(
    'creada' => 'Sala creada.',
    'actualizada' => 'Sala actualizada.',
    'eliminada' => 'Sala eliminada.',
    'datos' => 'Revisa el nombre y el tipo de sala.',
    'duplicada' => 'Ya existe una sala con ese nombre.',
    'modulos' => 'No se puede eliminar una sala que todavía tiene módulos.',
    'no-encontrada' => 'La sala indicada no existe.',
    'accion' => 'La acción solicitada no es válida.'
);
$resultado = $_GET['resultado'] ?? '';
$mensaje = is_string($resultado) && isset($mensajes[$resultado]) ? $mensajes[$resultado] : '';

// BUN: este SELECT es la parte Read del CRUD y sirve también para volver a pintar la lista tras cada cambio.
$stmt = $conn->query('SELECT id, nom, tipus FROM sales ORDER BY nom');
$salas = $stmt->fetchAll();
$tiposSala = array('PC Standard', 'Simuladors/Consoles', 'VIP');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ejemplo CRUD | Gaming Center</title>
    <link rel="stylesheet" href="../css/estilos.css?v=pj2-alertas-blanco">
</head>
<body>
    <header>
        <h1>Ejemplo CRUD</h1>
        <p>Sesión: <?php echo escapar($_SESSION['nombre']); ?> (<?php echo escapar($_SESSION['username']); ?>)</p>
        <nav>
            <a href="salas.php">Salas</a>
            <a href="../procesos/logout.php">Cerrar sesión</a>
        </nav>
    </header>

    <?php if ($mensaje !== '') { ?>
        <p role="status"><?php echo escapar($mensaje); ?></p>
    <?php } ?>

    <section>
        <h2>Crear sala (Create)</h2>
        <?php if (in_array($_SESSION['rol'], array('administrador' , 'mantenimiento'), true)) { ?>
            <!-- BUN: el formulario envía los campos por POST; el proceso valida y ejecuta el INSERT preparado. -->
            <form class="form-crud-sala" action="../procesos/ejemplo_crud.php" method="post">
                <input type="hidden" name="accion" value="crear">
                <label>Nombre <input name="nom" maxlength="30" required></label>
                <label>Tipo
                    <select name="tipus" required>
                        <?php foreach ($tiposSala as $tipo) { ?>
                            <option value="<?php echo escapar($tipo); ?>"><?php echo escapar($tipo); ?></option>
                        <?php } ?>
                    </select>
                </label>
                <button type="submit">Crear sala</button>
            </form>
        <?php } else { ?>
            <p>Solo administración o mantenimiento pueden crear o modificar salas. Puedes consultar la lista.</p>
        <?php } ?>
    </section>

    <section>
        <h2>Salas existentes (Read / Update / Delete)</h2>
        <table>
            <thead>
                <tr><th>Nombre</th><th>Tipo</th><th>Acciones</th></tr>
            </thead>
            <tbody>
                <?php foreach ($salas as $sala) { ?>
                    <tr>
                        <td data-label="Nombre"><?php echo escapar($sala['nom']); ?></td>
                        <td data-label="Tipo"><?php echo escapar($sala['tipus']); ?></td>
                        <td data-label="Acciones">
                            <?php if (in_array($_SESSION['rol'], array('administrador', 'mantenimiento'), true)) { ?>
                                <!-- BUN: este formulario usa UPDATE y conserva otros campos de la sala que no muestra este ejemplo. -->
                                <form class="form-crud-editar" action="../procesos/ejemplo_crud.php" method="post" data-confirm="¿Guardar los cambios de esta sala?">
                                    <input type="hidden" name="accion" value="actualizar">
                                    <input type="hidden" name="id" value="<?php echo (int) $sala['id']; ?>">
                                    <label>Nombre <input name="nom" value="<?php echo escapar($sala['nom']); ?>" maxlength="30" required></label>
                                    <label>Tipo
                                        <select name="tipus" required>
                                            <?php foreach ($tiposSala as $tipo) { ?>
                                                <option value="<?php echo escapar($tipo); ?>" <?php echo $sala['tipus'] === $tipo ? 'selected' : ''; ?>><?php echo escapar($tipo); ?></option>
                                            <?php } ?>
                                        </select>
                                    </label>
                                    <button type="submit">Guardar</button>
                                </form>
                                <!-- BUN: el DELETE se bloquea en el proceso si la sala todavía tiene módulos asociados. -->
                                <form class="form-crud-eliminar" action="../procesos/ejemplo_crud.php" method="post" data-confirm="¿Eliminar esta sala?">
                                    <input type="hidden" name="accion" value="eliminar">
                                    <input type="hidden" name="id" value="<?php echo (int) $sala['id']; ?>">
                                    <button type="submit">Eliminar</button>
                                </form>
                            <?php } else { ?>
                                Solo administración o mantenimiento pueden modificar.
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
                <?php if (!$salas) { ?>
                    <tr><td colspan="3">No hay salas registradas.</td></tr>
                <?php } ?>
            </tbody>
        </table>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../js/confirmar.js" defer></script>
</body>
</html>
