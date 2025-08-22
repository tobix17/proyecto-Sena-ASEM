<?php
session_start();
require 'database.php';


// ✅ Verificar sesión y rol
if (!isset($_SESSION['documento']) || !isset($_SESSION['rol']) || $_SESSION['rol'] !== 'administrador') {
    die("Acceso no autorizado.");
}


if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // ✅ Sanitizar y validar entradas
    $codigo_ficha = trim($_POST['codigo_ficha']);
    $programa = trim($_POST['programa']);
    $fecha_inicio = $_POST['fecha_inicio'];
    $fecha_fin = $_POST['fecha_fin'];


    if (empty($codigo_ficha) || empty($programa) || empty($fecha_inicio) || empty($fecha_fin)) {
        echo "<script>alert('❌ Todos los campos son obligatorios.'); window.history.back();</script>";
        exit();
    }


    // ✅ Validar formato de fechas
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_inicio) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_fin)) {
        echo "<script>alert('❌ Formato de fecha inválido.'); window.history.back();</script>";
        exit();
    }


    // ✅ Verificar que la fecha de inicio sea menor a la de fin
    if (strtotime($fecha_inicio) > strtotime($fecha_fin)) {
        echo "<script>alert('❌ La fecha de inicio no puede ser posterior a la fecha de fin.'); window.history.back();</script>";
        exit();
    }


    // ✅ Verificar si el código de ficha ya existe
    $check_sql = "SELECT id FROM fichas WHERE codigo_ficha = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("s", $codigo_ficha);
    $check_stmt->execute();
    $check_stmt->store_result();


    if ($check_stmt->num_rows > 0) {
        echo "<script>alert('⚠️ El código de ficha ya existe.'); window.history.back();</script>";
        $check_stmt->close();
        $conn->close();
        exit();
    }
    $check_stmt->close();


    // ✅ Insertar ficha en la base de datos
    $sql = "INSERT INTO fichas (codigo_ficha, programa, fecha_inicio, fecha_fin) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $codigo_ficha, $programa, $fecha_inicio, $fecha_fin);


    if ($stmt->execute()) {
        echo "<script>alert('✅ Ficha agregada correctamente.'); window.location.href='instructores.php';</script>";
    } else {
        echo "<script>alert('❌ Error al agregar la ficha: " . addslashes($conn->error) . "'); window.history.back();</script>";
    }


    $stmt->close();
    $conn->close();
} else {
    // Si intentan acceder directamente sin enviar el formulario
    header("Location: instructores.php");
    exit();
}
?>





