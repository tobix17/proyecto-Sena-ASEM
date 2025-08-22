<?php
session_start();
require 'database.php';


// Validar sesión
if (!isset($_SESSION['documento']) || !isset($_SESSION['tipo_documento'])) {
    header("Location: login.php");
    exit();
}


// Verificar ficha seleccionada
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['ficha'])) {
    $_SESSION['ficha_seleccionada'] = $_POST['ficha'];
}


if (!isset($_SESSION['ficha_seleccionada'])) {
    header("Location: principal_instructores.php");
    exit();
}


$ficha_id = $_SESSION['ficha_seleccionada'];


// Obtener información de la ficha
$sql_ficha = "SELECT codigo_ficha, programa FROM fichas WHERE id=?";
$stmt = $conn->prepare($sql_ficha);
$stmt->bind_param("i", $ficha_id);
$stmt->execute();
$result_ficha = $stmt->get_result();
$ficha = $result_ficha->fetch_assoc();
$stmt->close();


// Obtener aprendices de la ficha
$sql_aprendices = "SELECT id, nombre, apellido, numero_documento, correo
                   FROM usuarios
                   WHERE rol='aprendiz' AND ficha_id=?";
$stmt2 = $conn->prepare($sql_aprendices);
$stmt2->bind_param("i", $ficha_id);
$stmt2->execute();
$result_aprendices = $stmt2->get_result();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ficha <?= htmlspecialchars($ficha['codigo_ficha']); ?> - <?= htmlspecialchars($ficha['programa']); ?></title>
    <link rel="stylesheet" href="css/ficha.css">
    <style>
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: center; }
        th { background-color: #f2f2f2; }
        .completo { background: #d4edda; color: #155724; font-weight: bold; }
        .incompleto { background: #f8d7da; color: #721c24; font-weight: bold; }
    </style>
</head>
<body>
    <h2>Ficha: <?= htmlspecialchars($ficha['codigo_ficha']); ?> - <?= htmlspecialchars($ficha['programa']); ?></h2>


    <table>
        <tr>
            <th>Nombre</th>
            <th>Documento</th>
            <th>Correo</th>
            <th>Bitácoras Subidas</th>
            <th>Estado</th>
        </tr>
        <?php while($aprendiz = $result_aprendices->fetch_assoc()): ?>
            <?php
            // Contar bitácoras subidas de cada aprendiz
            $sql_bitacoras = "SELECT COUNT(*) AS total FROM bitacoras WHERE aprendiz_id=? AND ficha_id=?";
            $stmt3 = $conn->prepare($sql_bitacoras);
            $stmt3->bind_param("ii", $aprendiz['id'], $ficha_id);
            $stmt3->execute();
            $result_bitacoras = $stmt3->get_result();
            $bitacoras = $result_bitacoras->fetch_assoc()['total'];
            $stmt3->close();


            $estado = ($bitacoras >= 12) ? "✅ Completo" : "⏳ Incompleto (" . (12 - $bitacoras) . " faltantes)";
            $clase_estado = ($bitacoras >= 12) ? "completo" : "incompleto";
            ?>
            <tr>
                <td><?= htmlspecialchars($aprendiz['nombre'].' '.$aprendiz['apellido']); ?></td>
                <td><?= htmlspecialchars($aprendiz['numero_documento']); ?></td>
                <td><?= htmlspecialchars($aprendiz['correo']); ?></td>
                <td><?= $bitacoras ?>/12</td>
                <td class="<?= $clase_estado; ?>"><?= $estado; ?></td>
            </tr>
        <?php endwhile; ?>
    </table>


    <p><a href="instructores.php">⬅ Volver a la página principal</a></p>
</body>
</html>


