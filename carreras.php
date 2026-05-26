<?php
require_once("../Principal/FuncionesPrincipales.php"); 
include("../Principal/auth.php");

$objetoConexion = new AcademicSystem();

if(isset($_GET['eliminar'])) {
    $objetoConexion->eliminarCampo("carreras", "id_carrera", $_GET['eliminar']);
    header("Location: carreras.php");
    exit();
}

$cEdit = null;
if(isset($_GET['editar'])) {
    $res = $objetoConexion->seleccionarCampo("carreras", "id_carrera", $_GET['editar']);
    if($res) {
        $cEdit = $res->fetch_assoc();
    }
}

if(isset($_POST['guardarCarrera'])) {
    $datos = [
        "nombre_carrera"  => $_POST['nombre_carrera'],
        "duracion_ciclos" => $_POST['duracion_ciclos']
    ];

    if(!empty($_POST['id_carrera'])) {
        $objetoConexion->modificarCampo("carreras", $datos, "id_carrera", $_POST['id_carrera']);
    } else {
        $objetoConexion->insertarDatos("carreras", $datos);
    }
    header("Location: carreras.php");
    exit();
}

$listaCarreras = $objetoConexion->obtenerTabla("carreras");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Oferta Académica | C.E. Salarrué</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=Crimson+Pro:wght@700;900&display=swap');

        :root {
            --salarrué-guinda: #7F0000;
            --salarrué-guinda-oscuro: #4A0000;
            --salarrué-dorado: #C5A059;
            --salarrué-crema: #FDFDFA;
            --text-main: #1A1D2E;
            --text-muted: #64748B;
            --border: #E2E8F0;
            --radius-lg: 16px;
            --transition: 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            --shadow: 0 10px 25px -5px rgba(0,0,0,0.05), 0 8px 10px -6px rgba(0,0,0,0.05);
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #F8FAFC;
            color: var(--text-main);
            margin: 0;
            line-height: 1.6;
        }

        .nav-top {
            background: #fff;
            padding: 0 40px;
            height: 65px;
            display: flex;
            align-items: center;
            gap: 25px;
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .nav-top a {
            text-decoration: none;
            color: var(--text-muted);
            font-weight: 700;
            font-size: 0.82rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: var(--transition);
        }
        .nav-top a:hover { color: var(--salarrué-guinda); }

        header {
            background: var(--salarrué-guinda);
            padding: 40px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 5px solid var(--salarrué-dorado);
            box-shadow: var(--shadow);
        }
        header h1 { 
            color: var(--salarrué-crema); 
            font-size: 1.8rem; 
            margin: 0;
            font-weight: 800;
            text-transform: uppercase;
        }
        header h1 span { color: var(--salarrué-dorado); }

        .btn-add {
            background: var(--salarrué-dorado);
            color: var(--salarrué-guinda-oscuro);
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 800;
            border: none;
            cursor: pointer;
            text-transform: uppercase;
            font-size: 0.85rem;
            box-shadow: 0 4px 0px #A68545;
            transition: var(--transition);
        }
        .btn-add:hover {
            background: var(--salarrué-crema);
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(0,0,0,0.1);
        }

        #formContainer {
            background: #fff;
            border-radius: var(--radius-lg);
            border-top: 6px solid var(--salarrué-guinda);
            box-shadow: var(--shadow);
            margin: 30px 40px;
            padding: 35px;
            display: none;
            animation: slideDown 0.4s ease forwards;
        }
        #formContainer.open { display: block; }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .input-group label {
            color: var(--salarrué-guinda-oscuro);
            font-size: 0.75rem;
            font-weight: 800;
            text-transform: uppercase;
            margin-bottom: 8px;
            display: block;
        }
        .input-group input {
            width: 100%;
            padding: 12px;
            border: 1.5px solid var(--border);
            border-radius: 8px;
            box-sizing: border-box;
            font-family: inherit;
        }

        .grid-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
            gap: 30px;
            padding: 40px;
        }

        .card-carrera {
            background: #fff;
            border-radius: var(--radius-lg);
            border: 1px solid var(--border);
            border-top: 5px solid var(--salarrué-guinda);
            padding: 30px;
            display: flex;
            flex-direction: column;
            transition: var(--transition);
            position: relative;
        }
        .card-carrera:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 25px -5px rgba(0,0,0,0.08);
            border-color: var(--salarrué-dorado);
        }

        .duracion-badge {
            background: #F9F4E8;
            color: #926E2D;
            padding: 6px 14px;
            border-radius: 30px;
            font-weight: 700;
            font-size: 0.75rem;
            display: inline-block;
        }

        .info-carrera h3 {
            font-family: 'Crimson Pro', serif;
            font-size: 1.5rem;
            color: var(--salarrué-guinda-oscuro);
            margin: 20px 0 10px;
            font-weight: 900;
        }

        .btn-acciones {
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid var(--border);
            display: flex;
            gap: 20px;
        }
        .btn-acciones a {
            text-decoration: none;
            font-weight: 800;
            font-size: 0.75rem;
            text-transform: uppercase;
        }
        .btn-edit-item { color: var(--text-muted); }
        .btn-delete-item { color: #DC2626; }
    </style>
</head>
<body>

<nav class="nav-top">
    <a href="../Principal/PagPrincipal.php">🏠 Inicio</a>
    <a href="estudiantes.php">🎓 Estudiantes</a>
    <a href="Grupos.php">👥 Grupos</a>
    <a href="carreras.php">📚 Carreras</a>
    <a href="Materias.php">📚 Materias</a>
    <a href="Inscripciones.php">📝 Inscripciones</a>
    <a href="calificaciones.php">🗒️ Calificaciones</a>
</nav>

<header>
    <h1>Oferta <span>Académica</span></h1>
    <button class="btn-add" onclick="toggleForm()">
        <?= $cEdit ? '✏️ Editando...' : '+ Nueva Carrera' ?>
    </button>
</header>

<main>
    <div id="formContainer" class="<?= $cEdit ? 'open' : '' ?>">
        <h2><?= $cEdit ? 'Editar Especialidad' : 'Registrar Nueva Carrera' ?></h2>
        <form method="POST">
            <input type="hidden" name="id_carrera" value="<?= $cEdit['id_carrera'] ?? '' ?>">
            
            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 25px;">
                <div class="input-group">
                    <label>Nombre de la Carrera / Especialidad</label>
                    <input type="text" name="nombre_carrera" placeholder="Ej. Bachillerato Técnico en Software" required value="<?= $cEdit['nombre_carrera'] ?? '' ?>">
                </div>
                
                <div class="input-group">
                    <label>Duración (Ciclos)</label>
                    <input type="number" name="duracion_ciclos" placeholder="Ej. 6" required value="<?= $cEdit['duracion_ciclos'] ?? '' ?>">
                </div>
            </div>

            <div style="display:flex; gap: 15px; justify-content: flex-end; margin-top: 30px;">
                <?php if($cEdit): ?>
                    <a href="carreras.php" style="text-decoration:none; padding: 12px 25px; color: var(--text-muted); font-weight: bold; font-size: 0.85rem;">CANCELAR</a>
                <?php endif; ?>
                <button type="submit" name="guardarCarrera" class="btn-add" style="background: var(--salarrué-guinda); color: white; box-shadow: 0 4px 0px #4A0000;">
                    <?= $cEdit ? 'ACTUALIZAR REGISTRO' : 'GUARDAR CARRERA' ?>
                </button>
            </div>
        </form>
    </div>

    <div class="grid-container">
        <?php if($listaCarreras && $listaCarreras->num_rows > 0): ?>
            <?php while($c = $listaCarreras->fetch_assoc()){ ?>
                <div class="card-carrera">
                    <div class="info-carrera">
                        <span class="duracion-badge">⏱ <?= htmlspecialchars($c['duracion_ciclos']) ?> CICLOS</span>
                        <h3><?= htmlspecialchars($c['nombre_carrera']) ?></h3>
                        <p style="font-size: 0.75rem; color: var(--text-muted); font-weight: 700; margin-top: 10px; letter-spacing: 1px;">
                            ID SISTEMA: #<?= str_pad($c['id_carrera'], 4, "0", STR_PAD_LEFT) ?>
                        </p>
                    </div>
                    
                    <div class="btn-acciones">
                        <a href="?editar=<?= $c['id_carrera'] ?>" class="btn-edit-item">✏️ EDITAR</a>
                        <a href="?eliminar=<?= $c['id_carrera'] ?>" class="btn-delete-item" onclick="return confirm('¿Seguro que deseas eliminar esta carrera?')">🗑️ BORRAR</a>
                    </div>
                </div>
            <?php } ?>
        <?php else: ?>
            <div style="grid-column: 1 / -1; text-align: center; padding: 100px; background: white; border-radius: var(--radius-lg); border: 2px dashed var(--border);">
                <p style="color: var(--text-muted); font-weight: 700;">No hay ofertas académicas disponibles actualmente.</p>
            </div>
        <?php endif; ?>
    </div>
</main>

<script>
    function toggleForm() {
        const container = document.getElementById('formContainer');
        container.classList.toggle('open');
    }
</script>

</body>
</html>