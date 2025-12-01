<?php
/**
 * Script de prueba para rangos
 */

define('SISTEMA_INICIADO', true);

require_once 'config/config.php';
require_once 'config/database.php';

$db = Database::getInstance();

echo "<h2>Test de Rangos de Completitud</h2>";

// Consulta 1: Ver todos los cursos
echo "<h3>1. Cursos en la base de datos:</h3>";
$sql1 = "SELECT id, codigo_curso, total_estudiantes, total_evaluaciones,
         ROUND((total_evaluaciones / total_estudiantes) * 100, 2) as porcentaje
         FROM cursos";
$stmt1 = $db->query($sql1);
$cursos = $stmt1->fetchAll();
echo "<pre>";
print_r($cursos);
echo "</pre>";

// Consulta 2: Rangos con SUM
echo "<h3>2. Rangos con SUM:</h3>";
$sqlRangos = "SELECT 
                SUM(CASE 
                    WHEN total_estudiantes > 0 
                    AND ROUND((total_evaluaciones / total_estudiantes) * 100, 2) < 20 
                    THEN 1 
                    ELSE 0 
                END) as rango_0_20,
                SUM(CASE 
                    WHEN total_estudiantes > 0 
                    AND ROUND((total_evaluaciones / total_estudiantes) * 100, 2) >= 20 
                    AND ROUND((total_evaluaciones / total_estudiantes) * 100, 2) < 40 
                    THEN 1 
                    ELSE 0 
                END) as rango_20_40,
                SUM(CASE 
                    WHEN total_estudiantes > 0 
                    AND ROUND((total_evaluaciones / total_estudiantes) * 100, 2) >= 40 
                    AND ROUND((total_evaluaciones / total_estudiantes) * 100, 2) < 60 
                    THEN 1 
                    ELSE 0 
                END) as rango_40_60,
                SUM(CASE 
                    WHEN total_estudiantes > 0 
                    AND ROUND((total_evaluaciones / total_estudiantes) * 100, 2) >= 60 
                    AND ROUND((total_evaluaciones / total_estudiantes) * 100, 2) < 80 
                    THEN 1 
                    ELSE 0 
                END) as rango_60_80,
                SUM(CASE 
                    WHEN total_estudiantes > 0 
                    AND ROUND((total_evaluaciones / total_estudiantes) * 100, 2) >= 80 
                    AND ROUND((total_evaluaciones / total_estudiantes) * 100, 2) < 100 
                    THEN 1 
                    ELSE 0 
                END) as rango_80_99,
                SUM(CASE 
                    WHEN total_estudiantes > 0 
                    AND ROUND((total_evaluaciones / total_estudiantes) * 100, 2) >= 100 
                    THEN 1 
                    ELSE 0 
                END) as rango_100
              FROM cursos";

$stmtRangos = $db->query($sqlRangos);
$rangos = $stmtRangos->fetch();
echo "<pre>";
print_r($rangos);
echo "</pre>";

// Consulta 3: Probar cada curso individualmente
echo "<h3>3. Evaluacion individual por curso:</h3>";
foreach ($cursos as $curso) {
    $porcentaje = $curso['total_estudiantes'] > 0 
        ? round(($curso['total_evaluaciones'] / $curso['total_estudiantes']) * 100, 2)
        : 0;
    
    $rango = 'Sin datos';
    if ($curso['total_estudiantes'] > 0) {
        if ($porcentaje < 20) $rango = '0-19%';
        elseif ($porcentaje < 40) $rango = '20-39%';
        elseif ($porcentaje < 60) $rango = '40-59%';
        elseif ($porcentaje < 80) $rango = '60-79%';
        elseif ($porcentaje < 100) $rango = '80-99%';
        else $rango = '100%';
    }
    
    echo "Curso " . $curso['id'] . " (" . $curso['codigo_curso'] . "): ";
    echo $curso['total_evaluaciones'] . "/" . $curso['total_estudiantes'] . " = " . $porcentaje . "% - Rango: " . $rango . "<br>";
}

// Consulta 4: Probar con COUNT en lugar de SUM
echo "<h3>4. Rangos con COUNT:</h3>";
$sqlCount = "SELECT 
                COUNT(CASE 
                    WHEN total_estudiantes > 0 
                    AND ROUND((total_evaluaciones / total_estudiantes) * 100, 2) < 20 
                    THEN 1 
                END) as rango_0_20
              FROM cursos";
$stmtCount = $db->query($sqlCount);
$count = $stmtCount->fetch();
echo "<pre>";
print_r($count);
echo "</pre>";

// Consulta 5: Verificar el metodo de Estadisticas
echo "<h3>5. Usando el metodo obtenerKPIsMejorados:</h3>";
require_once 'models/Estadisticas.php';
$estadisticas = new Estadisticas();
$kpis = $estadisticas->obtenerKPIsMejorados([]);
echo "<pre>";
print_r($kpis);
echo "</pre>";

echo "<h3>FIN DEL TEST</h3>";
