<?php
session_start();
require 'database.php';


// Validar sesión
if (!isset($_SESSION['documento'])) {
    header("Location: login.php");
    exit();
}


// Verificar si el formulario fue enviado
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Obtener datos generales
    $empresa = $_POST['empresa'];
    $nit = $_POST['nit'];
    $bitacora_num = $_POST['bitacora_num'];
    $periodo = $_POST['periodo'];
    $jefe = $_POST['jefe'];
    $telefono_jefe = $_POST['telefono_jefe'];
    $correo_jefe = $_POST['correo_jefe'];
    $modalidad = isset($_POST['modalidad']) ? implode(", ", $_POST['modalidad']) : '';
    $nombre_aprendiz = $_POST['nombre_aprendiz'];
    $documento_aprendiz = $_POST['documento_aprendiz'];
    $telefono_aprendiz = $_POST['telefono_aprendiz'];
    $correo_aprendiz = $_POST['correo_aprendiz'];
    $ficha = $_POST['ficha'];
    $programa = $_POST['programa'];


    // Guardar bitácora principal
    $sql = "INSERT INTO bitacoras (empresa, nit, bitacora_num, periodo, jefe, telefono_jefe, correo_jefe, modalidad, nombre_aprendiz, documento_aprendiz, telefono_aprendiz, correo_aprendiz, ficha, programa, usuario_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssssssssssssi", $empresa, $nit, $bitacora_num, $periodo, $jefe, $telefono_jefe, $correo_jefe, $modalidad, $nombre_aprendiz, $documento_aprendiz, $telefono_aprendiz, $correo_aprendiz, $ficha, $programa, $_SESSION['usuario_id']);
    $stmt->execute();
    $bitacora_id = $stmt->insert_id;
    $stmt->close();


    // Guardar actividades de la tabla
    if (!empty($_POST['actividad'])) {
        foreach ($_POST['actividad'] as $key => $actividad) {
            if (!empty($actividad)) {
                $fecha_inicio = $_POST['fecha_inicio'][$key];
                $fecha_fin = $_POST['fecha_fin'][$key];
                $evidencia = $_POST['evidencia'][$key];
                $observaciones = $_POST['observaciones'][$key];


                $sql_actividad = "INSERT INTO actividades_bitacora (bitacora_id, descripcion, fecha_inicio, fecha_fin, evidencia, observaciones)
                                  VALUES (?, ?, ?, ?, ?, ?)";
                $stmt_act = $conn->prepare($sql_actividad);
                $stmt_act->bind_param("isssss", $bitacora_id, $actividad, $fecha_inicio, $fecha_fin, $evidencia, $observaciones);
                $stmt_act->execute();
                $stmt_act->close();
            }
        }
    }


    $conn->close();
    header("Location: principal.php?mensaje=Bitácora guardada exitosamente");
    exit();
} else {
    header("Location: principal.php?error=Acceso inválido");
    exit();
}
?>


