<?php
session_start();
require 'database.php';


// Validar sesión
if (!isset($_SESSION['documento']) || !isset($_SESSION['tipo_documento'])) {
    header("Location: login.php");
    exit();
}


$documento = $_SESSION['documento'];
$tipo_documento = $_SESSION['tipo_documento'];
$nombre = $_SESSION['nombre'] ?? 'Usuario';


$datos_usuario = [];
$saludo = "Bienvenid@";


try {
    // Obtener datos y rol desde la BD (incluyendo foto_perfil)
    $sql = "SELECT nombre, apellido, tipo_documento, numero_documento, genero, fecha_nacimiento, correo, fecha_registro, rol, foto_perfil
            FROM usuarios
            WHERE numero_documento = ? AND tipo_documento = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $documento, $tipo_documento);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $datos_usuario = $resultado->fetch_assoc();
    $stmt->close();


    // Verificar rol
    if (!in_array($datos_usuario['rol'], ['instructor', 'administrador'])) {
        header("Location: login.php");
        exit();
    }
   
    // Saludo según género
    if ($datos_usuario['genero'] === 'masculino') $saludo = "Bienvenido";
    elseif ($datos_usuario['genero'] === 'femenino') $saludo = "Bienvenida";


} catch (Exception $e) {
    error_log("Error de base de datos: " . $e->getMessage());
    $datos_usuario = [
        'nombre' => $nombre,
        'apellido' => '',
        'tipo_documento' => $tipo_documento,
        'numero_documento' => $documento,
        'genero' => '',
        'fecha_nacimiento' => '',
        'correo' => '',
        'fecha_registro' => '',
        'rol' => 'usuario',
        'foto_perfil' => ''
    ];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Instructores ASEM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background-color: #f0f2f5;
            color: #333;
        }


        .navbar {
            border-bottom: 1px solid #e0e0e0;
        }


        .offcanvas {
            border-right: 1px solid #e0e0e0;
        }


        .offcanvas-body {
            padding-top: 2rem;
        }
       
        .nav-pills .nav-link {
            transition: all 0.3s ease;
            color: #495057;
            border-radius: 8px;
            margin-bottom: 0.5rem;
        }


        .nav-pills .nav-link.active {
            background-color: #2e7d32;
            color: white !important;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }


        .nav-pills .nav-link:hover {
            background-color: #e6f4ea;
            color: #2e7d32;
        }


        .welcome-section {
            background: linear-gradient(135deg, #4caf50 0%, #2e7d32 100%);
            color: white;
            border-radius: 20px;
            padding: 3rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            position: relative;
            overflow: hidden;
        }
       
        .welcome-section::before {
            content: '';
            position: absolute;
            top: -50px;
            left: -50px;
            width: 200px;
            height: 200px;
            background-color: rgba(255, 255, 255, 0.1);
            transform: rotate(45deg);
        }


        .stats-card {
            background: #fff;
            border-radius: 15px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            border-left: 5px solid #4caf50;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }


        .stats-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15);
        }


        .stats-card .material-symbols-outlined {
            font-size: 3rem;
            color: #4caf50;
        }


        .dashboard-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }


        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }


        .card-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: #4caf50;
        }
       
        .quick-action-btn {
            border-radius: 25px;
            padding: 0.75rem 2rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
        }


        .perfil-card .list-group-item {
            border: none;
            padding: 1rem;
            background-color: transparent;
        }
       
        .perfil-card .list-group-item:nth-child(even) {
            background-color: #f8f9fa;
        }
       
        .perfil-card .list-group-item strong {
            color: #555;
        }


        .btn-primary-custom {
            background-color: #4caf50;
            border-color: #4caf50;
            color: white;
            transition: all 0.3s ease;
        }


        .btn-primary-custom:hover {
            background-color: #388e3c;
            border-color: #388e3c;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }


        .btn-success {
            background-color: #4caf50;
            border-color: #4caf50;
        }
       
        .btn-success:hover {
            background-color: #388e3c;
            border-color: #388e3c;
        }
       
        .btn-warning {
            background-color: #ff9800;
            border-color: #ff9800;
        }
       
        .btn-warning:hover {
            background-color: #f57c00;
            border-color: #f57c00;
        }
    </style>
</head>
<body>


<header class="navbar navbar-light bg-white shadow-sm sticky-top">
    <div class="container-fluid">
        <a class="navbar-brand d-flex align-items-center" href="#">
            <span class="material-symbols-outlined me-2 text-primary" type="button" data-bs-toggle="offcanvas" data-bs-target="#sideMenu" aria-controls="sideMenu">menu</span>
            <h1 class="h3 mb-0"><?php echo $saludo . ", " . htmlspecialchars($datos_usuario['nombre']); ?> <span class="badge bg-primary ms-2"><?php echo ucfirst($datos_usuario['rol']); ?></span></h1>
        </a>
    </div>
</header>


<div class="offcanvas offcanvas-start bg-light" tabindex="-1" id="sideMenu" aria-labelledby="sideMenuLabel">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="sideMenuLabel">Menú Principal</h5>
        <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
        <ul class="nav flex-column nav-pills">
            <li class="nav-item">
                <a class="nav-link" href="#" onclick="mostrarSeccion('inicio')"><i class="fas fa-home me-2"></i>Inicio</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#" onclick="mostrarSeccion('perfil')"><i class="fas fa-user-circle me-2"></i>Perfil</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#" onclick="mostrarSeccion('fichas')"><i class="fas fa-folder-open me-2"></i>Fichas & Bitácoras</a>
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
                    <h2 class="mb-3">¡Bienvenido a la página principal!</h2>
                    <p class="lead mb-0">Gestiona las fichas, bitácoras y perfil de los aprendices.</p>
                </div>
                <div class="col-md-4 text-center d-none d-md-block">
                    <span class="material-symbols-outlined" style="font-size: 4rem;">dashboard</span>
                </div>
            </div>
        </div>
        <div class="row g-4 mb-4">
            <div class="col-md-3 col-sm-6">
                <div class="stats-card">
                    <span class="material-symbols-outlined text-primary" style="font-size: 2rem;">person</span>
                    <h4 class="mt-2 mb-1">Perfil</h4>
                    <p class="text-muted mb-0">Completo</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stats-card">
                    <span class="material-symbols-outlined text-info" style="font-size: 2rem;">book</span>
                    <h4 class="mt-2 mb-1">Fichas</h4>
                    <p class="text-muted mb-0">5 Asignadas</p>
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
                        <h5 class="card-title">Fichas & Bitácoras</h5>
                        <p class="card-text">Revisa las bitácoras y gestiona las fichas de aprendices</p>
                        <button class="btn btn-success quick-action-btn" onclick="mostrarSeccion('fichas')">Ver Fichas</button>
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
    </div>


    <div id="perfil" style="display:none;">
        <h2 class="text-center mb-4">Perfil del Usuario</h2>
        <div class="row justify-content-center">
            <div class="col-md-10 col-lg-8">
                <div class="card p-4">
                    <div class="row g-4">
                        <div class="col-md-4 text-center">
                            <img src="<?php echo !empty($datos_usuario['foto_perfil']) ? htmlspecialchars($datos_usuario['foto_perfil']) : 'imagenes/perfil_default.png'; ?>" alt="Foto de perfil" class="img-fluid rounded-circle shadow-sm mb-3" style="width:150px; height:150px; object-fit:cover;">
                            <h5 class="card-title"><?php echo htmlspecialchars($datos_usuario['nombre'] . ' ' . $datos_usuario['apellido']); ?></h5>
                            <button class="btn btn-primary-custom mt-2" onclick="mostrarSeccion('configuracion'); mostrarSubseccion('cambiar_foto');">
                                <i class="fas fa-camera me-2"></i>Cambiar Foto
                            </button>
                        </div>
                        <div class="col-md-8">
                            <div class="card h-100 perfil-card">
                                <div class="card-body">
                                    <h4 class="card-title mb-3">Información Personal</h4>
                                    <ul class="list-group list-group-flush">
                                        <li class="list-group-item"><strong><i class="fas fa-user-circle me-2 text-primary"></i>Nombre completo:</strong> <?php echo htmlspecialchars($datos_usuario['nombre'] . ' ' . $datos_usuario['apellido']); ?></li>
                                        <li class="list-group-item"><strong><i class="fas fa-id-card-alt me-2 text-primary"></i>Documento:</strong> <?php echo htmlspecialchars($datos_usuario['tipo_documento'] . ' ' . $datos_usuario['numero_documento']); ?></li>
                                        <li class="list-group-item"><strong><i class="fas fa-venus-mars me-2 text-primary"></i>Género:</strong> <?php echo htmlspecialchars(ucfirst($datos_usuario['genero'])); ?></li>
                                        <li class="list-group-item"><strong><i class="fas fa-birthday-cake me-2 text-primary"></i>Fecha de Nacimiento:</strong> <?php echo htmlspecialchars($datos_usuario['fecha_nacimiento']); ?></li>
                                        <li class="list-group-item"><strong><i class="fas fa-envelope me-2 text-primary"></i>Correo:</strong> <?php echo htmlspecialchars($datos_usuario['correo']); ?></li>
                                        <li class="list-group-item"><strong><i class="fas fa-calendar-check me-2 text-primary"></i>Fecha de Registro:</strong> <?php echo htmlspecialchars($datos_usuario['fecha_registro']); ?></li>
                                        <li class="list-group-item"><strong><i class="fas fa-lock me-2 text-primary"></i>Rol:</strong> <?php echo htmlspecialchars(ucfirst($datos_usuario['rol'])); ?></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <div id="fichas" style="display:none;">
        <h2 class="text-center mb-4">Fichas & Bitácoras</h2>
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card p-4">
                    <p class="text-center text-muted">Seleccione una ficha para ver a los aprendices y sus bitácoras.</p>
                    <?php
                    require 'database.php';
                    $sql_fichas = "SELECT id, codigo_ficha, programa FROM fichas ORDER BY codigo_ficha ASC";
                    $result_fichas = $conn->query($sql_fichas);
                    ?>
                    <form method="POST" action="ficha_dashboard.php" class="text-center mb-4">
                        <div class="input-group mb-3">
                            <label for="ficha" class="input-group-text"><i class="fas fa-folder me-2"></i>Seleccionar ficha:</label>
                            <select name="ficha" id="ficha" class="form-select" required>
                                <option value="">-- Seleccione --</option>
                                <?php while($ficha = $result_fichas->fetch_assoc()): ?>
                                    <option value="<?= $ficha['id']; ?>">
                                        <?= $ficha['codigo_ficha'] . " - " . $ficha['programa']; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                            <button type="submit" class="btn btn-primary-custom">Ingresar</button>
                        </div>
                    </form>
                   
                    <?php if($datos_usuario['rol'] == 'administrador'): ?>
                        <hr>
                        <h4 class="text-center mt-4">Agregar Nueva Ficha</h4>
                        <form method="POST" action="agregar_ficha.php">
                            <div class="mb-3">
                                <label for="codigo_ficha" class="form-label">Código de Ficha:</label>
                                <input type="text" name="codigo_ficha" id="codigo_ficha" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label for="programa" class="form-label">Programa:</label>
                                <input type="text" name="programa" id="programa" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label for="fecha_inicio" class="form-label">Fecha de Inicio:</label>
                                <input type="date" name="fecha_inicio" id="fecha_inicio" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label for="fecha_fin" class="form-label">Fecha de Fin:</label>
                                <input type="date" name="fecha_fin" id="fecha_fin" class="form-control" required>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-success"><i class="fas fa-plus-circle me-2"></i>Guardar Ficha</button>
                            </div>
                        </form>
                    <?php endif; ?>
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
                                                <button type="submit" class="btn btn-success"><i class="fas fa-save me-2"></i>Guardar Cambios</button>
                                            </div>
                                        </form>
                                    </div>
                                    <div id="cambiar_foto" style="display: none;">
                                        <h4 class="card-title text-success"><i class="fas fa-camera me-2"></i>Cambiar Foto de Perfil</h4>
                                        <form action="subir_foto.php" method="POST" enctype="multipart/form-data">
                                            <div class="text-center mb-3">
                                                <img id="previewFoto" src="<?php echo !empty($datos_usuario['foto_perfil']) ? htmlspecialchars($datos_usuario['foto_perfil']) : 'imagenes/perfil_default.png'; ?>" alt="Foto actual" class="rounded-circle mb-3" style="width:120px; height:120px; object-fit: cover;">
                                            </div>
                                            <div class="mb-3">
                                                <input type="file" name="foto" accept="image/*" class="form-control" onchange="previewImagen(event)" required>
                                            </div>
                                            <div class="d-grid">
                                                <button type="submit" class="btn btn-success"><i class="fas fa-upload me-2"></i>Actualizar Foto</button>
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
                                                <button type="submit" class="btn btn-success"><i class="fas fa-lock me-2"></i>Actualizar Contraseña</button>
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
        const secciones = ['inicio', 'perfil', 'fichas', 'configuracion'];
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


        if (id === 'configuracion') {
            mostrarSubseccion('editar_perfil');
        }


        const offcanvas = bootstrap.Offcanvas.getInstance(document.getElementById('sideMenu'));
        if (offcanvas) {
            offcanvas.hide();
        }
       
        document.querySelectorAll('.offcanvas-body .nav-link').forEach(link => link.classList.remove('active'));
        document.querySelector(`.offcanvas-body a[onclick="mostrarSeccion('${id}')"]`).classList.add('active');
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


        document.querySelectorAll('#configuracion .nav-link').forEach(link => link.classList.remove('active'));
        document.querySelector(`[onclick="mostrarSubseccion('${id}')"]`).classList.add('active');
    }


    function previewImagen(event) {
        const reader = new FileReader();
        reader.onload = function() {
            document.getElementById('previewFoto').src = reader.result;
        }
        reader.readAsDataURL(event.target.files[0]);
    }


    document.addEventListener('DOMContentLoaded', () => {
        mostrarSeccion('inicio');
    });
</script>
</body>
</html>
