<?php
require_once("../Principal/FuncionesPrincipales.php"); 
include("../Principal/auth.php");

$objetoConexion = new AcademicSystem();
$error = "";

if(isset($_GET['eliminar'])) {
    $objetoConexion->eliminarCampo("calificaciones", "id_calificacion", $_GET['eliminar']);
    header("Location: calificaciones.php?deleted=1");
    exit();
}

if(isset($_POST['guardarNota'])) {
    $n1 = $_POST['nota1']; $n2 = $_POST['nota2']; $n3 = $_POST['nota3'];
    $id_ins = $_POST['id_inscripcion'];

    if($n1 < 0 || $n1 > 10 || $n2 < 0 || $n2 > 10 || $n3 < 0 || $n3 > 10) {
        $error = "¡Error! Las notas deben estar en el rango de 0.0 a 10.0";
    } else {
        $datos = [
            "id_inscripcion" => $id_ins,
            "nota1" => $n1, "nota2" => $n2, "nota3" => $n3
        ];

        if(!empty($_POST['id_calificacion'])) {
            $objetoConexion->modificarCampo("calificaciones", $datos, "id_calificacion", $_POST['id_calificacion']);
        } else {
            $check = $objetoConexion->consultaLibre("SELECT id_calificacion FROM calificaciones WHERE id_inscripcion = '$id_ins'");
            if($check->num_rows == 0) {
                $objetoConexion->insertarDatos("calificaciones", $datos);
            } else { 
                $error = "Este alumno ya tiene notas registradas en esta materia."; 
            }
        }
        
        if(empty($error)) {
            header("Location: calificaciones.php?success=1");
            exit();
        }
    }
}

$cEdit = null;
if(isset($_GET['editar'])) {
    $res = $objetoConexion->seleccionarCampo("calificaciones", "id_calificacion", $_GET['editar']);
    if($res) { $cEdit = $res->fetch_assoc(); }
}

$query = "SELECT c.*, e.nombre_estudiante, e.apellido_estudiante, e.id_estudiante, 
          m.nombre_materia, ci.nombre_ciclo, g.nombre_grupo, g.salon
          FROM calificaciones c
          JOIN inscripciones i ON c.id_inscripcion = i.id_inscripcion
          JOIN estudiantes e ON i.id_estudiante = e.id_estudiante
          JOIN grupos g ON i.id_grupo = g.id_grupo
          JOIN materias m ON g.id_materia = m.id_materia
          JOIN ciclos ci ON g.id_ciclo = ci.id_ciclo
          ORDER BY ci.nombre_ciclo DESC, e.apellido_estudiante ASC";
$listaNotas = $objetoConexion->consultaLibre($query);

$queryIns = "SELECT i.id_inscripcion, e.nombre_estudiante, e.apellido_estudiante, m.nombre_materia
             FROM inscripciones i
             JOIN estudiantes e ON i.id_estudiante = e.id_estudiante
             JOIN grupos g ON i.id_grupo = g.id_grupo
             JOIN materias m ON g.id_materia = m.id_materia
             JOIN ciclos ci ON g.id_ciclo = ci.id_ciclo
             LEFT JOIN calificaciones ca ON i.id_inscripcion = ca.id_inscripcion
             WHERE ci.estado = 'activo' 
             AND (ca.nota_final IS NULL OR ca.nota_final < 6.0)"; 
