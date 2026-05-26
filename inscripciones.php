<?php
require_once("../Principal/FuncionesPrincipales.php"); 
include("../Principal/auth.php");

$objetoConexion = new AcademicSystem();
$error = ""; 

if(isset($_GET['eliminar'])) {
    $objetoConexion->eliminarCampo("inscripciones", "id_inscripcion", $_GET['eliminar']);
    header("Location: inscripciones.php?deleted=1");
    exit();
}

if (isset($_POST['guardarInscripcion'])) {
    $id_estudiante = $_POST['id_estudiante'];
    $id_grupo      = $_POST['id_grupo'];
    $id_ins        = $_POST['id_inscripcion'];
    $estado        = $_POST['estado'];

    if (!empty($id_estudiante) && !empty($id_grupo)) {
        
        $sqlInfo = "SELECT id_materia, id_ciclo FROM grupos WHERE id_grupo = '$id_grupo'";
        $resInfo = $objetoConexion->consultaLibre($sqlInfo);
        $grupoInfo = $resInfo->fetch_assoc();
        $id_materia = $grupoInfo['id_materia'];
        $id_ciclo_nuevo = $grupoInfo['id_ciclo'];

        $sqlMismoCiclo = "SELECT i.id_inscripcion 
                          FROM inscripciones i
                          JOIN grupos g ON i.id_grupo = g.id_grupo
                          WHERE i.id_estudiante = '$id_estudiante' 
                          AND g.id_materia = '$id_materia' 
                          AND g.id_ciclo = '$id_ciclo_nuevo'";
        
        if (!empty($id_ins)) { $sqlMismoCiclo .= " AND i.id_inscripcion != '$id_ins'"; }
        $resMismoCiclo = $objetoConexion->consultaLibre($sqlMismoCiclo);

        $sqlAprobado = "SELECT c.id_calificacion 
                        FROM calificaciones c
                        JOIN inscripciones i ON c.id_inscripcion = i.id_inscripcion
                        JOIN grupos g ON i.id_grupo = g.id_grupo
                        WHERE i.id_estudiante = '$id_estudiante' 
                        AND g.id_materia = '$id_materia' 
                        AND c.nota_final >= 6.0";
        $resAprobado = $objetoConexion->consultaLibre($sqlAprobado);

        if ($resMismoCiclo && $resMismoCiclo->num_rows > 0) {
            $error = "BLOQUEO: El alumno ya se encuentra inscrito en esta materia en el ciclo actual.";
        } elseif ($resAprobado && $resAprobado->num_rows > 0) {
            $error = "BLOQUEO: El alumno ya aprobó esta materia anteriormente (Nota >= 6.0).";
        } else {
            $datos = ["id_estudiante" => $id_estudiante, "id_grupo" => $id_grupo, "estado" => $estado];
            if (!empty($id_ins)) {
                $objetoConexion->modificarCampo("inscripciones", $datos, "id_inscripcion", $id_ins);
            } else {
                $objetoConexion->insertarDatos("inscripciones", $datos);
            }
            header("Location: inscripciones.php?success=1");
            exit();
        }
    }
}

