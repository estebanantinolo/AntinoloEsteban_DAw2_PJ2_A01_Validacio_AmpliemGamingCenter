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
// aqui estan todas las variables 
$modulId = $_POST['modul_id'] ?? '';
$numJugadores = $_POST['num_jugadores'] ?? '';



if (!is_scalar($modulId) || filter_var($modulId, FILTER_VALIDATE_INT) === false || $modulId < 1) {
    header('Location: ../vistas/salas.php?error=modulo');
    exit();
}

$sql = 'SELECT id FROM moduls WHERE id = :modul_id FOR UPDATE';
$conn->beginTransaction();
$stmt = $conn->prepare($sql);
$stmt->bindParam(':modul_id', $modulId, PDO::PARAM_INT);
$stmt->execute();
$modul = $stmt->fetch();

if (!$modul) {
    $conn->rollBack();
    header('Location: ../vistas/salas.php?error=modulo');
    exit();
}

$sql = "SELECT COUNT(*) FROM llocs_joc WHERE modul_id = :modul_id AND estado = 'operativo'";
$stmt = $conn->prepare($sql);
$stmt->bindParam(':modul_id', $modulId, PDO::PARAM_INT);
$stmt->execute();
$capacidad = (int) $stmt->fetchColumn();

$error = validarDatosOcupacion($modulId, $numJugadores, $capacidad);
if ($error !== '') {
    $conn->rollBack();
    header('Location: ../vistas/salas.php?error=datos');
    exit();
}

$sql = "SELECT id FROM ocupacions
        WHERE modul_id = :modul_id AND estado IN ('ocupada', 'reservada')
          AND (data_fi IS NULL OR data_fi > NOW())
        LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bindParam(':modul_id', $modulId, PDO::PARAM_INT);
$stmt->execute();
$ocupacion = $stmt->fetch();

if ($ocupacion) {
    $conn->rollBack();
    header('Location: ../vistas/salas.php?error=ocupado');
    exit();
}

$gamemasterId = $_SESSION['gamemaster_id'];

$sql = "INSERT INTO ocupacions (modul_id, gamemaster_id, num_jugadors, data_inici, data_fi, estado)
    VALUES (:modul_id, :gamemaster_id, :num_jugadors, NOW(), NULL, 'ocupada')";
$stmt = $conn->prepare($sql);
$stmt->bindParam(':modul_id', $modulId, PDO::PARAM_INT);
$stmt->bindParam(':gamemaster_id', $gamemasterId, PDO::PARAM_INT);
$stmt->bindParam(':num_jugadors', $numJugadores, PDO::PARAM_INT);
$stmt->execute();
$conn->commit();

header('Location: ../vistas/salas.php?ok=ocupado');
exit();