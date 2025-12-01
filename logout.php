<?php
/**
 * Cerrar Sesión
 * Sistema de Evaluación Docente
 */

define('SISTEMA_INICIADO', true);

require_once 'config/config.php';
require_once 'config/database.php';

Auth::logout();