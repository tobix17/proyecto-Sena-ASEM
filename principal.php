<?php
session_start();
require 'database.php'; // Asegúrate de que este archivo exista y contenga la conexión a la base de datos


// Si el usuario no está logueado, lo redirigimos a la página de inicio de sesión
if (!isset($_SESSION['documento'])) {
    header("Location: login.php");
    exit();
}


// Obtener los datos de la sesión
$documento = $_SESSION['documento'];
$tipo_documento = $_SESSION['tipo_documento'];
$nombre_sesion = $_SESSION['nombre'] ?? 'Usuario';


$datos_usuario = [];
$saludo = "Bienvenid@";


try {
    // Consulta SQL para obtener todos los datos del usuario
    $sql = "SELECT nombre, apellido, tipo_documento, numero_documento, genero, fecha_nacimiento, correo, fecha_registro, foto_perfil FROM usuarios WHERE numero_documento = ? AND tipo_documento = ?";
   
    // Usar una conexión de base de datos segura y preparada
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $documento, $tipo_documento);
    $stmt->execute();
    $resultado = $stmt->get_result();
   
    // Obtener los datos del usuario
    if ($resultado->num_rows > 0) {
        $datos_usuario = $resultado->fetch_assoc();
       
        // Determinar saludo por género
        if (isset($datos_usuario['genero'])) {
            if ($datos_usuario['genero'] === 'masculino') {
                $saludo = "Bienvenido";
            } elseif ($datos_usuario['genero'] === 'femenino') {
                $saludo = "Bienvenida";
            }
        }
    } else {
        // En caso de que no se encuentren los datos, se cierra la sesión por seguridad
        // header("Location: logout.php");
        // exit();
        // Para este ejemplo, solo se inicializa la variable para evitar errores.
        $datos_usuario = [
            'nombre' => $nombre_sesion,
            'apellido' => '',
            'tipo_documento' => $tipo_documento,
            'numero_documento' => $documento,
            'genero' => '',
            'fecha_nacimiento' => '',
            'correo' => '',
            'fecha_registro' => '',
            'foto_perfil' => ''
        ];
    }
   
    $stmt->close();
    $conn->close();


} catch (Exception $e) {
    // Manejo de errores de conexión o consulta
    error_log("Error de base de datos: " . $e->getMessage());
    $datos_usuario = [
        'nombre' => $nombre_sesion,
        'apellido' => '',
        'tipo_documento' => $tipo_documento,
        'numero_documento' => $documento,
        'genero' => '',
        'fecha_nacimiento' => '',
        'correo' => '',
        'fecha_registro' => '',
        'foto_perfil' => ''
    ];
}
?>


