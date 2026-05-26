<?php
require_once("../Principal/FuncionesPrincipales.php"); 
include("../Principal/auth.php");

$objetoConexion = new AcademicSystem();

if(isset($_GET['eliminar'])) {
    $objetoConexion->eliminarCampo("grupos", "id_grupo", $_GET['eliminar']);
    header("Location: grupos.php");
    exit();
}

$gEdit = null;
$errorMsg = "";

if(isset($_GET['editar'])) {
    $res = $objetoConexion->seleccionarCampo("grupos", "id_grupo", $_GET['editar']);
    if($res) { $gEdit = $res->fetch_assoc(); }
}

if(isset($_POST['guardarGrupo'])) {
    $nombre = $_POST['nombre_grupo'];
    $ciclo  = $_POST['id_ciclo'];
    $id_g   = $_POST['id_grupo'];

    $checkQuery = "SELECT g.id_grupo, c.nombre_ciclo 
                   FROM grupos g
                   INNER JOIN ciclos c ON g.id_ciclo = c.id_ciclo
                   WHERE g.nombre_grupo = '$nombre' AND g.id_ciclo = '$ciclo'";
                   
    if(!empty($id_g)) { $checkQuery .= " AND g.id_grupo != '$id_g'"; }
    
    $existe = $objetoConexion->consultaLibre($checkQuery);

    if($existe && $existe->num_rows > 0) {
        $datosCiclo = $existe->fetch_assoc();
        $nombreDelCiclo = $datosCiclo['nombre_ciclo'];
        
        $errorMsg = "El nombre del grupo '$nombre' ya está registrado en el ciclo '$nombreDelCiclo'. Por favor elige otro nombre o cambia de ciclo.";
    } else {
        $datos = [
            "id_docente"    => $_POST['id_docente'],
            "id_materia"    => $_POST['id_materia'],
            "id_ciclo"      => $_POST['id_ciclo'],
            "nombre_grupo"  => $_POST['nombre_grupo'],
            "salon"         => $_POST['salon'],
            "cupo_maximo"   => $_POST['cupo_maximo'],
            "horario"       => $_POST['horario']
        ];

        if(!empty($id_g)) {
            $objetoConexion->modificarCampo("grupos", $datos, "id_grupo", $id_g);
        } else {
            $objetoConexion->insertarDatos("grupos", $datos);
        }
        header("Location: grupos.php");
        exit();
    }
}

$queryGrupos = "SELECT g.*, d.nombre_docente, d.apellido_docente, m.nombre_materia, c.nombre_ciclo 
                FROM grupos g
                LEFT JOIN docentes d ON g.id_docente = d.id_docente
                LEFT JOIN materias m ON g.id_materia = m.id_materia
                LEFT JOIN ciclos c ON g.id_ciclo = c.id_ciclo";

