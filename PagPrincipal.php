<?php
date_default_timezone_set('America/El_Salvador');
session_start();
if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit();
}

require_once("FuncionesPrincipales.php");
$db = new AcademicSystem();

$nombreUsuario = $_SESSION['nombre'];
$rolUsuario = $_SESSION['rol']; 

$totalEstudiantes = 0;
$totalDocentes = 0;
$totalGrupos = 0;
$totalCiclos = 0; 

if ($rolUsuario == 'admin' || $rolUsuario == 'docente') {
    $resEst = $db->consultar("SELECT COUNT(*) as total FROM estudiantes");
    $totalEstudiantes = $resEst ? $resEst->fetch_assoc()['total'] : 0;

    $resGrup = $db->consultar("SELECT COUNT(*) as total FROM grupos");
    $totalGrupos = $resGrup ? $resGrup->fetch_assoc()['total'] : 0;
}

if ($rolUsuario == 'admin') {
    $resDoc = $db->consultar("SELECT COUNT(*) as total FROM docentes");
    $totalDocentes = $resDoc ? $resDoc->fetch_assoc()['total'] : 0;

    $resCic = $db->consultar("SELECT COUNT(*) as total FROM ciclos WHERE estado = 'activo'");
    $totalCiclos = $resCic ? $resCic->fetch_assoc()['total'] : 0;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Académico | CE Salarrué</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        /* Se mantienen tus estilos originales intactos */
        :root {
            --principal: #B31E24;
            --principal-dark: #8B161A;
            --acento: #FFD700;
            --bg-sidebar: #0a0a0a;
            --bg-content: #f4f6f9;
            --text-light: #ffffff;
            --text-dark: #2c3e50;
            --text-muted: #6c757d;
            --shadow-sm: 0 2px 4px rgba(0,0,0,0.05);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: var(--bg-content); display: flex; min-height: 100vh; color: var(--text-dark); }
        .sidebar { width: 260px; background-color: var(--bg-sidebar); color: var(--text-light); display: flex; flex-direction: column; position: fixed; height: 100vh; border-right: 3px solid var(--principal); z-index: 100; }
        .logo-area { padding: 30px 20px; text-align: center; border-bottom: 1px solid rgba(255, 255, 255, 0.1); background: linear-gradient(180deg, var(--principal-dark), var(--bg-sidebar)); }
        .logo-area h1 { color: var(--acento); font-size: 1.8rem; font-weight: 800; letter-spacing: 1px; margin-bottom: 5px; }
        .logo-area span { font-size: 0.8rem; color: #aaa; letter-spacing: 2px; }
        .menu { padding: 20px 0; flex-grow: 1; overflow-y: auto; }
        .menu-title { padding: 0 20px; font-size: 0.75rem; color: #888; text-transform: uppercase; letter-spacing: 1.5px; margin-bottom: 10px; margin-top: 15px; }
        .menu a { display: flex; align-items: center; padding: 12px 25px; color: #ccc; text-decoration: none; font-weight: 600; font-size: 0.95rem; transition: all 0.3s ease; gap: 12px; }
        .menu a:hover, .menu a.active { background-color: rgba(179, 30, 36, 0.2); color: var(--text-light); border-left: 4px solid var(--acento); }
        .locked { opacity: 0.4; cursor: not-allowed; pointer-events: none; }
        .badge-lock { font-size: 0.6rem; margin-left: auto; }
        .logout-section { padding: 20px; border-top: 1px solid rgba(255, 255, 255, 0.1); }
        .btn-logout { display: flex; align-items: center; justify-content: center; gap: 10px; background: var(--principal); color: white; text-decoration: none; padding: 12px; border-radius: 8px; font-weight: 700; transition: 0.3s; }
        .btn-logout:hover { background: var(--principal-dark); box-shadow: 0 0 10px rgba(179, 30, 36, 0.5); }
        .content { margin-left: 260px; padding: 30px 40px; width: calc(100% - 260px); }
        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; background: white; padding: 20px 30px; border-radius: 15px; box-shadow: var(--shadow-sm); border-left: 5px solid var(--principal); }
        .top-bar h2 { font-size: 1.8rem; color: var(--principal-dark); }
        .user-pill { display: flex; align-items: center; gap: 10px; background: var(--bg-content); padding: 8px 20px; border-radius: 30px; font-size: 0.9rem; border: 1px solid #ddd; }
        .dot { width: 10px; height: 10px; border-radius: 50%; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 25px; margin-bottom: 40px; }
        .stat-card { background: white; padding: 25px; border-radius: 15px; display: flex; justify-content: space-between; align-items: center; box-shadow: var(--shadow-md); position: relative; overflow: hidden; border-bottom: 4px solid var(--acento); }
        .stat-info h3 { font-size: 2.2rem; color: var(--principal); margin-bottom: 5px; }
        .stat-info p { color: var(--text-muted); font-weight: 600; font-size: 0.9rem; }
        .stat-icon { font-size: 3rem; opacity: 0.2; position: absolute; right: 20px; top: 50%; transform: translateY(-50%); }
        .section-title { font-size: 1.3rem; color: var(--principal-dark); margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .section-title::before { content: ''; display: block; width: 8px; height: 25px; background: var(--acento); border-radius: 4px; }
        .quick-access { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px; }
        .access-item { background: white; padding: 25px; border-radius: 15px; text-decoration: none; color: var(--text-dark); display: flex; align-items: center; gap: 20px; box-shadow: var(--shadow-sm); transition: all 0.3s ease; border: 1px solid #eee; }
        .access-item:hover { transform: translateY(-5px); box-shadow: var(--shadow-md); border-color: var(--principal); }
        .access-icon { background: rgba(179, 30, 36, 0.1); width: 60px; height: 60px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; color: var(--principal); }
        .access-text h4 { font-size: 1.1rem; margin-bottom: 5px; }
        .access-text p { font-size: 0.85rem; color: var(--text-muted); }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="logo-area">
            <h1>CE SALARRUÉ</h1>
            <span>SISTEMA ACADÉMICO</span>
        </div>
        <nav class="menu">
            <a href="PagPrincipal.php" class="active">🏠 Inicio</a>

            <?php if($rolUsuario != 'estudiante'): ?>
                <div class="menu-title">Académico</div>
                <a href="../Clases/estudiantes.php">🎓 Estudiantes</a>
                <a href="../Clases/grupos.php">🏫 Grupos y Horarios</a>
                <a href="../Clases/calificaciones.php">📊 Calificaciones</a>
            <?php endif; ?>

            <?php if($rolUsuario == 'admin'): ?>
                <div class="menu-title">Administración</div>
                <a href="../Clases/ciclos.php">📅 Gestión de Ciclos</a> 
                <a href="../Clases/inscripciones.php">📝 Matricula</a>
                <a href="../Clases/carreras.php">📚 Carreras </a>
                <a href="../Clases/docentes.php">👨‍🏫 Plantilla Docente</a>
                <a href="../Clases/usuarios.php">👥 Usuarios del Sistema</a>
                <a href="../Clases/pagosColegio.php">💳 Pagos Colegiatura</a>
            <?php elseif($rolUsuario == 'estudiante'): ?>
                <div class="menu-title">Administración</div>
                <a href="../Clases/pagos_estudiante.php">💳 Mis Pagos</a>
            <?php endif; ?>

            <div class="menu-title">Ayuda</div>
            <a href="ver_manual.php" target="_blank">📖 Manual de Usuario</a>
        </nav>

        <div class="logout-section">
            <a href="../Principal/login.php" class="btn-logout" onclick="return confirm('¿Deseas cerrar la sesión?')">
                Cerrar Sesión 🚪
            </a>
        </div>
    </aside>

    <main class="content">
        <header class="top-bar">
            <div>
                <h2>Hola, <?= explode(' ', $nombreUsuario)[0] ?> 👋</h2>
                <p style="color: var(--text-muted);">Bienvenido al portal académico del CE Salarrué.</p>
            </div>
            <div class="user-pill">
                <span><strong><?= strtoupper($rolUsuario) ?></strong></span>
                <?php 
                    $colorRol = '#26C6DA'; 
                    if($rolUsuario == 'admin') $colorRol = '#FFD700';
                    if($rolUsuario == 'docente') $colorRol = '#B31E24'; 
                ?>
                <div class="dot" style="background: <?= $colorRol ?>;"></div>
            </div>
        </header>

        <?php if($rolUsuario == 'admin' || $rolUsuario == 'docente'): ?>
        <section class="stats-grid">
            <div class="stat-card">
                <div class="stat-info">
                    <h3><?= $totalEstudiantes ?></h3>
                    <p>Estudiantes Activos</p>
                </div>
                <div class="stat-icon">🎓</div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <h3><?= $totalGrupos ?></h3>
                    <p>Grupos / Salones</p>
                </div>
                <div class="stat-icon">🏫</div>
            </div>

            <?php if($rolUsuario == 'admin'): ?>
            <div class="stat-card">
                <div class="stat-info">
                    <h3><?= $totalDocentes ?></h3>
                    <p>Docentes Registrados</p>
                </div>
                <div class="stat-icon">👨‍🏫</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-info">
                    <h3><?= $totalCiclos ?></h3>
                    <p>Ciclos Abiertos</p>
                </div>
                <div class="stat-icon">📅</div>
            </div>
            <?php endif; ?>
        </section>
        <?php endif; ?>

        <h3 class="section-title">Accesos Rápidos</h3>
        <section class="quick-access">
            
            <?php if($rolUsuario == 'admin'): ?>
                <a href="../Clases/ciclos.php" class="access-item">
                    <div class="access-icon">📅</div>
                    <div class="access-text">
                        <h4>Apertura de Ciclos</h4>
                        <p>Configurar periodos lectivos</p>
                    </div>
                </a>
                <a href="../Clases/inscripciones.php" class="access-item">
                    <div class="access-icon">📝</div>
                    <div class="access-text">
                        <h4>Nueva Inscripción</h4>
                        <p>Matricular estudiante</p>
                    </div>
                </a>
                <a href="../Clases/pagosColegio.php" class="access-item">
                    <div class="access-icon">💰</div>
                    <div class="access-text">
                        <h4>Registrar Pago</h4>
                        <p>Cobro de colegiaturas</p>
                    </div>
                </a>
            <?php endif; ?>

            <?php if($rolUsuario == 'admin' || $rolUsuario == 'docente'): ?>
                <a href="../Clases/calificaciones.php" class="access-item">
                    <div class="access-icon">✏️</div>
                    <div class="access-text">
                        <h4>Ingresar Notas</h4>
                        <p>Gestión de calificaciones</p>
                    </div>
                </a>
            <?php endif; ?>

            <?php if($rolUsuario == 'estudiante'): ?>
                <a href="../Clases/pagos_estudiante.php" class="access-item">
                    <div class="access-icon">💳</div>
                    <div class="access-text">
                        <h4>Mis Pagos</h4>
                        <p>Historial y estado de cuenta</p>
                    </div>
                </a>
            <?php endif; ?>

        </section>
    </main>
</body>
</html>s