<?php
require_once("../Principal/FuncionesPrincipales.php"); 
include("../Principal/auth.php");

$objetoConexion = new AcademicSystem();

if(isset($_GET['eliminar'])) {
    $objetoConexion->eliminarCampo("docentes", "id_docente", $_GET['eliminar']);
    header("Location: docentes.php");
    exit();
}

$dEdit = null;
if(isset($_GET['editar'])) {
    $res = $objetoConexion->seleccionarCampo("docentes", "id_docente", $_GET['editar']);
    if($res) {
        $dEdit = $res->fetch_assoc();
    }
}

if(isset($_POST['guardarDocente'])) {
    $datos = [
        "nombre_docente"   => $_POST['nombre_docente'],
        "apellido_docente" => $_POST['apellido_docente'],
        "especialidad"     => $_POST['especialidad'],
        "contacto"         => $_POST['contacto'],
        "id_usuario"       => $_POST['id_usuario']
    ];

    if(!empty($_POST['id_docente'])) {
        $objetoConexion->modificarCampo("docentes", $datos, "id_docente", $_POST['id_docente']);
    } else {
        $objetoConexion->insertarDatos("docentes", $datos);
    }
    header("Location: docentes.php");
    exit();
}

$listaDocentes = $objetoConexion->obtenerTabla("docentes");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Docentes | C.E. Salarrué</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=Crimson+Pro:wght@700;900&display=swap');

        :root {
            --salarrué-guinda: #7F0000;
            --salarrué-guinda-oscuro: #4A0000;
            --salarrué-dorado: #C5A059;
            --salarrué-crema: #FDFDFA;
            --bg-gris: #F4F6FB;
            --radius-lg: 14px;
            --transition: 0.22s cubic-bezier(0.4, 0, 0.2, 1);
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--bg-gris);
            color: #1A1D2E;
        }

        .nav-top {
            background: #fff;
            padding: 0 28px;
            border-bottom: 1px solid #E4E8F0;
            display: flex;
            align-items: center;
            height: 55px;
            gap: 15px;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .nav-top a {
            text-decoration: none;
            color: var(--salarrué-guinda);
            font-weight: 700;
            font-size: 0.82rem;
            text-transform: uppercase;
        }

        header {
            background: var(--salarrué-guinda);
            padding: 30px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 5px solid var(--salarrué-dorado);
        }
        header h1 { 
            color: var(--salarrué-crema); 
            font-size: 1.6rem; 
            margin: 0;
            font-weight: 800;
            text-transform: uppercase;
        }
        header h1 span { color: var(--salarrué-dorado); }

        .btn-add {
            background: var(--salarrué-dorado);
            color: var(--salarrué-guinda);
            padding: 10px 22px;
            border-radius: 6px;
            font-weight: 800;
            border: none;
            cursor: pointer;
            text-transform: uppercase;
            transition: var(--transition);
            box-shadow: 0 4px 10px rgba(0,0,0,0.15);
        }
        .btn-add:hover { background: var(--salarrué-crema); transform: translateY(-2px); }

        #formContainer {
            background: #fff;
            border-radius: var(--radius-lg);
            border-top: 8px solid var(--salarrué-guinda);
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            padding: 0 28px;
            max-height: 0;
            overflow: hidden;
            opacity: 0;
            transition: max-height 0.4s ease, opacity 0.3s ease, padding 0.3s ease;
            margin-bottom: 0;
        }
        #formContainer.open {
            max-height: 800px;
            opacity: 1;
            padding: 28px;
            margin: 25px auto;
        }

        .input-group label {
            color: var(--salarrué-guinda);
            font-size: 0.75rem;
            font-weight: 800;
            text-transform: uppercase;
            margin-bottom: 8px;
            display: block;
        }

        .grid-productos {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
            padding: 30px;
        }

        .card-docente {
            background: #fff;
            border-radius: var(--radius-lg);
            border-top: 6px solid var(--salarrué-guinda);
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            transition: var(--transition);
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        .card-docente:hover { transform: translateY(-5px); box-shadow: 0 12px 25px rgba(0,0,0,0.1); }

        .info-docente { padding: 22px; }
        .tag-esp {
            background: #FFF8E1;
            color: #B7950B;
            border: 1px solid #F9E79F;
            padding: 4px 12px;
            border-radius: 20px;
            font-weight: 800;
            font-size: 0.65rem;
            text-transform: uppercase;
            display: inline-block;
        }

        .info-docente h3 {
            font-family: 'Crimson Pro', serif;
            font-size: 1.35rem;
            color: var(--salarrué-guinda-oscuro);
            margin: 15px 0 10px;
        }

        .info-docente p {
            font-size: 0.85rem;
            color: #5D6D7E;
            margin: 6px 0;
        }

        .info-docente p strong { color: var(--salarrué-guinda); }

        .btn-acciones {
            display: flex;
            background: #FDFDFA;
            border-top: 1px solid #EEE;
        }
        .btn-acciones a {
            flex: 1;
            padding: 12px;
            text-align: center;
            text-decoration: none;
            font-size: 0.75rem;
            font-weight: 800;
            transition: 0.2s;
            text-transform: uppercase;
        }
        .btn-edit-item { color: #555; border-right: 1px solid #EEE; }
        .btn-edit-item:hover { background: #EEE; }
        .btn-delete-item { color: var(--salarrué-guinda); }
        .btn-delete-item:hover { background: #fee; }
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
    <h1>Cuerpo <span>Docente</span></h1>
    <button class="btn-add" onclick="toggleForm()">
        <?= $dEdit ? '✏️ Editando...' : '+ Nuevo Docente' ?>
    </button>
</header>

<main>
    <div id="formContainer" class="<?= $dEdit ? 'open' : '' ?>">
        <h2 style="color: var(--salarrué-guinda); text-transform: uppercase; font-size: 1.2rem; margin-bottom: 20px;">
            <?= $dEdit ? 'Actualizar Ficha de Docente' : 'Registrar Nuevo Miembro de Facultad' ?>
        </h2>
        <form method="POST">
            <input type="hidden" name="id_docente" value="<?= $dEdit['id_docente'] ?? '' ?>">
            
            <div class="form-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                <div class="input-group">
                    <label>Nombres</label>
                    <input type="text" name="nombre_docente" placeholder="Nombres del docente" required value="<?= htmlspecialchars($dEdit['nombre_docente'] ?? '') ?>" style="width:100%; padding:10px; border-radius:5px; border:1.5px solid #EEE;">
                </div>
                
                <div class="input-group">
                    <label>Apellidos</label>
                    <input type="text" name="apellido_docente" placeholder="Apellidos del docente" required value="<?= htmlspecialchars($dEdit['apellido_docente'] ?? '') ?>" style="width:100%; padding:10px; border-radius:5px; border:1.5px solid #EEE;">
                </div>
                
                <div class="input-group">
                    <label>Especialidad</label>
                    <input type="text" name="especialidad" placeholder="Ej. Informática, Matemáticas" required value="<?= htmlspecialchars($dEdit['especialidad'] ?? '') ?>" style="width:100%; padding:10px; border-radius:5px; border:1.5px solid #EEE;">
                </div>
                
                <div class="input-group">
                    <label>Contacto / Email</label>
                    <input type="text" name="contacto" placeholder="Correo o teléfono" required value="<?= htmlspecialchars($dEdit['contacto'] ?? '') ?>" style="width:100%; padding:10px; border-radius:5px; border:1.5px solid #EEE;">
                </div>
                
                <div class="input-group">
                    <label>ID Usuario Sistema</label>
                    <input type="number" name="id_usuario" placeholder="ID relacionado" required value="<?= $dEdit['id_usuario'] ?? '' ?>" style="width:100%; padding:10px; border-radius:5px; border:1.5px solid #EEE;">
                </div>
            </div>

            <div style="display:flex; gap: 12px; justify-content: flex-end; margin-top: 30px;">
                <?php if($dEdit): ?>
                    <a href="docentes.php" style="text-decoration:none; padding:10px 20px; background:#EEE; color:#333; border-radius:5px; font-weight:bold; font-size:0.8rem;">CANCELAR</a>
                <?php endif; ?>
                <button type="submit" name="guardarDocente" class="btn-add" style="background: var(--salarrué-guinda); color:white;">
                    <?= $dEdit ? 'GUARDAR CAMBIOS' : 'REGISTRAR DOCENTE' ?>
                </button>
            </div>
        </form>
    </div>

    <div class="grid-productos">
        <?php if($listaDocentes && $listaDocentes->num_rows > 0): ?>
            <?php while($d = $listaDocentes->fetch_assoc()): ?>
                <div class="card-docente">
                    <div class="info-docente">
                        <span class="tag-esp">🎓 <?= htmlspecialchars($d['especialidad']) ?></span>
                        <h3><?= htmlspecialchars($d['nombre_docente'] . " " . $d['apellido_docente']) ?></h3>
                        <p><strong>📧 Contacto:</strong> <?= htmlspecialchars($d['contacto']) ?></p>
                        <p><strong>🆔 Credencial:</strong> #<?= str_pad($d['id_docente'], 4, "0", STR_PAD_LEFT) ?></p>
                        <p><strong>👤 Usuario:</strong> Acceso ID <?= $d['id_usuario'] ?></p>
                    </div>
                    
                    <div class="btn-acciones">
                        <a href="?editar=<?= $d['id_docente'] ?>" class="btn-edit-item">✏️ Editar</a>
                        <a href="?eliminar=<?= $d['id_docente'] ?>" class="btn-delete-item" onclick="return confirm('¿Eliminar registro de <?= htmlspecialchars($d['nombre_docente']) ?>?')">🗑️ Borrar</a>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="grid-column:1/-1; text-align:center; padding:60px; background:white; border-radius:14px; border:2px dashed #E4E8F0;">
                <p style="color:#9CA3AF; font-weight:700;">No hay personal docente registrado.</p>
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