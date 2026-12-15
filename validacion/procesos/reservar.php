<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../includes/roles.php');
require_once(__DIR__ . '/../validaciones/validar_ocupacion.php');
require_once(__DIR__ . '/../config/conexion.php');

exigirRol(array('administrador', 'gamemaster', 'gerente'));

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../vistas/salas.php');
    exit();
}

$modulId = $_POST['modul_id'] ?? '';
$numJugadores = $_POST['num_jugadores'] ?? '';
$inicio = $_POST['inicio'] ?? '';
$fin = $_POST['fin'] ?? '';

if (!is_scalar($modulId) || filter_var($modulId, FILTER_VALIDATE_INT) === false || $modulId < 1) {
    header('Location: ../vistas/salas.php?error=modulo');
    exit();
}

if (validarFranja($inicio, $fin) !== '') {
    header('Location: ../vistas/salas.php?error=franja');
    exit();
}

$conn->beginTransaction();
$stmt = $conn->prepare('SELECT id FROM moduls WHERE id = :id FOR UPDATE');
$stmt->bindParam(':id', $modulId, PDO::PARAM_INT);
$stmt->execute();

if (!$stmt->fetch()) {
    $conn->rollBack();
    header('Location: ../vistas/salas.php?error=modulo');
    exit();
}

$stmt = $conn->prepare("SELECT COUNT(*) FROM llocs_joc WHERE modul_id = :id AND estado = 'operativo'");
$stmt->bindParam(':id', $modulId, PDO::PARAM_INT);
$stmt->execute();
$capacidad = (int) $stmt->fetchColumn();

if (validarDatosOcupacion($modulId, $numJugadores, $capacidad) !== '') {
    $conn->rollBack();
    header('Location: ../vistas/salas.php?error=datos');
    exit();
}

$fechaInicio = DateTime::createFromFormat('Y-m-d\TH:i', $inicio)->format('Y-m-d H:i:s');
$fechaFin = DateTime::createFromFormat('Y-m-d\TH:i', $fin)->format('Y-m-d H:i:s');
$stmt = $conn->prepare("SELECT id FROM ocupacions
    WHERE modul_id = :modul_id
      AND estado IN ('ocupada', 'reservada')
      AND data_inici < :fecha_fin
      AND (data_fi IS NULL OR data_fi > :fecha_inicio)
    LIMIT 1");
$stmt->bindParam(':modul_id', $modulId, PDO::PARAM_INT);
$stmt->bindParam(':fecha_fin', $fechaFin);
$stmt->bindParam(':fecha_inicio', $fechaInicio);
$stmt->execute();

if ($stmt->fetch()) {
    $conn->rollBack();
    header('Location: ../vistas/salas.php?error=ocupado');
    exit();
}

$stmt = $conn->prepare("INSERT INTO ocupacions (modul_id, gamemaster_id, num_jugadors, data_inici, data_fi, estado)
    VALUES (:modul_id, :gamemaster_id, :jugadores, :inicio, :fin, 'reservada')");
$stmt->bindParam(':modul_id', $modulId, PDO::PARAM_INT);
$stmt->bindValue(':gamemaster_id', (int) $_SESSION['gamemaster_id'], PDO::PARAM_INT);
$stmt->bindParam(':jugadores', $numJugadores, PDO::PARAM_INT);
$stmt->bindParam(':inicio', $fechaInicio);
$stmt->bindParam(':fin', $fechaFin);
$stmt->execute();
$conn->commit();

header('Location: ../vistas/salas.php?ok=reservado');
exit();