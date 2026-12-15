<?php
function validarDatosOcupacion($modulId, $numJugadores, $capacidad)
{
    if (!is_scalar($modulId) || filter_var($modulId, FILTER_VALIDATE_INT) === false || $modulId < 1) {
        return 'Selecciona un módulo válido.';
    }

    if (!is_scalar($numJugadores) || filter_var($numJugadores, FILTER_VALIDATE_INT) === false || $numJugadores < 1) {
        return 'El número de jugadores debe ser un entero mayor que cero.';
    }

    if ($numJugadores > $capacidad) {
        return 'El módulo no tiene capacidad para tantos jugadores.';
    }

    return '';
}

function validarIdOcupacion($ocupacionId)
{
    return is_scalar($ocupacionId) && filter_var($ocupacionId, FILTER_VALIDATE_INT) !== false && $ocupacionId > 0;
}

function validarFranja($inicio, $fin)
{
    if (!is_string($inicio) || !is_string($fin) || $inicio === '' || $fin === '') {
        return 'Indica la fecha y las horas de inicio y fin.';
    }

    $fechaInicio = DateTime::createFromFormat('Y-m-d\TH:i', $inicio);
    $fechaFin = DateTime::createFromFormat('Y-m-d\TH:i', $fin);

    if (!$fechaInicio || !$fechaFin || $fechaInicio->format('Y-m-d\TH:i') !== $inicio || $fechaFin->format('Y-m-d\TH:i') !== $fin) {
        return 'La fecha o la hora no son válidas.';
    }

    // aqui comprobamos que la franja no quede en el pasado
    if ($fechaInicio < new DateTime()) {
        return 'No se puede reservar en una fecha u hora anterior a la actual.';
    }

    if ($fechaFin <= $fechaInicio) {
        return 'La hora de fin debe ser posterior a la de inicio.';
    }

    return '';
}