<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../includes/roles.php');
require_once(__DIR__ . '/../config/conexion.php');

exigirRol(array('administrador'));
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id || $id === (int) $_SESSION['gamemaster_id']) {
    header('Location: ../vistas/admin_usuarios.php?mensaje=No+puedes+eliminar+esa+cuenta');
    exit();
}

$stmt = $conn->prepare("SELECT COUNT(*) FROM ocupacions WHERE gamemaster_id = :id AND estado IN ('ocupada','reservada') AND (data_fi IS NULL OR data_fi > NOW())");
$stmt->execute(array(':id' => $id));
if ((int) $stmt->fetchColumn() > 0) {
    header('Location: ../vistas/admin_usuarios.php?mensaje=El+usuario+tiene+sesiones+o+reservas+activas');
    exit();
}

$stmt = $conn->prepare("SELECT COUNT(*) FROM gamemasters WHERE rol = 'administrador'");
$stmt->execute();
$administradores = (int) $stmt->fetchColumn();
$stmt = $conn->prepare("SELECT rol FROM gamemasters WHERE id = :id");
$stmt->execute(array(':id' => $id));
if ($stmt->fetchColumn() === 'administrador' && $administradores < 2) {
    header('Location: ../vistas/admin_usuarios.php?mensaje=Debe+quedar+un+administrador');
    exit();
}

$stmt = $conn->prepare('DELETE FROM gamemasters WHERE id = :id');
$stmt->execute(array(':id' => $id));
header('Location: ../vistas/admin_usuarios.php?mensaje=Usuario+eliminado');
exit();