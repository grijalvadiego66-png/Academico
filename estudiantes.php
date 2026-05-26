<?php
require_once("../Principal/FuncionesPrincipales.php"); 
include("../Principal/auth.php");

$objetoConexion = new AcademicSystem();

if(isset($_GET['eliminar'])) {
    $objetoConexion->eliminarCampo("estudiantes", "id_estudiante", $_GET['eliminar']);
    header("Location: estudiantes.php");
    exit();
}

$eEdit = null;
if(isset($_GET['editar'])) {
    $res = $objetoConexion->seleccionarCampo("estudiantes", "id_estudiante", $_GET['editar']);
    if($res && $res->num_rows > 0) { 
        $eEdit = $res->fetch_assoc(); 
    }
}

if(isset($_POST['guardarEstudiante'])) {
    $datos = [
        "nombre_estudiante"   => $_POST['nombre_estudiante'],
        "apellido_estudiante" => $_POST['apellido_estudiante'],
        "fecha_nacimiento"    => $_POST['fecha_nacimiento'],
        "contacto"            => $_POST['contacto'],
        "id_carrera"          => $_POST['id_carrera'],
        "id_usuario"          => $_POST['id_usuario']
    ];

    $id_estudiante = $_POST['id_estudiante'];

    if(!empty($id_estudiante)) {
        $objetoConexion->modificarCampo("estudiantes", $datos, "id_estudiante", $id_estudiante);
    } else {
        $objetoConexion->insertarDatos("estudiantes", $datos);
    }
    header("Location: estudiantes.php");
    exit();
}

$queryEst = "SELECT e.*, c.nombre_carrera FROM estudiantes e 
             LEFT JOIN carreras c ON e.id_carrera = c.id_carrera";
