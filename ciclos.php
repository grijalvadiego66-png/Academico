<?php
require_once("../Principal/FuncionesPrincipales.php");

$objetoConexion = new AcademicSystem();
$mensaje = "";
$tipo_alerta = "danger";

if (isset($_POST['guardarCiclo'])) {
    $nombre = $_POST['nombre_ciclo'];
    $estado = $_POST['estado'];
    $id_edit = $_POST['id_ciclo'];

    $datos = [
        "nombre_ciclo" => $nombre,
        "estado" => $estado
    ];

    if (!empty($id_edit)) {
        $objetoConexion->modificarCampo("ciclos", $datos, "id_ciclo", $id_edit);
        $mensaje = "Ciclo actualizado correctamente.";
        $tipo_alerta = "success";
    } else {
        $objetoConexion->insertarDatos("ciclos", $datos);
        $mensaje = "Nuevo ciclo aperturado con éxito.";
        $tipo_alerta = "success";
    }
}

if (isset($_GET['eliminar'])) {
    $id_del = $_GET['eliminar'];

    $check = $objetoConexion->consultaLibre("SELECT id_grupo FROM grupos WHERE id_ciclo = $id_del");
    
    if ($check && $check->num_rows > 0) {
        $mensaje = "No se puede eliminar: Este ciclo tiene grupos académicos registrados.";
    } else {
        $objetoConexion->eliminarCampo("ciclos", "id_ciclo", $id_del);
        header("Location: ciclos.php");
        exit();
    }
}

$cEdit = null;
if (isset($_GET['editar'])) {
    $res = $objetoConexion->seleccionarCampo("ciclos", "id_ciclo", $_GET['editar']);
    if ($res && $res->num_rows > 0) { 
        $cEdit = $res->fetch_assoc(); 
    }
}