$listaGrupos = $objetoConexion->consultaLibre($queryGrupos);
$listaDocentes = $objetoConexion->obtenerTabla("docentes");
$listaMaterias = $objetoConexion->obtenerTabla("materias");
$listaCiclos = $objetoConexion->obtenerTabla("ciclos");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Grupos | C.E. Salarrué</title>
    <style>
        /* Reutilizando tus estilos guinda y dorado */
        :root {
            --guinda: #7F0000;
            --dorado: #C5A059;
            --crema: #FDFDFA;
        }
        body { font-family: 'Montserrat', sans-serif; background: #F4F4F4; margin: 0; }
        .nav-top { background: #fff; padding: 15px 30px; border-bottom: 1px solid #ddd; display: flex; gap: 20px; }
        .nav-top a { text-decoration: none; color: var(--guinda); font-weight: 800; font-size: 0.85rem; text-transform: uppercase; }
        header { background: var(--guinda); padding: 35px 30px; display: flex; justify-content: space-between; align-items: center; border-bottom: 5px solid var(--dorado); }
        header h1 { margin: 0; color: var(--crema); text-transform: uppercase; }
        .btn-add { background: var(--dorado); color: var(--guinda); border: none; padding: 12px 25px; border-radius: 4px; cursor: pointer; font-weight: 800; text-transform: uppercase; }
        #formContainer { display: none; background: white; padding: 30px; margin: 25px; border-radius: 8px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); border-top: 8px solid var(--guinda); }
        #formContainer.open { display: block; }
        .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
        .form-grid input, .form-grid select { width: 100%; padding: 12px; border: 2px solid #EEE; border-radius: 4px; }
        .form-grid label { display: block; font-weight: 800; font-size: 0.7rem; color: var(--guinda); margin-bottom: 5px; text-transform: uppercase; }
        .grid-productos { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 25px; padding: 30px; }
        .card { background: var(--guinda); border-radius: 4px; border: 2px solid var(--dorado); overflow: hidden; color: white; padding: 20px; transition: 0.3s; }
        .card:hover { transform: translateY(-5px); }
        .badge-ciclo { background: white; color: var(--guinda); padding: 4px 8px; border-radius: 4px; font-size: 0.7rem; font-weight: 800; }
        .error-alert { background: #FFEBEE; color: #B71C1C; padding: 15px; margin: 25px; border-left: 5px solid red; font-weight: bold; }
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
    <h1>Control de <span>Grupos por Ciclo</span></h1>
    <button class="btn-add" onclick="toggleForm()"><?= $gEdit ? '✏️ Editando...' : '+ Nuevo Grupo' ?></button>
</header>

<main>
    <?php if($errorMsg): ?>
        <div class="error-alert">⚠️ <?= $errorMsg ?></div>
    <?php endif; ?>

    <div id="formContainer" class="<?= ($gEdit || $errorMsg) ? 'open' : '' ?>">
        <form method="POST">
            <input type="hidden" name="id_grupo" value="<?= $gEdit['id_grupo'] ?? '' ?>">
            <div class="form-grid">
                <div>
                    <label>Nombre del Grupo</label>
                    <input type="text" name="nombre_grupo" placeholder="Ej: Grupo A" required value="<?= $gEdit['nombre_grupo'] ?? '' ?>">
                </div>
                <div>
                    <label>Ciclo Académico</label>
                    <select name="id_ciclo" required>
                        <option value="">Seleccionar Ciclo...</option>
                        <?php while($ci = $listaCiclos->fetch_assoc()): ?>
                            <option value="<?= $ci['id_ciclo'] ?>" <?= (isset($gEdit) && $gEdit['id_ciclo'] == $ci['id_ciclo']) ? 'selected' : '' ?>>
                                <?= $ci['nombre_ciclo'] ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div>
                    <label>Docente</label>
                    <select name="id_docente" required>
                        <?php $listaDocentes->data_seek(0); while($d = $listaDocentes->fetch_assoc()): ?>
                            <option value="<?= $d['id_docente'] ?>" <?= (isset($gEdit) && $gEdit['id_docente'] == $d['id_docente']) ? 'selected' : '' ?>>
                                <?= $d['nombre_docente'] ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div>
                    <label>Materia</label>
                    <select name="id_materia" required>
                        <?php $listaMaterias->data_seek(0); while($m = $listaMaterias->fetch_assoc()): ?>
                            <option value="<?= $m['id_materia'] ?>" <?= (isset($gEdit) && $gEdit['id_materia'] == $m['id_materia']) ? 'selected' : '' ?>>
                                <?= $m['nombre_materia'] ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div><label>Salón</label><input type="text" name="salon" required value="<?= $gEdit['salon'] ?? '' ?>"></div>
                <div><label>Cupo</label><input type="number" name="cupo_maximo" required value="<?= $gEdit['cupo_maximo'] ?? '' ?>"></div>
                <div style="grid-column: span 2;"><label>Horario</label><input type="text" name="horario" required value="<?= $gEdit['horario'] ?? '' ?>"></div>
            </div>
            <div style="display:flex; justify-content: flex-end; margin-top: 20px;">
                <button type="submit" name="guardarGrupo" class="btn-add">Guardar Grupo</button>
            </div>
        </form>
    </div>

    <div class="grid-productos">
        <?php if($listaGrupos && $listaGrupos->num_rows > 0): ?>
            <?php while($g = $listaGrupos->fetch_assoc()): ?>
                <div class="card">
                    <span class="badge-ciclo">📅 <?= $g['nombre_ciclo'] ?></span>
                    <h3><?= htmlspecialchars($g['nombre_grupo']) ?></h3>
                    <p><strong>📖 Materia:</strong> <?= $g['nombre_materia'] ?></p>
                    <p><strong>👨‍🏫 Docente:</strong> <?= $g['nombre_docente'] ?></p>
                    <p><strong>📍 Salón:</strong> <?= $g['salon'] ?></p>
                    <div style="margin-top:15px; display:flex; gap:10px;">
                        <a href="?editar=<?= $g['id_grupo'] ?>" style="color:var(--dorado); text-decoration:none; font-weight:bold;">✏️ Editar</a>
                        <a href="?eliminar=<?= $g['id_grupo'] ?>" style="color:#FFCDD2; text-decoration:none; font-weight:bold;" onclick="return confirm('¿Eliminar?')">🗑️ Borrar</a>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>
</main>

<script>
    function toggleForm() { document.getElementById('formContainer').classList.toggle('open'); }
</script>
</body>
</html>