$listaEstudiantes = $objetoConexion->consultaLibre($queryEst);
$listaCarreras = $objetoConexion->obtenerTabla("carreras");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estudiantes | C.E. Salarrué</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800&display=swap');

        :root {
            --salarrué-guinda: #7F0000;
            --salarrué-guinda-oscuro: #4A0000;
            --salarrué-dorado: #C5A059;
            --salarrué-crema: #FDFDFA;
            --bg-gris: #F4F4F4;
            --sombra: 0 4px 15px rgba(0,0,0,0.1);
        }

        body { 
            font-family: 'Montserrat', sans-serif; 
            background: var(--bg-gris); 
            margin: 0; 
            color: #1C1C1C;
        }

        .nav-top { 
            background: #fff; 
            padding: 15px 30px; 
            border-bottom: 2px solid var(--salarrué-dorado); 
            display: flex; 
            gap: 20px; 
        }
        .nav-top a { 
            text-decoration: none; 
            color: var(--salarrué-guinda); 
            font-weight: 700; 
            font-size: 0.9rem; 
            text-transform: uppercase;
        }

        header { 
            background: var(--salarrué-guinda); 
            padding: 30px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            color: white;
            box-shadow: var(--sombra);
        }
        header h1 { margin: 0; font-weight: 800; letter-spacing: 1px; text-transform: uppercase; }
        header h1 span { color: var(--salarrué-dorado); }

        .btn-toggle { 
            background: var(--salarrué-dorado); 
            color: var(--salarrué-guinda); 
            border: none; 
            padding: 12px 25px; 
            border-radius: 5px; 
            cursor: pointer; 
            font-weight: 800; 
            text-transform: uppercase;
            transition: 0.3s;
        }
        .btn-toggle:hover { background: var(--salarrué-crema); transform: scale(1.05); }

        #formContainer { 
            background: white; 
            padding: 0; 
            margin: 25px; 
            border-radius: 10px; 
            overflow: hidden;
            box-shadow: var(--sombra);
            border-top: 8px solid var(--salarrué-guinda);
            transition: all 0.4s ease;
        }
        
        .form-header {
            background: var(--bg-gris);
            padding: 15px 25px;
            border-bottom: 1px solid #ddd;
            font-weight: 700;
            color: var(--salarrué-guinda-oscuro);
        }

        form { padding: 25px; }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .form-group { display: flex; flex-direction: column; }
        
        label { 
            font-weight: 700; 
            font-size: 0.8rem; 
            color: var(--salarrué-guinda); 
            text-transform: uppercase; 
            margin-bottom: 5px; 
        }

        input, select { 
            padding: 12px; 
            border: 2px solid #EEE; 
            border-radius: 5px; 
            font-family: inherit;
            outline: none;
            transition: 0.3s;
        }
        input:focus { border-color: var(--salarrué-dorado); }

        .btn-save {
            grid-column: span 2;
            background: var(--salarrué-guinda);
            color: white;
            border: none;
            padding: 15px;
            border-radius: 5px;
            font-weight: 800;
            text-transform: uppercase;
            cursor: pointer;
            margin-top: 10px;
        }
        .btn-save:hover { background: var(--salarrué-guinda-oscuro); }

        .grid-estudiantes { 
            display: grid; 
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); 
            gap: 25px; 
            padding: 25px; 
        }

        .card { 
            background: white; 
            border-radius: 10px; 
            overflow: hidden; 
            box-shadow: var(--sombra);
            border-bottom: 5px solid var(--salarrué-dorado);
            transition: 0.3s;
        }
        .card:hover { transform: translateY(-5px); }

        .card-header {
            background: var(--salarrué-guinda);
            color: white;
            padding: 20px;
        }
        .card-header h3 { margin: 0; font-size: 1.1rem; text-transform: uppercase; }

        .card-body { padding: 20px; }
        .card-body p { margin: 8px 0; font-size: 0.9rem; color: #555; }
        .card-body strong { color: var(--salarrué-guinda); }

        .card-footer {
            background: #F9F9F9;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            border-top: 1px solid #EEE;
        }
        .card-footer a { 
            text-decoration: none; 
            font-weight: 800; 
            font-size: 0.8rem; 
            text-transform: uppercase; 
        }
        .btn-edit { color: var(--salarrué-dorado); }
        .btn-delete { color: #cc0000; }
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
    <h1>Gestión de <span>Estudiantes</span></h1>
    <button class="btn-toggle" onclick="toggleForm()">
        <?= $eEdit ? '✏️ Editando...' : '+ Nuevo Registro' ?>
    </button>
</header>

<main>
    <div id="formContainer" style="display: <?= $eEdit ? 'block' : 'none' ?>;">
        <div class="form-header">Información Académica del Alumno</div>
        <form method="POST">
            <input type="hidden" name="id_estudiante" value="<?= $eEdit['id_estudiante'] ?? '' ?>">
            
            <div class="form-grid">
                <div class="form-group">
                    <label>Nombres</label>
                    <input type="text" name="nombre_estudiante" required placeholder="Ej. Juan Pérez" value="<?= $eEdit['nombre_estudiante'] ?? '' ?>">
                </div>
                
                <div class="form-group">
                    <label>Apellidos</label>
                    <input type="text" name="apellido_estudiante" required placeholder="Ej. Gómez" value="<?= $eEdit['apellido_estudiante'] ?? '' ?>">
                </div>
                
                <div class="form-group">
                    <label>Fecha de Nacimiento</label>
                    <input type="date" name="fecha_nacimiento" required value="<?= $eEdit['fecha_nacimiento'] ?? '' ?>">
                </div>
                
                <div class="form-group">
                    <label>Contacto (Tel/Email)</label>
                    <input type="text" name="contacto" required placeholder="Ej. 7777-0000" value="<?= $eEdit['contacto'] ?? '' ?>">
                </div>
                
                <div class="form-group">
                    <label>Carrera / Especialidad</label>
                    <select name="id_carrera" required>
                        <?php $listaCarreras->data_seek(0); while($car = $listaCarreras->fetch_assoc()): ?>
                            <option value="<?= $car['id_carrera'] ?>" <?= (isset($eEdit) && $eEdit['id_carrera'] == $car['id_carrera']) ? 'selected' : '' ?>>
                                <?= $car['nombre_carrera'] ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>ID Usuario Sistema</label>
                    <input type="number" name="id_usuario" required value="<?= $eEdit['id_usuario'] ?? '1' ?>">
                </div>

                <button type="submit" name="guardarEstudiante" class="btn-save">
                    <?= $eEdit ? 'Actualizar Datos' : 'Registrar Estudiante' ?>
                </button>
            </div>
        </form>
    </div>

    <div class="grid-estudiantes">
        <?php if($listaEstudiantes): while($e = $listaEstudiantes->fetch_assoc()): ?>
            <div class="card">
                <div class="card-header">
                    <h3><?= $e['nombre_estudiante']." ".$e['apellido_estudiante'] ?></h3>
                </div>
                <div class="card-body">
                    <p><strong>📍 Carrera:</strong> <?= $e['nombre_carrera'] ?></p>
                    <p><strong>📞 Contacto:</strong> <?= $e['contacto'] ?></p>
                    <p><strong>🎂 Nacimiento:</strong> <?= date("d/m/Y", strtotime($e['fecha_nacimiento'])) ?></p>
                </div>
                <div class="card-footer">
                    <a href="?editar=<?= $e['id_estudiante'] ?>" class="btn-edit">✏️ Editar</a>
                    <a href="?eliminar=<?= $e['id_estudiante'] ?>" class="btn-delete" onclick="return confirm('¿Seguro que desea eliminar este alumno?')">🗑️ Eliminar</a>
                </div>
            </div>
        <?php endwhile; endif; ?>
    </div>
</main>

<script>
    function toggleForm() {
        const f = document.getElementById('formContainer');
        if (f.style.display === 'none') {
            f.style.display = 'block';
            f.scrollIntoView({ behavior: 'smooth' });
        } else {
            f.style.display = 'none';
        }
    }
</script>
</body>
</html>