$listaCiclos = $objetoConexion->obtenerTabla("ciclos");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Ciclos | C.E. Salarrué</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Crimson+Pro:wght@700;900&family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap');

        :root {
            --salarrué-guinda: #7F0000;
            --salarrué-dorado: #C5A059;
            --salarrué-crema: #FDFDFA;
            --danger: #dc3545;
            --success: #28a745;
        }

        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #F8F9FC; margin: 0; color: #333; }

        .nav-top { background: #fff; padding: 15px 30px; border-bottom: 1px solid #E3E6F0; display: flex; gap: 20px; }
        .nav-top a { text-decoration: none; color: var(--salarrué-guinda); font-weight: 800; font-size: 0.75rem; text-transform: uppercase; }

        header { background: var(--salarrué-guinda); padding: 35px 40px; display: flex; justify-content: space-between; align-items: center; border-bottom: 5px solid var(--salarrué-dorado); box-shadow: 0 4px 15px rgba(0,0,0,0.15); }
        header h1 { margin: 0; font-family: 'Crimson Pro', serif; font-size: 1.8rem; color: var(--salarrué-crema); }
        header h1 span { color: var(--salarrué-dorado); }

        .btn-open-form { background: var(--salarrué-dorado); color: var(--salarrué-guinda); border: none; padding: 12px 24px; border-radius: 6px; cursor: pointer; font-weight: 800; text-transform: uppercase; transition: 0.3s; }
        .btn-open-form:hover { background: white; transform: translateY(-2px); }

        .alert { background: white; border-left: 5px solid var(--salarrué-dorado); padding: 15px 30px; margin: 20px 40px; border-radius: 4px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); font-weight: 600; color: #721c24; }

        #formCiclo { display: none; background: white; padding: 30px; margin: 25px 40px; border-radius: 12px; border: 1px solid #E3E6F0; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
        #formCiclo.visible { display: block; animation: fadeIn 0.4s ease; }
        @keyframes fadeIn { from { opacity:0; transform: translateY(-10px); } to { opacity:1; transform: translateY(0); } }

        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; }
        label { display: block; font-weight: 800; font-size: 0.7rem; color: var(--salarrué-guinda); text-transform: uppercase; margin-bottom: 8px; }
        input, select { width: 100%; padding: 12px; border: 2px solid #EDF2F7; border-radius: 8px; font-family: inherit; font-weight: 600; outline: none; box-sizing: border-box; }

        .container { padding: 40px; }
        .ciclos-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 25px; }

        .card-ciclo { background: white; border-radius: 12px; padding: 25px; border: 1px solid #E3E6F0; transition: 0.3s; position: relative; }
        .card-ciclo:hover { transform: translateY(-5px); box-shadow: 0 15px 35px rgba(0,0,0,0.1); }
        
        .badge { float: right; padding: 4px 10px; border-radius: 4px; font-size: 0.65rem; font-weight: 900; text-transform: uppercase; }
        .badge-activo { background: #E8F5E9; color: #2E7D32; }
        .badge-cerrado { background: #F5F5F5; color: #616161; }

        .card-ciclo h3 { margin: 10px 0; color: #1A1A1A; font-family: 'Crimson Pro', serif; font-size: 1.5rem; }
        
        .actions { margin-top: 20px; display: flex; gap: 10px; border-top: 1px solid #F1F3F9; padding-top: 15px; }
        .actions a { flex: 1; text-align: center; text-decoration: none; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; padding: 8px; border-radius: 4px; }
        .btn-edit { background: #F8F9FC; color: #4A5568; }
        .btn-del { color: var(--danger); }
    </style>
</head>
<body>

<div class="nav-top">
    <a href="../Principal/PagPrincipal.php">🏠 Inicio</a>
    <a href="estudiantes.php">🎓 Estudiantes</a>
    <a href="grupos.php">👥 Grupos</a>
    <a href="carreras.php">📚 Carreras</a>
    <a href="materias.php">📚 Materias</a>
    <a href="inscripciones.php">📝 Inscripciones</a>
    <a href="calificaciones.php">🗒️ Calificaciones</a>
    
</div>

<header>
    <h1>Gestión de <span>Ciclos Académicos</span></h1>
    <button class="btn-open-form" onclick="toggleForm()">
        <?= $cEdit ? '✏️ Editando Ciclo' : '+ Aperturar Ciclo' ?>
    </button>
</header>

<?php if($mensaje): ?>
    <div class="alert"> <?= $mensaje ?> </div>
<?php endif; ?>

<main class="container">
    <div id="formCiclo" class="<?= ($cEdit) ? 'visible' : '' ?>">
        <form method="POST">
            <input type="hidden" name="id_ciclo" value="<?= $cEdit['id_ciclo'] ?? '' ?>">
            <div class="form-grid">
                <div>
                    <label>Nombre del Ciclo</label>
                    <input type="text" name="nombre_ciclo" placeholder="Ej: Ciclo 01-2026" value="<?= $cEdit['nombre_ciclo'] ?? '' ?>" required>
                </div>
                <div>
                    <label>Estado del Periodo</label>
                    <select name="estado">
                        <option value="activo" <?= (isset($cEdit) && $cEdit['estado'] == 'activo') ? 'selected' : '' ?>>Activo</option>
                        <option value="cerrado" <?= (isset($cEdit) && $cEdit['estado'] == 'cerrado') ? 'selected' : '' ?>>Cerrado</option>
                    </select>
                </div>
            </div>
            <div style="margin-top: 20px; display: flex; justify-content: flex-end; gap: 10px;">
                <?php if($cEdit): ?> <a href="ciclos.php" style="padding:10px; text-decoration:none; color:gray;">Cancelar</a> <?php endif; ?>
                <button type="submit" name="guardarCiclo" class="btn-open-form" style="background: var(--salarrué-guinda); color: white;">
                    Guardar Cambios
                </button>
            </div>
        </form>
    </div>

    <div class="ciclos-grid">
        <?php 
        if ($listaCiclos && $listaCiclos->num_rows > 0): 
            while($ciclo = $listaCiclos->fetch_assoc()): 
        ?>
            <div class="card-ciclo">
                <span class="badge badge-<?= $ciclo['estado'] ?>"><?= $ciclo['estado'] ?></span>
                <p style="font-size: 0.65rem; color: var(--salarrué-dorado); font-weight: 800; margin: 0;">PERIODO LECTIVO</p>
                <h3><?= htmlspecialchars($ciclo['nombre_ciclo']) ?></h3>
                
                <div class="actions">
                    <a href="?editar=<?= $ciclo['id_ciclo'] ?>" class="btn-edit">Editar</a>
                    <a href="?eliminar=<?= $ciclo['id_ciclo'] ?>" class="btn-del" onclick="return confirm('¿Eliminar este ciclo?')">Eliminar</a>
                </div>
            </div>
        <?php 
            endwhile; 
        else: 
        ?>
            <div style="grid-column: 1/-1; text-align: center; padding: 50px; background: white; border-radius: 12px; border: 2px dashed #ccc;">
                <p style="color: #666; font-weight: 600;">No se encontraron ciclos. Asegúrese de haber creado la tabla en la base de datos.</p>
            </div>
        <?php endif; ?>
    </div>
</main>

<script>
    function toggleForm() {
        const f = document.getElementById('formCiclo');
        f.classList.toggle('visible');
    }
</script>

</body>
</html>