<?php

function exigirRol($roles)
{
    global $conn;

    $stmt = $conn->prepare('SELECT rol FROM gamemasters WHERE id = :id');
    $stmt->execute(array(':id' => (int) $_SESSION['gamemaster_id']));
    $rolActual = $stmt->fetchColumn();

    if ($rolActual === false) {
        session_unset();
        session_destroy();
        header('Location: ../vistas/login.php');
        exit();
    }

    $_SESSION['rol'] = $rolActual;

    // aqui limitamos las paginas segun el rol
    if (!in_array($rolActual, $roles, true)) {
        header('Location: ../vistas/salas.php?error=permiso');
        exit();
    }
}