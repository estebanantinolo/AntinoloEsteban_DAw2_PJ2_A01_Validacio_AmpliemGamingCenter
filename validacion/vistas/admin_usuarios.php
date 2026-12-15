<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../includes/roles.php');
require_once(__DIR__ . '/../includes/funciones.php');
require_once(__DIR__ . '/../config/conexion.php');

exigirRol(array('administrador'));

$username = trim($_GET['username'] ?? '');
$rol = $_GET['rol'] ?? '';
$roles = array('administrador', 'gamemaster', 'gerente', 'mantenimiento');
$mensaje = $_GET['mensaje'] ?? '';

$sql = 'SELECT id, username, nom, cognom, rol FROM gamemasters WHERE 1 = 1';
$parametros = array();
if ($username !== '') {
    $sql .= ' AND username LIKE :username';
    $parametros[':username'] = '%' . $username . '%';
}
if (in_array($rol, $roles, true)) {
    $sql .= ' AND rol = :rol';
    $parametros[':rol'] = $rol;
}
$sql .= ' ORDER BY username';
$stmt = $conn->prepare($sql);
$stmt->execute($parametros);
$usuarios = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios | Gaming Center</title>
    <link rel="stylesheet" href="../css/estilos.css?v=pj2-alertas-blanco">
</head>
<body class="admin-usuarios">
    <header>
        <h1>Gestión de usuarios</h1>
        <p>Sesión: <?php echo escapar($_SESSION['nombre']); ?> (<?php echo escapar($_SESSION['username']); ?>)</p>
        <nav>
            <a href="salas.php">Salas</a><a href="admin_recursos.php">Recursos</a><a href="../procesos/logout.php">Cerrar sesión</a>
        </nav>
    </header>

    <?php if ($mensaje !== '') { ?><p role="status"><?php echo escapar($mensaje); ?></p><?php } ?>

    <section>
        <h2>Crear usuario</h2>
        <form class="form-usuario" action="../procesos/guardar_usuario.php" method="post" novalidate>
            <label>Usuario <input name="username" maxlength="30" required></label>
            <label>Nombre <input name="nom" maxlength="50" required></label>
            <label>Apellidos <input name="cognom" maxlength="50" required></label>
            <label>Contraseña <input type="password" name="password" minlength="8" required></label>
            <label>Rol
                <select name="rol" required>
                    <?php foreach ($roles as $opcion) { ?><option value="<?php echo escapar($opcion); ?>"><?php echo escapar(ucfirst($opcion)); ?></option><?php } ?>
                </select>
            </label>
            <button type="submit">Crear usuario</button>
        </form>
    </section>

    <section>
        <h2>Usuarios existentes</h2>
        <form action="admin_usuarios.php" method="get" class="form-filtros">
            <label>Usuario <input name="username" value="<?php echo escapar($username); ?>"></label>
            <label>Rol
                <select name="rol">
                    <option value="">Todos</option>
                    <?php foreach ($roles as $opcion) { ?><option value="<?php echo escapar($opcion); ?>" <?php echo $rol === $opcion ? 'selected' : ''; ?>><?php echo escapar(ucfirst($opcion)); ?></option><?php } ?>
                </select>
            </label>
            <button type="submit">Filtrar</button>
            <a href="admin_usuarios.php">Limpiar</a>
        </form>
        <table>
            <thead><tr><th>Usuario</th><th>Nombre</th><th>Apellidos</th><th>Rol</th><th>Contraseña nueva</th><th>Acciones</th></tr></thead>
            <tbody>
                <?php foreach ($usuarios as $usuario) { ?>
                    <tr>
                        <td><form id="usuario-<?php echo (int) $usuario['id']; ?>" action="../procesos/guardar_usuario.php" method="post" data-confirm="Guardar los cambios de este usuario."></form><input form="usuario-<?php echo (int) $usuario['id']; ?>" type="hidden" name="id" value="<?php echo (int) $usuario['id']; ?>"><input form="usuario-<?php echo (int) $usuario['id']; ?>" name="username" value="<?php echo escapar($usuario['username']); ?>" maxlength="30" required></td>
                        <td><input form="usuario-<?php echo (int) $usuario['id']; ?>" name="nom" value="<?php echo escapar($usuario['nom']); ?>" maxlength="50" required></td>
                        <td><input form="usuario-<?php echo (int) $usuario['id']; ?>" name="cognom" value="<?php echo escapar($usuario['cognom']); ?>" maxlength="50" required></td>
                        <td><select form="usuario-<?php echo (int) $usuario['id']; ?>" name="rol" required><?php foreach ($roles as $opcion) { ?><option value="<?php echo escapar($opcion); ?>" <?php echo $usuario['rol'] === $opcion ? 'selected' : ''; ?>><?php echo escapar(ucfirst($opcion)); ?></option><?php } ?></select></td>
                        <td><input form="usuario-<?php echo (int) $usuario['id']; ?>" type="password" name="password" minlength="8" placeholder="Sin cambios"></td>
                        <td>
                            <button form="usuario-<?php echo (int) $usuario['id']; ?>" type="submit">Guardar</button>
                            <form action="../procesos/eliminar_usuario.php" method="post" data-confirm="¿Eliminar este usuario? El histórico se conservará.">
                                <input type="hidden" name="id" value="<?php echo (int) $usuario['id']; ?>">
                                <button type="submit">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                <?php } ?>
                <?php if (!$usuarios) { ?><tr><td colspan="6">No hay usuarios para esos filtros.</td></tr><?php } ?>
            </tbody>
        </table>
    </section>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../js/validar_usuario.js" defer></script>
    <script src="../js/confirmar.js" defer></script>
</body>
</html>