if (isset($_GET['get_grupos_alumno'])) {
    $id_est = $_GET['get_grupos_alumno'];

    // 1. Materias que el alumno ya aprobó (nota_final >= 6.0) — NUNCA puede repetirlas
    $sqlAprobadas = "SELECT DISTINCT g.id_materia
                     FROM calificaciones c
                     JOIN inscripciones i ON c.id_inscripcion = i.id_inscripcion
                     JOIN grupos g ON i.id_grupo = g.id_grupo
                     WHERE i.id_estudiante = '$id_est'
                     AND c.nota_final >= 6.0";
    $resAprobadas = $objetoConexion->consultaLibre($sqlAprobadas);
    $materiasAprobadas = [];
    while ($row = $resAprobadas->fetch_assoc()) {
        $materiasAprobadas[] = $row['id_materia'];
    }

    // 2. Materias en las que ya está inscrito en el ciclo activo — no duplicar
    $sqlInscritas = "SELECT DISTINCT g.id_materia
                     FROM inscripciones i
                     JOIN grupos g ON i.id_grupo = g.id_grupo
                     JOIN ciclos c ON g.id_ciclo = c.id_ciclo
                     WHERE i.id_estudiante = '$id_est'
                     AND c.estado = 'activo'";
    $resInscritas = $objetoConexion->consultaLibre($sqlInscritas);
    $materiasInscritas = [];
    while ($row = $resInscritas->fetch_assoc()) {
        $materiasInscritas[] = $row['id_materia'];
    }

    // Unir ambas listas y excluirlas del SELECT
    $bloqueadas = array_unique(array_merge($materiasAprobadas, $materiasInscritas));
    $clausulaBloqueadas = "";
    if (!empty($bloqueadas)) {
        $ids = implode(",", array_map('intval', $bloqueadas));
        $clausulaBloqueadas = "AND g.id_materia NOT IN ($ids)";
    }

    $sql = "SELECT g.id_grupo, g.nombre_grupo, m.nombre_materia, c.nombre_ciclo 
            FROM grupos g
            INNER JOIN materias m ON g.id_materia = m.id_materia
            INNER JOIN ciclos c ON g.id_ciclo = c.id_ciclo
            INNER JOIN estudiantes e ON m.id_carrera = e.id_carrera
            WHERE e.id_estudiante = '$id_est'
            AND c.estado = 'activo'
            $clausulaBloqueadas";
    $res = $objetoConexion->consultaLibre($sql);

    $options = "<option value=''>Seleccionar Grupo...</option>";
    $count = 0;
    while ($row = $res->fetch_assoc()) {
        $options .= "<option value='{$row['id_grupo']}'>{$row['nombre_grupo']} - {$row['nombre_materia']} ({$row['nombre_ciclo']})</option>";
        $count++;
    }
    if ($count === 0) {
        $options = "<option value=''>Sin materias disponibles — todas aprobadas o ya inscritas</option>";
    }
    echo $options;
    exit; 
}

$iEdit = null;
if(isset($_GET['editar'])) {
    $res = $objetoConexion->seleccionarCampo("inscripciones", "id_inscripcion", $_GET['editar']);
    if($res) { $iEdit = $res->fetch_assoc(); }
}

$query = "SELECT i.*, e.nombre_estudiante, e.apellido_estudiante, g.nombre_grupo, c.nombre_ciclo, m.nombre_materia
          FROM inscripciones i
          INNER JOIN estudiantes e ON i.id_estudiante = e.id_estudiante
          INNER JOIN grupos g ON i.id_grupo = g.id_grupo
          INNER JOIN materias m ON g.id_materia = m.id_materia
          INNER JOIN ciclos c ON g.id_ciclo = c.id_ciclo
          ORDER BY i.fecha_inscripcion DESC";