$listaDisponibles = $objetoConexion->consultaLibre($queryIns);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Control de Notas | C.E. Salarrué</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap');
        :root { --guinda: #7F0000; --dorado: #C5A059; --verde: #16a34a; --rojo: #dc2626; --bg: #F8FAFC; }
        
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); margin: 0; color: #1e293b; }
        
        .nav-top { background: white; padding: 15px 40px; display: flex; gap: 20px; border-bottom: 2px solid var(--dorado); }
        .nav-top a { text-decoration: none; color: var(--guinda); font-weight: 800; font-size: 0.75rem; text-transform: uppercase; }
        
        header { background: var(--guinda); padding: 30px 40px; color: white; display: flex; justify-content: space-between; align-items: center; border-bottom: 5px solid var(--dorado); }
        
        .main-container { padding: 20px 40px; }
        .search-box { margin-bottom: 25px; display: flex; gap: 10px; }
        #searchInput { flex-grow: 1; padding: 12px; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 1rem; }

        #formContainer { 
            background: white; padding: 30px; border-radius: 12px; margin-bottom: 30px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05); border-top: 5px solid var(--guinda);
            display: <?= ($cEdit || $error) ? 'block' : 'none' ?>; 
        }
        .form-grid { display: grid; grid-template-columns: 2fr 1fr 1fr 1fr; gap: 15px; }
        label { display: block; font-weight: 800; font-size: 0.7rem; color: var(--guinda); margin-bottom: 5px; }
        input, select { padding: 10px; border: 1px solid #ddd; border-radius: 6px; width: 100%; box-sizing: border-box; }

        .grid-notas { display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 25px; }
        .card { background: white; border-radius: 12px; padding: 20px; position: relative; box-shadow: 0 2px 10px rgba(0,0,0,0.03); transition: 0.3s; }
        .card:hover { transform: translateY(-5px); }
        
        .status-badge { padding: 4px 10px; border-radius: 20px; font-size: 0.65rem; font-weight: 800; text-transform: uppercase; }
        .aprobado { background: #dcfce7; color: var(--verde); }
        .reprobado { background: #fee2e2; color: var(--rojo); }

        .promedio-circle { 
            background: var(--guinda); color: var(--dorado); width: 55px; height: 55px; 
            border-radius: 50%; display: flex; flex-direction: column; align-items: center; 
            justify-content: center; border: 3px solid var(--dorado); font-weight: 800; font-size: 1.1rem;
        }

        .btn-action { 
            display: block; width: 100%; text-align: center; padding: 10px; margin-top: 15px;
            border-radius: 8px; text-decoration: none; font-weight: 800; font-size: 0.75rem; transition: 0.3s;
        }
        .btn-rep { background: #fef2f2; color: var(--rojo); border: 1px solid var(--rojo); }
        .btn-ins { background: #f0fdf4; color: var(--verde); border: 1px solid var(--verde); }
        .btn-rep:hover { background: var(--rojo); color: white; }
        .btn-ins:hover { background: var(--verde); color: white; }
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
    <h1>Libreta de <span>Notas</span></h1>
    <button class="btn-action" style="background:var(--dorado); color:white; width:auto; padding:10px 20px;" onclick="toggleForm()">+ Nueva Nota</button>
</header>

<div class="main-container">
    <div class="search-box">
        <input type="text" id="searchInput" placeholder="Buscar por nombre de alumno o materia..." onkeyup="filterCards()">
    </div>

    <?php if($error): ?>
        <div style="background:#fee2e2; color:#991b1b; padding:15px; border-radius:8px; margin-bottom:20px; font-weight:bold;">⚠️ <?= $error ?></div>
    <?php endif; ?>

    <div id="formContainer">
        <form method="POST">
            <input type="hidden" name="id_calificacion" value="<?= $cEdit['id_calificacion'] ?? '' ?>">
            <div class="form-grid">
                <div>
                    <label>Inscripción (Estudiante - Materia)</label>
                    <select name="id_inscripcion" required>
                        <option value="">Seleccione...</option>
                        <?php while($ins = $listaDisponibles->fetch_assoc()): ?>
                            <option value="<?= $ins['id_inscripcion'] ?>" <?= (isset($cEdit) && $cEdit['id_inscripcion']==$ins['id_inscripcion'])?'selected':'' ?>>
                                <?= $ins['nombre_estudiante']." ".$ins['apellido_estudiante']." - ".$ins['nombre_materia'] ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div><label>Nota 1</label><input type="number" name="nota1" step="0.1" min="0" max="10" value="<?= $cEdit['nota1'] ?? 0 ?>"></div>
                <div><label>Nota 2</label><input type="number" name="nota2" step="0.1" min="0" max="10" value="<?= $cEdit['nota2'] ?? 0 ?>"></div>
                <div><label>Nota 3</label><input type="number" name="nota3" step="0.1" min="0" max="10" value="<?= $cEdit['nota3'] ?? 0 ?>"></div>
            </div>
            <div style="text-align:right; margin-top:20px;">
                <button type="submit" name="guardarNota" style="background:var(--guinda); color:white; padding:10px 30px; border:none; border-radius:6px; cursor:pointer; font-weight:800;">GUARDAR ACTA</button>
            </div>
        </form>
    </div>

    <div class="grid-notas" id="notasGrid">
        <?php while($n = $listaNotas->fetch_assoc()): 
            $esAprobado = ($n['nota_final'] >= 6.0);
        ?>
            <div class="card" style="border-top: 5px solid <?= $esAprobado ? 'var(--verde)' : 'var(--rojo)' ?>">
                <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                    <span class="status-badge <?= $esAprobado ? 'aprobado' : 'reprobado' ?>">
                        <?= $esAprobado ? 'APROBADO' : 'REPROBADO' ?>
                    </span>
                    <small style="font-weight:800; color:#94a3b8;"><?= $n['nombre_ciclo'] ?></small>
                </div>

                <h3 style="margin:10px 0 5px 0; font-size:1.1rem;"><?= $n['nombre_estudiante']." ".$n['apellido_estudiante'] ?></h3>
                <p style="margin:0; font-size:0.8rem; color:var(--dorado); font-weight:800;">📚 <?= $n['nombre_materia'] ?></p>
                <p style="margin:5px 0; font-size:0.7rem; color:#64748b;">👥 <?= $n['nombre_grupo'] ?> | Salón: <?= $n['salon'] ?></p>

                <div style="display:flex; align-items:center; justify-content:space-between; margin-top:15px; background:#f1f5f9; padding:10px; border-radius:8px;">
                    <div style="font-size:0.75rem;">
                        P1: <b><?= $n['nota1'] ?></b> | P2: <b><?= $n['nota2'] ?></b> | P3: <b><?= $n['nota3'] ?></b>
                    </div>
                    <div class="promedio-circle">
                        <?= number_format($n['nota_final'], 1) ?>
                    </div>
                </div>

                <?php if(!$esAprobado): ?>
                    <a href="Inscripciones.php?id_estudiante=<?= $n['id_estudiante'] ?>&status=reprobado" class="btn-action btn-rep">🔄 VOLVER A CURSAR MATERIA</a>
                <?php else: ?>
                    <a href="Inscripciones.php?id_estudiante=<?= $n['id_estudiante'] ?>&status=aprobado" class="btn-action btn-ins">➕ INSCRIBIR NUEVA MATERIA</a>
                <?php endif; ?>

                <div style="margin-top:10px; text-align:center; display:flex; gap:10px; justify-content:center;">
                    <a href="?editar=<?= $n['id_calificacion'] ?>" style="font-size:0.65rem; color:#64748b; text-decoration:none;">✏️ Editar</a>
                    <a href="?eliminar=<?= $n['id_calificacion'] ?>" style="font-size:0.65rem; color:var(--rojo); text-decoration:none;" onclick="return confirm('¿Eliminar registro?')">🗑️ Eliminar</a>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</div>

<script>
    function toggleForm() {
        const f = document.getElementById('formContainer');
        f.style.display = (f.style.display === 'none' || f.style.display === '') ? 'block' : 'none';
    }

    function filterCards() {
        let query = document.getElementById('searchInput').value.toLowerCase();
        let cards = document.getElementsByClassName('card');
        for(let card of cards) {
            let content = card.innerText.toLowerCase();
            card.style.display = content.includes(query) ? "block" : "none";
        }
    }
</script>

</body>
</html>