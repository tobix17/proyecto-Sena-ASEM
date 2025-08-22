<?php
session_start();
require 'database.php';


// Verificar sesión
if (!isset($_SESSION['documento']) || !isset($_SESSION['tipo_documento']) || !isset($_SESSION['rol'])) {
    header("Location: login.php");
    exit();
}


$documento = $_SESSION['documento'];
$tipo_documento = $_SESSION['tipo_documento'];
$rol = $_SESSION['rol'];


if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
    $directorio = "uploads/";
    if (!is_dir($directorio)) {
        mkdir($directorio, 0777, true);
    }


    $nombreArchivo = $documento . "_" . time() . "_" . basename($_FILES["foto"]["name"]);
    $rutaArchivo = $directorio . $nombreArchivo;


    if (move_uploaded_file($_FILES["foto"]["tmp_name"], $rutaArchivo)) {
        $sql = "UPDATE usuarios SET foto_perfil=? WHERE numero_documento=? AND tipo_documento=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $rutaArchivo, $documento, $tipo_documento);
        $stmt->execute();
        $stmt->close();
    }
}


// Redirigir según el rol
if ($rol == 'aprendiz') {
    header("Location: principal.php?msg=foto_actualizada");
} else {
    header("Location: instructores.php?msg=foto_actualizada");
}
exit();
?>