$listaInscripciones = $objetoConexion->consultaLibre($query);
$listaEstudiantes   = $objetoConexion->obtenerTabla("estudiantes");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Inscripciones | C.E. Salarrué</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap');
        :root { --guinda: #7F0000; --dorado: #C5A059; --bg: #F4F6FB; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); margin: 0; }
        .nav-top { background: white; padding: 15px 40px; display: flex; gap: 20px; border-bottom: 2px solid var(--dorado); }
        .nav-top a { text-decoration: none; color: var(--guinda); font-weight: 800; font-size: 0.8rem; text-transform: uppercase; }
        header { background: var(--guinda); padding: 30px 40px; color: white; display: flex; justify-content: space-between; align-items: center; }
        .btn-add { background: var(--dorado); color: white; border: none; padding: 12px 25px; border-radius: 6px; font-weight: 800; cursor: pointer; transition: 0.3s; }
        .btn-add:hover { background: #b08d4a; }
        
        #formContainer { background: white; margin: 20px 40px; padding: 30px; border-radius: 12px; display: <?= ($iEdit || $error) ? 'block' : 'none' ?>; border-top: 5px solid var(--guinda); box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; }
        label { display: block; font-weight: 800; font-size: 0.7rem; color: var(--guinda); margin-bottom: 8px; text-transform: uppercase; }
        select, .select2-container { width: 100% !important; }

        .error-box { background: #FEE2E2; color: #991B1B; padding: 15px; border-radius: 8px; margin: 20px 40px; border-left: 5px solid var(--guinda); font-weight: 700; }
        .grid-cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px; padding: 40px; }
        .card { background: white; padding: 25px; border-radius: 12px; border-left: 5px solid var(--guinda); box-shadow: 0 4px 10px rgba(0,0,0,0.05); transition: 0.3s; position: relative; }
        .card:hover { transform: translateY(-5px); }
        .badge { background: #E0F2FE; color: #0369A1; padding: 4px 10px; border-radius: 20px; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; }
    </style>
</head>
<body>

<div class="nav-top">
    <a href="../Principal/PagPrincipal.php">🏠 Inicio</a>
    <a href="estudiantes.php">🎓 Estudiantes</a>
    <a href="Grupos.php">👥 Grupos</a>
    <a href="carreras.php">📚 Carreras</a>
    <a href="Materias.php">📚 Materias</a>
    <a href="Inscripciones.php">📝 Inscripciones</a>
    <a href="calificaciones.php">🗒️ Calificaciones</a>
</div>

<header>
    <h1>Gestión de <span>Matrícula</span></h1>
    <button class="btn-add" onclick="toggleForm()">+ Nueva Inscripción</button>
</header>

<?php if($error): ?>
    <div class="error-box">⚠️ <?= $error ?></div>
<?php endif; ?>

<div id="formContainer">
    <form method="POST">
        <input type="hidden" name="id_inscripcion" value="<?= $iEdit['id_inscripcion'] ?? '' ?>">
        <div class="form-grid">
            <div>
                <label>Estudiante</label>
                <select name="id_estudiante" id="selectEstudiante" onchange="cargarGrupos(this.value)" required>
                    <option value="">Seleccionar Alumno...</option>
                    <?php $listaEstudiantes->data_seek(0); while($e = $listaEstudiantes->fetch_assoc()): ?>
                        <option value="<?= $e['id_estudiante'] ?>" <?= (isset($iEdit) && $iEdit['id_estudiante'] == $e['id_estudiante']) ? 'selected' : '' ?>>
                            <?= $e['apellido_estudiante'].", ".$e['nombre_estudiante'] ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div>
                <label>Grupo / Materia Disponible</label>
                <select name="id_grupo" id="selectGrupo" required>
                    <?php if($iEdit): ?>
                        <option value="<?= $iEdit['id_grupo'] ?>">Mantener Grupo Actual</option>
                    <?php else: ?>
                        <option value="">Seleccione primero al alumno...</option>
                    <?php endif; ?>
                </select>
            </div>
            <div>
                <label>Estado de Matrícula</label>
                <select name="estado">
                    <option value="activo" <?= (isset($iEdit) && $iEdit['estado']=='activo')?'selected':'' ?>>Activo</option>
                    <option value="retirado" <?= (isset($iEdit) && $iEdit['estado']=='retirado')?'selected':'' ?>>Retirado</option>
                </select>
            </div>
        </div>
        <div style="text-align:right; margin-top:20px;">
            <button type="submit" name="guardarInscripcion" class="btn-add">Confirmar Inscripción</button>
        </div>
    </form>
</div>

<div class="grid-cards">
    <?php while($row = $listaInscripciones->fetch_assoc()): ?>
        <div class="card">
            <span class="badge"><?= $row['estado'] ?></span>
            <h3 style="margin: 15px 0 5px; color: var(--guinda);"><?= $row['apellido_estudiante'].", ".$row['nombre_estudiante'] ?></h3>
            <p style="margin:0; font-size: 0.9rem; font-weight: 700;">📚 <?= $row['nombre_materia'] ?></p>
            <p style="font-size: 0.8rem; color: #64748b; margin-top: 5px;"><?= $row['nombre_grupo'] ?> | <span style="color:var(--dorado); font-weight:800;"><?= $row['nombre_ciclo'] ?></span></p>
            <div style="margin-top:15px; padding-top:15px; border-top:1px solid #f1f5f9; display: flex; justify-content: space-between;">
                <a href="?editar=<?= $row['id_inscripcion'] ?>" style="text-decoration:none; color: #64748b; font-weight:800; font-size:0.7rem;">✏️ EDITAR</a>
                <a href="?eliminar=<?= $row['id_inscripcion'] ?>" style="text-decoration:none; color: #ef4444; font-weight:800; font-size:0.7rem;" onclick="return confirm('¿Eliminar matrícula?')">🗑️ BORRAR</a>
            </div>
        </div>
    <?php endwhile; ?>
</div>

<script>
    $(document).ready(function() {
        $('#selectEstudiante').select2({
            placeholder: "Buscar estudiante por nombre...",
            allowClear: true
        });
    });

    function toggleForm() {
        $('#formContainer').slideToggle();
    }

    function cargarGrupos(idEstudiante) {
        if(!idEstudiante) {
            document.getElementById('selectGrupo').innerHTML = "<option value=''>Seleccione primero al alumno...</option>";
            return;
        }
        
        fetch(`inscripciones.php?get_grupos_alumno=${idEstudiante}`)
            .then(response => response.text())
            .then(html => {
                document.getElementById('selectGrupo').innerHTML = html;
            })
            .catch(err => console.error("Error cargando grupos:", err));
    }
</script>

</body>
</html>