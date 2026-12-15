<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../includes/roles.php');
require_once(__DIR__ . '/../config/conexion.php');

exigirRol(array('administrador', 'gamemaster', 'gerente'));
$puestoId = filter_input(INPUT_POST, 'puesto_id', FILTER_VALIDATE_INT);
$modulId = filter_input(INPUT_POST, 'modul_id', FILTER_VALIDATE_INT);
$accion = $_POST['accion'] ?? '';
if (!$puestoId || !in_array($accion, array('asignar', 'retirar'), true)) {
    header('Location: ../vistas/salas.php?error=datos');
    exit();
}

$conn->beginTransaction();
$stmt = $conn->prepare('SELECT id, modul_id, estado FROM llocs_joc WHERE id = :id FOR UPDATE');
$stmt->execute(array(':id' => $puestoId));
$puesto = $stmt->fetch();
if (!$puesto || $puesto['estado'] !== 'operativo') {
    $conn->rollBack();
    header('Location: ../vistas/salas.php?error=datos');
    exit();
}

if ($accion === 'asignar') {
    $stmt = $conn->prepare('SELECT id FROM moduls WHERE id = :id FOR UPDATE');
    $stmt->execute(array(':id' => $modulId));
    if (!$stmt->fetch() || $puesto['modul_id'] !== null) {
        $conn->rollBack();
        header('Location: ../vistas/salas.php?error=datos');
        exit();
    }
    $stmt = $conn->prepare("SELECT id FROM ocupacions
        WHERE modul_id = :id
          AND estado IN ('ocupada', 'reservada')
          AND (data_fi IS NULL OR data_fi > NOW())
        LIMIT 1");
    $stmt->execute(array(':id' => $modulId));
    if ($stmt->fetch()) {
        $conn->rollBack();
        header('Location: ../vistas/salas.php?error=ocupado');
        exit();
    }
    $stmt = $conn->prepare('UPDATE llocs_joc SET modul_id = :modul_id WHERE id = :id AND modul_id IS NULL');
    $stmt->execute(array(':modul_id' => $modulId, ':id' => $puestoId));
} else {
    if (!$puesto['modul_id']) {
        $conn->rollBack();
        header('Location: ../vistas/salas.php?error=datos');
        exit();
    }
    $stmt = $conn->prepare("SELECT id FROM ocupacions WHERE modul_id = :id AND estado IN ('ocupada','reservada') AND (data_fi IS NULL OR data_fi > NOW()) LIMIT 1");
    $stmt->execute(array(':id' => $puesto['modul_id']));
    if ($stmt->fetch()) {
        $conn->rollBack();
        header('Location: ../vistas/salas.php?error=ocupado');
        exit();
    }
    $stmt = $conn->prepare('UPDATE llocs_joc SET modul_id = NULL WHERE id = :id');
    $stmt->execute(array(':id' => $puestoId));
}

$conn->commit();
header('Location: ../vistas/salas.php?ok=puesto');
exit();