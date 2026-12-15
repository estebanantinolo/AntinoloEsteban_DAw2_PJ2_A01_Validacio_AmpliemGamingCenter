<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../includes/roles.php');
require_once(__DIR__ . '/../config/conexion.php');

exigirRol(array('administrador'));
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../vistas/admin_usuarios.php');
    exit();
}

$id = $_POST['id'] ?? '';
$username = trim($_POST['username'] ?? '');
$nombre = trim($_POST['nom'] ?? '');
$apellidos = trim($_POST['cognom'] ?? '');
$password = $_POST['password'] ?? '';
$rol = $_POST['rol'] ?? '';
$roles = array('administrador', 'gamemaster', 'gerente', 'mantenimiento');

if ($username === '' || $nombre === '' || $apellidos === '' || !in_array($rol, $roles, true) || ($id === '' && strlen($password) < 8) || ($password !== '' && strlen($password) < 8)) {
    header('Location: ../vistas/admin_usuarios.php?mensaje=Revisa+los+datos');
    exit();
}

$stmt = $conn->prepare('SELECT id FROM gamemasters WHERE username = :username AND id <> :id');
$stmt->execute(array(':username' => $username, ':id' => $id === '' ? 0 : (int) $id));
if ($stmt->fetch()) {
    header('Location: ../vistas/admin_usuarios.php?mensaje=El+usuario+ya+existe');
    exit();
}

if ($id === '') {
    $stmt = $conn->prepare('INSERT INTO gamemasters (username, password, nom, cognom, rol) VALUES (:username, :password, :nom, :cognom, :rol)');
    $stmt->execute(array(':username' => $username, ':password' => password_hash($password, PASSWORD_DEFAULT), ':nom' => $nombre, ':cognom' => $apellidos, ':rol' => $rol));
} else {
    $stmt = $conn->prepare('SELECT rol FROM gamemasters WHERE id = :id');
    $stmt->execute(array(':id' => (int) $id));
    $rolActual = $stmt->fetchColumn();
    if ((int) $id === (int) $_SESSION['gamemaster_id'] && $rolActual === 'administrador' && $rol !== 'administrador') {
        header('Location: ../vistas/admin_usuarios.php?mensaje=No+puedes+quitarte+el+rol+de+administrador');
        exit();
    }
    $stmt = $conn->prepare('UPDATE gamemasters SET username = :username, nom = :nom, cognom = :cognom, rol = :rol WHERE id = :id');
    $stmt->execute(array(':username' => $username, ':nom' => $nombre, ':cognom' => $apellidos, ':rol' => $rol, ':id' => (int) $id));
    if ($password !== '') {
        $stmt = $conn->prepare('UPDATE gamemasters SET password = :password WHERE id = :id');
        $stmt->execute(array(':password' => password_hash($password, PASSWORD_DEFAULT), ':id' => (int) $id));
    }
}

header('Location: ../vistas/admin_usuarios.php?mensaje=Usuario+guardado');
exit();