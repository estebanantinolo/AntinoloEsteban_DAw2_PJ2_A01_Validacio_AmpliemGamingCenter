<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../includes/roles.php');
require_once(__DIR__ . '/../config/conexion.php');

exigirRol(array('mantenimiento'));
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$estado = $_POST['estado'] ?? '';
if (!$id || !in_array($estado, array('operativo', 'averiado'), true)) {
    header('Location: ../vistas/mantenimiento.php?mensaje=Datos+no+validos');
    exit();
}

$conn->beginTransaction();
$stmt = $conn->prepare('SELECT id, modul_id FROM llocs_joc WHERE id = :id FOR UPDATE');
$stmt->execute(array(':id' => $id));
$puesto = $stmt->fetch();
if (!$puesto) {
    $conn->rollBack();
    header('Location: ../vistas/mantenimiento.php?mensaje=Puesto+no+encontrado');
    exit();
}

if ($estado === 'averiado' && $puesto['modul_id']) {
    $stmt = $conn->prepare("SELECT id FROM ocupacions WHERE modul_id = :id AND estado IN ('ocupada','reservada') AND (data_fi IS NULL OR data_fi > NOW()) LIMIT 1");
    $stmt->execute(array(':id' => $puesto['modul_id']));
    if ($stmt->fetch()) {
        $conn->rollBack();
        header('Location: ../vistas/mantenimiento.php?mensaje=El+modulo+tiene+uso+o+una+reserva');
        exit();
    }
}

$stmt = $conn->prepare('UPDATE llocs_joc SET estado = :estado, modul_id = :modul_id WHERE id = :id');
$stmt->execute(array(':estado' => $estado, ':modul_id' => $estado === 'averiado' ? null : $puesto['modul_id'], ':id' => $id));
$conn->commit();
header('Location: ../vistas/mantenimiento.php?mensaje=Estado+actualizado');
exit();