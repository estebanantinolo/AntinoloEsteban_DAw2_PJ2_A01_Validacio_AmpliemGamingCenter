<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../includes/roles.php');
require_once(__DIR__ . '/../config/conexion.php');

// BUN: aunque el enlace aparece a todos los roles, las escrituras se protegen también en el servidor.
exigirRol(array('administrador', 'mantenimiento'));

// BUN: centralizamos la vuelta al formulario con un código de resultado controlado.
function volverAlEjemploCrud($resultado)
{
    header('Location: ../vistas/ejemplo_crud.php?resultado=' . rawurlencode($resultado));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    volverAlEjemploCrud('accion');
}

$accion = $_POST['accion'] ?? '';
if (!is_string($accion)) {
    volverAlEjemploCrud('accion');
}

// BUN: Create valida la entrada, evita duplicados y usa parámetros para el INSERT.
if ($accion === 'crear' || $accion === 'actualizar') {
    $nombre = $_POST['nom'] ?? '';
    $tipo = $_POST['tipus'] ?? '';
    if (!is_string($nombre) || !is_string($tipo)) {
        volverAlEjemploCrud('datos');
    }

    $nombre = trim($nombre);
    if (preg_match('/^.{1,30}$/u', $nombre) !== 1 || !in_array($tipo, array('PC Standard', 'Simuladors/Consoles', 'VIP'), true)) {
        volverAlEjemploCrud('datos');
    }

    $id = 0;
    if ($accion === 'actualizar') {
        $idEnviado = $_POST['id'] ?? '';
        if (!is_scalar($idEnviado) || filter_var($idEnviado, FILTER_VALIDATE_INT) === false || (int) $idEnviado < 1) {
            volverAlEjemploCrud('datos');
        }
        $id = (int) $idEnviado;

        $stmt = $conn->prepare('SELECT id FROM sales WHERE id = :id');
        $stmt->execute(array(':id' => $id));
        if (!$stmt->fetch()) {
            volverAlEjemploCrud('no-encontrada');
        }
    }

    $stmt = $conn->prepare('SELECT id FROM sales WHERE nom = :nom AND id <> :id');
    $stmt->execute(array(':nom' => $nombre, ':id' => $id));
    if ($stmt->fetch()) {
        volverAlEjemploCrud('duplicada');
    }

    if ($accion === 'crear') {
        $stmt = $conn->prepare('INSERT INTO sales (nom, tipus) VALUES (:nom, :tipus)');
        $stmt->execute(array(':nom' => $nombre, ':tipus' => $tipo));
        volverAlEjemploCrud('creada');
    }

    // BUN: Update modifica solo los campos del formulario y deja intacta la imagen existente.
    $stmt = $conn->prepare('UPDATE sales SET nom = :nom, tipus = :tipus WHERE id = :id');
    $stmt->execute(array(':nom' => $nombre, ':tipus' => $tipo, ':id' => $id));
    volverAlEjemploCrud('actualizada');
}

if ($accion === 'eliminar') {
    $idEnviado = $_POST['id'] ?? '';
    if (!is_scalar($idEnviado) || filter_var($idEnviado, FILTER_VALIDATE_INT) === false || (int) $idEnviado < 1) {
        volverAlEjemploCrud('datos');
    }
    $id = (int) $idEnviado;

    // BUN: Delete comprueba primero las relaciones para no dejar módulos apuntando a una sala inexistente.
    $stmt = $conn->prepare('SELECT COUNT(*) FROM moduls WHERE sala_id = :id');
    $stmt->execute(array(':id' => $id));
    if ((int) $stmt->fetchColumn() > 0) {
        volverAlEjemploCrud('modulos');
    }

    $stmt = $conn->prepare('DELETE FROM sales WHERE id = :id');
    $stmt->execute(array(':id' => $id));
    if ($stmt->rowCount() !== 1) {
        volverAlEjemploCrud('no-encontrada');
    }
    volverAlEjemploCrud('eliminada');
}

volverAlEjemploCrud('accion');
