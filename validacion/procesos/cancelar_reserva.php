<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../includes/roles.php');
require_once(__DIR__ . '/../validaciones/validar_ocupacion.php');
require_once(__DIR__ . '/../config/conexion.php');

// solo lo vean los que pueden entrar a reservas
exigirRol(array('administrador', 'gamemaster', 'gerente'));



//guardar el de la ocupacion del usuario
$ocupacionId = $_POST['ocupacion_id'] ?? '';


// realizar la eliminacion 
$stmt = $conn->prepare("DELETE FROM ocupacions
    WHERE id = :id
      AND estado = 'reservada'
      AND data_inici > NOW()");
$stmt->bindValue(':id', $ocupacionId, PDO::PARAM_INT);
$stmt->execute();

// si se elimina la fila ir a reservas con cancelado
if ($stmt->rowCount() === 1) {
    header('Location: ../vistas/reservas.php?ok=cancelado');
} else {
    header('Location: ../vistas/reservas.php?error=reserva');
}
exit();