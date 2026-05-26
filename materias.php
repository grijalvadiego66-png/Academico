<?php
require_once("../Principal/FuncionesPrincipales.php"); 
include("../Principal/auth.php");

$objetoConexion = new AcademicSystem();

if(isset($_GET['eliminar'])) {
    $objetoConexion->eliminarCampo("materias", "id_materia", $_GET['eliminar']);
    header("Location: materias.php?deleted=1");
    exit();
}

$mEdit = null;
if(isset($_GET['editar'])) {
    $res = $objetoConexion->seleccionarCampo("materias", "id_materia", $_GET['editar']);
    if($res) { $mEdit = $res->fetch_assoc(); }
}

if(isset($_POST['guardarMateria'])) {
    $datos = [
        "nombre_materia" => $_POST['nombre_materia'],
        "nivel"          => $_POST['nivel'],
        "id_carrera"     => $_POST['id_carrera'] 
    ];

    if(!empty($_POST['id_materia'])) {
        $objetoConexion->modificarCampo("materias", $datos, "id_materia", $_POST['id_materia']);
    } else {
        $objetoConexion->insertarDatos("materias", $datos);
    }
    header("Location: materias.php?success=1");
    exit();
}

$queryMat = "SELECT m.*, c.nombre_carrera 
             FROM materias m 
             INNER JOIN carreras c ON m.id_carrera = c.id_carrera 
             ORDER BY c.nombre_carrera, m.nombre_materia";

$listaMaterias = $objetoConexion->consultaLibre($queryMat);
$listaCarreras = $objetoConexion->obtenerTabla("carreras"); 
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Materias | C.E. Salarrué</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=Crimson+Pro:wght@700;900&display=swap');
        :root {
            --salarrué-guinda: #7F0000;
            --salarrué-dorado: #C5A059;
            --bg-gris: #F4F6FB;
            --radius: 12px;
        }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg-gris); margin: 0; }
        .nav-top { background: white; padding: 15px 30px; display: flex; gap: 20px; border-bottom: 2px solid var(--salarrué-dorado); }
        .nav-top a { text-decoration: none; color: var(--salarrué-guinda); font-weight: 800; font-size: 0.8rem; text-transform: uppercase; }
        header { background: var(--salarrué-guinda); padding: 30px 40px; color: white; display: flex; justify-content: space-between; align-items: center; border-bottom: 4px solid var(--salarrué-dorado); }
        .btn-add { background: var(--salarrué-dorado); color: white; border: none; padding: 12px 25px; border-radius: 6px; font-weight: 800; cursor: pointer; text-transform: uppercase; }
        
        #formContainer { background: white; margin: 25px 40px; padding: 30px; border-radius: var(--radius); border-top: 6px solid var(--salarrué-guinda); display: <?= $mEdit ? 'block' : 'none' ?>; box-shadow: 0 10px 25px rgba(0,0,0,0.05); }
        .form-grid { display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 20px; }
        label { display: block; font-weight: 800; font-size: 0.75rem; color: var(--salarrué-guinda); margin-bottom: 8px; text-transform: uppercase; }
        input, select { width: 100%; padding: 12px; border: 1.5px solid #E4E8F0; border-radius: 6px; box-sizing: border-box; }
        
        .grid-materias { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 25px; padding: 40px; }
        .card { background: white; border-radius: var(--radius); border-left: 6px solid var(--salarrué-guinda); padding: 25px; position: relative; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .card h3 { font-family: 'Crimson Pro', serif; font-size: 1.4rem; color: #4A0000; margin: 10px 0; }
        .tag { font-size: 0.7rem; font-weight: 800; text-transform: uppercase; padding: 4px 10px; border-radius: 20px; background: #F4F6FB; color: var(--salarrué-guinda); }
        .btn-acciones { margin-top: 15px; display: flex; gap: 15px; border-top: 1px solid #eee; padding-top: 15px; }
        .btn-acciones a { text-decoration: none; font-size: 0.75rem; font-weight: 800; text-transform: uppercase; }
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
    <h1>Gestión de <span>Materias</span></h1>
    <button class="btn-add" onclick="toggleForm()"><?= $mEdit ? 'Editando...' : '+ Nueva Materia' ?></button>
</header>

<div id="formContainer">
    <form method="POST">
        <input type="hidden" name="id_materia" value="<?= $mEdit['id_materia'] ?? '' ?>">
        <div class="form-grid">
            <div>
                <label>Nombre de la Materia</label>
                <input type="text" name="nombre_materia" required value="<?= $mEdit['nombre_materia'] ?? '' ?>">
            </div>
            <div>
                <label>Nivel / Ciclo</label>
                <input type="text" name="nivel" required value="<?= $mEdit['nivel'] ?? '' ?>">
            </div>
            <div>
                <label>Carrera</label>
                <select name="id_carrera" required>
                    <option value="">Seleccionar...</option>
                    <?php $listaCarreras->data_seek(0); while($car = $listaCarreras->fetch_assoc()): ?>
                        <option value="<?= $car['id_carrera'] ?>" <?= (isset($mEdit) && $mEdit['id_carrera'] == $car['id_carrera']) ? 'selected' : '' ?>>
                            <?= $car['nombre_carrera'] ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>
        <div style="text-align:right; margin-top:20px;">
            <button type="submit" name="guardarMateria" class="btn-add">Guardar Cambios</button>
        </div>
    </form>
</div>

<div class="grid-materias">
    <?php while($m = $listaMaterias->fetch_assoc()): ?>
        <div class="card">
            <span class="tag"><?= $m['nivel'] ?></span>
            <span style="float:right; font-size: 0.7rem; color: var(--salarrué-dorado); font-weight: 800;"><?= $m['nombre_carrera'] ?></span>
            <h3><?= $m['nombre_materia'] ?></h3>
            <div class="btn-acciones">
                <a href="?editar=<?= $m['id_materia'] ?>" style="color: #666;">✏️ Editar</a>
                <a href="?eliminar=<?= $m['id_materia'] ?>" style="color: var(--salarrué-guinda);" onclick="return confirm('¿Borrar materia?')">🗑️ Eliminar</a>
            </div>
        </div>
    <?php endwhile; ?>
</div>

<script>
    function toggleForm() {
        const f = document.getElementById('formContainer');
        f.style.display = (f.style.display === 'none' || f.style.display === '') ? 'block' : 'none';
    }
</script>
</body>
</html>