<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | ASEM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* Estilos generales */
        body {
            background-color: #f8f9fa;
        }
        .dashboard-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: none;
            border-radius: 15px;
        }
        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        .card-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        .welcome-section {
            background: linear-gradient(135deg, #4CAF50, #81C784);
            color: white;
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            border-left: 4px solid #4CAF50;
        }
        .quick-action-btn {
            border-radius: 25px;
            padding: 0.75rem 2rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
        }
        .activity-item {
            background: #f8f9fa;
            border-left: 4px solid #4CAF50;
            padding: 1rem;
            margin-bottom: 0.5rem;
            border-radius: 5px;
        }
        .perfil-card .list-group-item {
            border: none;
            border-bottom: 1px solid #eee;
            padding: 1rem 0.5rem;
        }
        .perfil-card .list-group-item:last-child {
            border-bottom: none;
        }
        .perfil-info {
            background: #e6f4ea;
            border-radius: 8px;
        }
        .btn-success-custom {
            background-color: #28a745;
            border-color: #28a745;
            color: white;
            transition: all 0.3s ease;
        }
        .btn-success-custom:hover {
            background-color: #218838;
            border-color: #1e7e34;
            transform: translateY(-2px);
        }


        /* Estilos específicos para la bitácora */
        .checkbox-container {
            display: inline-block;
            position: relative;
            cursor: pointer;
            user-select: none;
            margin-right: 1.5rem;
            padding-left: 30px;
        }
        .checkbox-container input {
            position: absolute;
            opacity: 0;
            cursor: pointer;
            height: 0;
            width: 0;
        }
        .checkmark {
            position: absolute;
            top: 0;
            left: 0;
            height: 20px;
            width: 20px;
            background-color: #eee;
            border: 1px solid #ccc;
        }
        .checkbox-container input:checked ~ .checkmark {
            background-color: #4CAF50;
        }
        .checkmark:after {
            content: "";
            position: absolute;
            display: none;
        }
        .checkbox-container input:checked ~ .checkmark:after {
            display: block;
        }
        .checkmark:after {
            content: "X";
            color: white;
            font-size: 14px;
            text-align: center;
            line-height: 20px;
            font-weight: bold;
        }
    </style>
</head>
<body>


<header class="navbar navbar-light bg-white shadow-sm sticky-top">
    <div class="container-fluid">
        <a class="navbar-brand d-flex align-items-center" href="#">
            <span class="material-symbols-outlined me-2 text-success" type="button" data-bs-toggle="offcanvas" data-bs-target="#sideMenu" aria-controls="sideMenu">menu</span>
            <h1 class="h3 mb-0"><?php echo $saludo . ", " . htmlspecialchars($datos_usuario['nombre']); ?></h1>
        </a>
    </div>
</header>


<div class="offcanvas offcanvas-start bg-light" tabindex="-1" id="sideMenu" aria-labelledby="sideMenuLabel">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="sideMenuLabel">Menú Principal</h5>
        <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" href="#" onclick="mostrarSeccion('inicio')"><i class="fas fa-home me-2"></i>Inicio</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#" onclick="mostrarSeccion('perfil')"><i class="fas fa-user-circle me-2"></i>Perfil</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#" onclick="mostrarSeccion('bitacora')"><i class="fas fa-book me-2"></i>Bitácora</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#" onclick="mostrarSeccion('configuracion')"><i class="fas fa-cogs me-2"></i>Configuración</a>
            </li>
            <li class="nav-item mt-auto">
                <a class="nav-link text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Cerrar Sesión</a>
            </li>
        </ul>
    </div>
</div>


<main class="container py-4">


    <div id="inicio">
        <div class="welcome-section">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2 class="mb-3">¡Bienvenido a tu Dashboard!</h2>
                    <p class="lead mb-0">Gestiona tu perfil, bitácoras y configuración desde un solo lugar.</p>
                </div>
                <div class="col-md-4 text-center d-none d-md-block">
                    <span class="material-symbols-outlined" style="font-size: 4rem;">dashboard</span>
                </div>
            </div>
        </div>


        <div class="row g-4 mb-4">
            <div class="col-md-3 col-sm-6">
                <div class="stats-card">
                    <span class="material-symbols-outlined text-success" style="font-size: 2rem;">person</span>
                    <h4 class="mt-2 mb-1">Perfil</h4>
                    <p class="text-muted mb-0">Completo</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stats-card">
                    <span class="material-symbols-outlined text-info" style="font-size: 2rem;">book</span>
                    <h4 class="mt-2 mb-1">Bitácoras</h4>
                    <p class="text-muted mb-0">5 Creadas</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stats-card">
                    <span class="material-symbols-outlined text-warning" style="font-size: 2rem;">schedule</span>
                    <h4 class="mt-2 mb-1">Última Sesión</h4>
                    <p class="text-muted mb-0">Hoy</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stats-card">
                    <span class="material-symbols-outlined text-danger" style="font-size: 2rem;">verified</span>
                    <h4 class="mt-2 mb-1">Estado</h4>
                    <p class="text-muted mb-0">Activo</p>
                </div>
            </div>
        </div>


        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="card dashboard-card h-100">
                    <div class="card-body text-center">
                        <span class="material-symbols-outlined card-icon text-primary">person_outline</span>
                        <h5 class="card-title">Mi Perfil</h5>
                        <p class="card-text">Visualiza y edita tu información personal</p>
                        <button class="btn btn-primary quick-action-btn" onclick="mostrarSeccion('perfil')">Ver Perfil</button>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card dashboard-card h-100">
                    <div class="card-body text-center">
                        <span class="material-symbols-outlined card-icon text-success">description</span>
                        <h5 class="card-title">Bitácora</h5>
                        <p class="card-text">Crea y gestiona tus bitácoras de seguimiento</p>
                        <button class="btn btn-success quick-action-btn" onclick="mostrarSeccion('bitacora')">Nueva Bitácora</button>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card dashboard-card h-100">
                    <div class="card-body text-center">
                        <span class="material-symbols-outlined card-icon text-warning">settings</span>
                        <h5 class="card-title">Configuración</h5>
                        <p class="card-text">Personaliza tu cuenta y preferencias</p>
                        <button class="btn btn-warning quick-action-btn" onclick="mostrarSeccion('configuracion')">Configurar</button>
                    </div>
                </div>
            </div>
        </div>


        <div class="row g-4">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><span class="material-symbols-outlined me-2">history</span>Actividad Reciente</h5>
                    </div>
                    <div class="card-body">
                        <div class="activity-item">
                            <div class="d-flex justify-content-between">
                                <span><strong>Perfil actualizado</strong></span>
                                <small class="text-muted">Hace 2 horas</small>
                            </div>
                            <small class="text-muted">Se actualizó la información personal</small>
                        </div>
                        <div class="activity-item">
                            <div class="d-flex justify-content-between">
                                <span><strong>Nueva bitácora creada</strong></span>
                                <small class="text-muted">Ayer</small>
                            </div>
                            <small class="text-muted">Bitácora de seguimiento #005</small>
                        </div>
                        <div class="activity-item">
                            <div class="d-flex justify-content-between">
                                <span><strong>Contraseña cambiada</strong></span>
                                <small class="text-muted">Hace 3 días</small>
                            </div>
                            <small class="text-muted">Se actualizó la contraseña de acceso</small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><span class="material-symbols-outlined me-2">notifications</span>Notificaciones</h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-success mb-2" role="alert">
                            <small><strong>¡Éxito!</strong> Perfil completado al 100%</small>
                        </div>
                        <div class="alert alert-warning mb-2" role="alert">
                            <small><strong>Recordatorio:</strong> Revisar bitácora pendiente</small>
                        </div>
                        <div class="alert alert-info mb-0" role="alert">
                            <small><strong>Info:</strong> Nueva función disponible</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <div id="perfil" style="display: none;">
        <h2 class="text-center mb-4">Perfil del Usuario</h2>
        <div class="row justify-content-center">
            <div class="col-md-10 col-lg-8">
                <div class="card p-4">
                    <div class="row g-4">
                        <div class="col-md-4 text-center">
                            <img src="<?php echo !empty($datos_usuario['foto_perfil']) ? htmlspecialchars($datos_usuario['foto_perfil']) : 'imagenes/perfil_default.png'; ?>" alt="Foto de perfil" class="img-fluid rounded-circle shadow-sm mb-3" style="width:150px; height:150px; object-fit:cover;">
                            <h5 class="card-title"><?php echo htmlspecialchars($datos_usuario['nombre'] . ' ' . $datos_usuario['apellido']); ?></h5>
                            <button class="btn btn-success" onclick="mostrarSeccion('configuracion'); mostrarSubseccion('cambiar_foto');">
                                <i class="fas fa-camera me-2"></i>Cambiar Foto
                            </button>
                        </div>
                        <div class="col-md-8">
                            <div class="card h-100">
                                <div class="card-body">
                                    <h4 class="card-title mb-3">Información Personal</h4>
                                    <ul class="list-group list-group-flush">
                                        <li class="list-group-item"><strong><i class="fas fa-user-circle me-2 text-primary"></i>Nombre completo:</strong> <?php echo htmlspecialchars($datos_usuario['nombre'] . ' ' . $datos_usuario['apellido']); ?></li>
                                        <li class="list-group-item"><strong><i class="fas fa-id-card-alt me-2 text-primary"></i>Tipo de Documento:</strong> <?php echo htmlspecialchars($datos_usuario['tipo_documento']); ?></li>
                                        <li class="list-group-item"><strong><i class="fas fa-id-badge me-2 text-primary"></i>Número de Documento:</strong> <?php echo htmlspecialchars($datos_usuario['numero_documento']); ?></li>
                                        <li class="list-group-item"><strong><i class="fas fa-venus-mars me-2 text-primary"></i>Género:</strong> <?php echo htmlspecialchars(ucfirst($datos_usuario['genero'])); ?></li>
                                        <li class="list-group-item"><strong><i class="fas fa-birthday-cake me-2 text-primary"></i>Fecha de Nacimiento:</strong> <?php echo htmlspecialchars($datos_usuario['fecha_nacimiento']); ?></li>
                                        <li class="list-group-item"><strong><i class="fas fa-envelope me-2 text-primary"></i>Correo:</strong> <?php echo htmlspecialchars($datos_usuario['correo']); ?></li>
                                        <li class="list-group-item"><strong><i class="fas fa-calendar-check me-2 text-primary"></i>Fecha de Registro:</strong> <?php echo htmlspecialchars($datos_usuario['fecha_registro']); ?></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row g-4 justify-content-center mt-4 text-center">
                        <div class="col-sm-4">
                            <div class="perfil-info p-3">
                                <strong>Rol</strong>
                                <p class="mb-0">Aprendiz</p>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="perfil-info p-3">
                                <strong>Última conexión</strong>
                                <p class="mb-0"><?php echo date("d/m/Y"); ?></p>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="perfil-info p-3">
                                <strong>Estado</strong>
                                <p class="mb-0">Activo</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <div id="bitacora" class="py-4" style="display: none;">
        <div class="row justify-content-center">
            <div class="col-md-10">
                <div class="card p-4">
                    <div class="text-center mb-4">
                        <img src="imagenes/logoSena.png" alt="Logo SENA" class="mb-3" style="height: 80px;">
                        <h2 class="fw-bold">Bitácora de Seguimiento Etapa Productiva</h2>
                        <small>Proceso Gestión de Formación Profesional Integral</small><br>
                        <small>Formato Bitácora seguimiento Etapa productiva</small><br>
                        <strong class="text-uppercase">Regional Antioquia</strong><br>
                        <strong class="text-uppercase">Centro de Formación Minero Ambiental</strong>
                    </div>
   
                    <form action="guardar_bitacora.php" method="POST">
                        <h4 class="text-center mb-3 text-success">Datos Generales</h4>
                        <div class="mb-3">
                            <label for="empresa" class="form-label"><i class="fas fa-building me-2"></i>Nombre de la empresa:</label>
                            <input type="text" name="empresa" id="empresa" class="form-control" required>
                        </div>
   
                        <div class="row mb-3 g-3">
                            <div class="col-md-6">
                                <label for="nit" class="form-label"><i class="fas fa-id-card me-2"></i>NIT:</label>
                                <input type="text" name="nit" id="nit" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label for="bitacora_num" class="form-label"><i class="fas fa-file-alt me-2"></i>Bitácora N°:</label>
                                <input type="text" name="bitacora_num" id="bitacora_num" class="form-control" required>
                            </div>
                        </div>
   
                        <div class="mb-3">
                            <label for="periodo" class="form-label"><i class="fas fa-calendar-alt me-2"></i>Periodo:</label>
                            <input type="text" name="periodo" id="periodo" class="form-control" required>
                        </div>
   
                        <div class="mb-3">
                            <label for="jefe" class="form-label"><i class="fas fa-user-tie me-2"></i>Nombre del jefe inmediato/Responsable:</label>
                            <input type="text" name="jefe" id="jefe" class="form-control" required>
                        </div>
   
                        <div class="row mb-4 g-3">
                            <div class="col-md-6">
                                <label for="telefono_jefe" class="form-label"><i class="fas fa-phone me-2"></i>Teléfono de contacto:</label>
                                <input type="text" name="telefono_jefe" id="telefono_jefe" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label for="correo_jefe" class="form-label"><i class="fas fa-envelope me-2"></i>Correo electrónico:</label>
                                <input type="email" name="correo_jefe" id="correo_jefe" class="form-control" required>
                            </div>
                        </div>
   
                        <h4 class="text-center mb-3 text-success">Modalidad de Etapa Productiva</h4>
                        <p class="text-center text-muted">Seleccione con una "X" el tipo de modalidad</p>
                        <div class="row mb-4 g-2">
                            <div class="col-md-6">
                                <label class="checkbox-container">Contrato de Aprendizaje
                                    <input type="checkbox" name="modalidad[]" value="contrato">
                                    <span class="checkmark"></span>
                                </label>
                                <label class="checkbox-container">Vínculo Laboral o Contractual
                                    <input type="checkbox" name="modalidad[]" value="vinculo">
                                    <span class="checkmark"></span>
                                </label>
                                <label class="checkbox-container">Proyecto Productivo
                                    <input type="checkbox" name="modalidad[]" value="proyecto">
                                    <span class="checkmark"></span>
                                </label>
                                <label class="checkbox-container">Apoyo a una Unidad Productiva Familiar
                                    <input type="checkbox" name="modalidad[]" value="unidad">
                                    <span class="checkmark"></span>
                                </label>
                            </div>
                            <div class="col-md-6">
                                <label class="checkbox-container">Apoyo a Institución Estatal, nacional, territorial, o una ong, o a entidad sin animo de lucro
                                    <input type="checkbox" name="modalidad[]" value="institucion">
                                    <span class="checkmark"></span>
                                </label>
                                <label class="checkbox-container">Monitoria
                                    <input type="checkbox" name="modalidad[]" value="monitoria">
                                    <span class="checkmark"></span>
                                </label>
                                <label class="checkbox-container">Pasantía
                                    <input type="checkbox" name="modalidad[]" value="pasantia">
                                    <span class="checkmark"></span>
                                </label>
                            </div>
                        </div>
   
                        <h4 class="text-center mb-3 text-success">Datos del Aprendiz</h4>
                        <div class="mb-3">
                            <label for="nombre_aprendiz" class="form-label"><i class="fas fa-user-graduate me-2"></i>Nombre del aprendiz:</label>
                            <input type="text" name="nombre_aprendiz" id="nombre_aprendiz" class="form-control" value="<?php echo htmlspecialchars($datos_usuario['nombre'] . ' ' . $datos_usuario['apellido']); ?>" required>
                        </div>
   
                        <div class="row mb-3 g-3">
                            <div class="col-md-6">
                                <label for="documento_aprendiz" class="form-label"><i class="fas fa-id-card me-2"></i>Documento Id.:</label>
                                <input type="text" name="documento_aprendiz" id="documento_aprendiz" class="form-control" value="<?php echo htmlspecialchars($datos_usuario['numero_documento']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="telefono_aprendiz" class="form-label"><i class="fas fa-phone me-2"></i>Teléfono de contacto:</label>
                                <input type="text" name="telefono_aprendiz" id="telefono_aprendiz" class="form-control" required>
                            </div>
                        </div>
   
                        <div class="mb-3">
                            <label for="correo_aprendiz" class="form-label"><i class="fas fa-envelope me-2"></i>Correo electrónico institucional:</label>
                            <input type="email" name="correo_aprendiz" id="correo_aprendiz" class="form-control" value="<?php echo htmlspecialchars($datos_usuario['correo']); ?>" required>
                        </div>
   
                        <div class="row mb-4 g-3">
                            <div class="col-md-6">
                                <label for="ficha" class="form-label"><i class="fas fa-hashtag me-2"></i>Número de ficha:</label>
                                <input type="text" name="ficha" id="ficha" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label for="programa" class="form-label"><i class="fas fa-book me-2"></i>Programa de formación:</label>
                                <input type="text" name="programa" id="programa" class="form-control" required>
                            </div>
                        </div>
                       
                        <h4 class="text-center mb-3 text-success">Actividades Desarrolladas</h4>
                        <div class="table-responsive mb-4">
                            <table class="table table-bordered table-striped text-center">
                                <thead>
                                    <tr>
                                        <th>Descripción de la Actividad</th>
                                        <th>Fecha Inicio</th>
                                        <th>Fecha Fin</th>
                                        <th>Evidencia de Cumplimiento</th>
                                        <th>Observaciones, Inasistencias y/o Dificultades</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php for ($i = 0; $i < 8; $i++): ?>
                                    <tr>
                                        <td><input type="text" name="actividad[]" class="form-control border-0 bg-transparent"></td>
                                        <td><input type="date" name="fecha_inicio[]" class="form-control border-0 bg-transparent"></td>
                                        <td><input type="date" name="fecha_fin[]" class="form-control border-0 bg-transparent"></td>
                                        <td><input type="text" name="evidencia[]" class="form-control border-0 bg-transparent"></td>
                                        <td><input type="text" name="observaciones[]" class="form-control border-0 bg-transparent"></td>
                                    </tr>
                                    <?php endfor; ?>
                                </tbody>
                            </table>
                        </div>
   
                        <h4 class="text-center mb-3 text-success">Firmas</h4>
                        <div class="row mb-3 g-3">
                            <div class="col-md-6">
                                <p class="mb-0">Nombre del Aprendiz: _______________________</p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-0">Firma del Aprendiz: _______________________</p>
                            </div>
                        </div>
                        <div class="row mb-3 g-3">
                            <div class="col-md-6">
                                <p class="mb-0">Nombre del Instructor de Seguimiento: _______________________</p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-0">Firma: _______________________</p>
                            </div>
                        </div>
                        <div class="row mb-3 g-3">
                            <div class="col-md-12">
                                <p class="mb-0">Firma del jefe inmediato (si es del caso): _______________________</p>
                            </div>
                        </div>
   
                        <div class="d-grid mt-4">
                            <button type="submit" class="btn btn-success-custom btn-lg"><i class="fas fa-save me-2"></i>Guardar Bitácora</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
   
    <div id="configuracion" class="py-4" style="display: none;">
        <h2 class="text-center mb-4">Configuración de Cuenta</h2>
        <div class="row justify-content-center">
            <div class="col-md-10">
                <div class="card p-3">
                    <div class="row g-4">
                        <div class="col-md-4">
                            <div class="card bg-light h-100">
                                <div class="card-body">
                                    <h3 class="card-title"><i class="fas fa-cogs me-2"></i>Opciones</h3>
                                    <ul class="nav nav-pills flex-column">
                                        <li class="nav-item">
                                            <a class="nav-link active" href="#" onclick="mostrarSubseccion('editar_perfil')"><i class="fas fa-user-edit me-2"></i>Editar Perfil</a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" href="#" onclick="mostrarSubseccion('cambiar_foto')"><i class="fas fa-camera me-2"></i>Cambiar Foto</a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" href="#" onclick="mostrarSubseccion('cambiar_contrasena')"><i class="fas fa-key me-2"></i>Cambiar Contraseña</a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" href="#" onclick="mostrarSubseccion('preferencias')"><i class="fas fa-sliders-h me-2"></i>Preferencias</a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" href="#" onclick="mostrarSubseccion('ayuda')"><i class="fas fa-question-circle me-2"></i>Ayuda y Guía</a>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="card h-100">
                                <div class="card-body">
                                    <div id="editar_perfil">
                                        <h4 class="card-title text-success"><i class="fas fa-user me-2"></i>Editar Información Personal</h4>
                                        <form action="actualizar_perfil.php" method="POST">
                                            <div class="mb-3">
                                                <label for="nombre" class="form-label">Nombre completo:</label>
                                                <input type="text" name="nombre" id="nombre" class="form-control" value="<?php echo htmlspecialchars($datos_usuario['nombre'].' '.$datos_usuario['apellido']); ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label for="correo" class="form-label">Correo electrónico:</label>
                                                <input type="email" name="correo" id="correo" class="form-control" value="<?php echo htmlspecialchars($datos_usuario['correo']); ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label for="fecha_nacimiento" class="form-label">Fecha de nacimiento:</label>
                                                <input type="date" name="fecha_nacimiento" id="fecha_nacimiento" class="form-control" value="<?php echo htmlspecialchars($datos_usuario['fecha_nacimiento']); ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label for="genero" class="form-label">Género:</label>
                                                <select name="genero" id="genero" class="form-select" required>
                                                    <option value="masculino" <?php echo ($datos_usuario['genero']=='masculino'?'selected':''); ?>>Masculino</option>
                                                    <option value="femenino" <?php echo ($datos_usuario['genero']=='femenino'?'selected':''); ?>>Femenino</option>
                                                    <option value="otro" <?php echo ($datos_usuario['genero']=='otro'?'selected':''); ?>>Otro</option>
                                                </select>
                                            </div>
                                            <div class="d-grid">
                                                <button type="submit" class="btn btn-success-custom"><i class="fas fa-save me-2"></i>Guardar Cambios</button>
                                            </div>
                                        </form>
                                    </div>
   
                                    <div id="cambiar_foto" style="display: none;">
                                        <h4 class="card-title text-success"><i class="fas fa-camera me-2"></i>Cambiar Foto de Perfil</h4>
                                        <form action="subir_foto.php" method="POST" enctype="multipart/form-data">
                                            <div class="text-center mb-3">
                                                <img id="previewFoto"
                                                     src="<?php echo !empty($datos_usuario['foto_perfil']) ? htmlspecialchars($datos_usuario['foto_perfil']) : 'imagenes/perfil_default.png'; ?>"
                                                     alt="Foto actual"
                                                     class="rounded-circle mb-3"
                                                     style="width:120px; height:120px; object-fit: cover;">
                                            </div>
                                            <div class="mb-3">
                                                <input type="file" name="foto" accept="image/*" class="form-control" onchange="previewImagen(event)" required>
                                            </div>
                                            <div class="d-grid">
                                                <button type="submit" class="btn btn-success-custom"><i class="fas fa-upload me-2"></i>Actualizar Foto</button>
                                            </div>
                                        </form>
                                    </div>
   
                                    <div id="cambiar_contrasena" style="display: none;">
                                        <h4 class="card-title text-success"><i class="fas fa-key me-2"></i>Cambiar Contraseña</h4>
                                        <form action="cambiar_contrasena.php" method="POST">
                                            <div class="mb-3">
                                                <label for="contrasena_actual" class="form-label">Contraseña actual:</label>
                                                <input type="password" name="contrasena_actual" id="contrasena_actual" class="form-control" required>
                                            </div>
                                            <div class="mb-3">
                                                <label for="nueva_contrasena" class="form-label">Nueva contraseña:</label>
                                                <input type="password" name="nueva_contrasena" id="nueva_contrasena" class="form-control" required>
                                            </div>
                                            <div class="mb-3">
                                                <label for="confirmar_contrasena" class="form-label">Confirmar nueva contraseña:</label>
                                                <input type="password" name="confirmar_contrasena" id="confirmar_contrasena" class="form-control" required>
                                            </div>
                                            <div class="d-grid">
                                                <button type="submit" class="btn btn-success-custom"><i class="fas fa-lock me-2"></i>Actualizar Contraseña</button>
                                            </div>
                                        </form>
                                    </div>
   
                                    <div id="preferencias" style="display: none;">
                                        <h4 class="card-title text-success"><i class="fas fa-sliders-h me-2"></i>Preferencias de Cuenta</h4>
                                        <p class="text-muted">Puedes personalizar el tema visual, idioma y recibir notificaciones importantes.</p>
                                    </div>
   
                                    <div id="ayuda" style="display: none;">
                                        <h4 class="card-title text-success"><i class="fas fa-question-circle me-2"></i>Centro de Ayuda y Guía</h4>
                                        <p>👤 <strong>Editar perfil:</strong> Actualiza tu información personal como nombre, correo y fecha de nacimiento.</p>
                                        <p>🖼️ <strong>Cambiar foto:</strong> Sube una imagen nueva que se mostrará como tu foto de perfil.</p>
                                        <p>🔑 <strong>Cambiar contraseña:</strong> Refuerza la seguridad de tu cuenta cambiando tu clave periódicamente.</p>
                                        <p>⚙️ <strong>Preferencias:</strong> Personaliza la apariencia y el comportamiento de tu cuenta.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function mostrarSeccion(id) {
        const secciones = ['inicio', 'perfil', 'bitacora', 'configuracion'];
        secciones.forEach(sec => {
            const element = document.getElementById(sec);
            if (element) {
                element.style.display = 'none';
            }
        });
        const activeElement = document.getElementById(id);
        if (activeElement) {
            activeElement.style.display = 'block';
        }


        // Si se muestra la sección de configuración, activa la primera subsección por defecto
        if (id === 'configuracion') {
            mostrarSubseccion('editar_perfil');
        }


        // Cierra el offcanvas después de seleccionar una sección en pantallas pequeñas
        const offcanvas = bootstrap.Offcanvas.getInstance(document.getElementById('sideMenu'));
        if (offcanvas) {
            offcanvas.hide();
        }
    }


    function mostrarSubseccion(id) {
        const subsecciones = ['editar_perfil', 'cambiar_foto', 'cambiar_contrasena', 'preferencias', 'ayuda'];
        subsecciones.forEach(sec => {
            const element = document.getElementById(sec);
            if (element) {
                element.style.display = 'none';
            }
        });
        const activeElement = document.getElementById(id);
        if (activeElement) {
            activeElement.style.display = 'block';
        }


        // Remover la clase 'active' de todos los enlaces y agregarla al seleccionado
        document.querySelectorAll('.nav-link').forEach(link => link.classList.remove('active'));
        document.querySelector(`[onclick="mostrarSubseccion('${id}')"]`).classList.add('active');
    }


    function previewImagen(event) {
        const reader = new FileReader();
        reader.onload = function() {
            document.getElementById('previewFoto').src = reader.result;
        }
        reader.readAsDataURL(event.target.files[0]);
    }


    // Para iniciar con una sección visible al cargar la página
    document.addEventListener('DOMContentLoaded', () => {
        mostrarSeccion('inicio');
    });
</script>
</body>
</html>
