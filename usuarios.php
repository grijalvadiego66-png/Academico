<?php
require_once("../Principal/FuncionesPrincipales.php"); 
include("../Principal/auth.php");

$objetoConexion = new AcademicSystem();

if(isset($_GET['eliminar'])) {
    $objetoConexion->eliminarCampo("usuarios", "id_usuario", $_GET['eliminar']);
    header("Location: usuarios.php");
    exit();
}

$uEdit = null;
if(isset($_GET['editar'])) {
    $res = $objetoConexion->seleccionarCampo("usuarios", "id_usuario", $_GET['editar']);
    if($res) {
        $uEdit = $res->fetch_assoc();
    }
}

if(isset($_POST['guardarUsuario'])) {
    $datos = [
        "nombre_completo" => $_POST['nombre_completo'],
        "username"        => $_POST['username'],
        "rol"             => $_POST['rol']
    ];

    if(!empty($_POST['password'])) {
        $datos["password_hash"] = password_hash($_POST['password'], PASSWORD_DEFAULT);
    }

    if(!empty($_POST['id_usuario'])) {
        $objetoConexion->modificarCampo("usuarios", $datos, "id_usuario", $_POST['id_usuario']);
    } else {
        if(empty($_POST['password'])) {
            $datos["password_hash"] = password_hash("12345", PASSWORD_DEFAULT);
        }
        $objetoConexion->insertarDatos("usuarios", $datos);
    }
    header("Location: usuarios.php");
    exit();
}

$query = "SELECT * FROM usuarios";
$listaUsuarios = $objetoConexion->consultaLibre($query);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios | C.E. Salarrué</title>
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=Crimson+Pro:wght@700;900&display=swap');

        :root {
            --salarrué-guinda: #7F0000;
            --salarrué-guinda-oscuro: #4A0000;
            --salarrué-dorado: #C5A059;
            --salarrué-crema: #FDFDFA;
            --border: #E4E8F0;
            --radius: 12px;
            --transition: 0.22s cubic-bezier(0.4, 0, 0.2, 1);
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #F4F6FB;
            color: #1A1D2E;
            margin: 0;
        }

        .nav-top {
            background: #fff;
            padding: 0 28px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            height: 55px;
            gap: 15px;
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
        }
        .btn-add:hover { background: var(--salarrué-crema); transform: translateY(-2px); }

        #formContainer {
            background: #fff;
            border-radius: var(--radius);
            border-top: 6px solid var(--salarrué-guinda);
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            padding: 0 28px;
            max-height: 0;
            overflow: hidden;
            opacity: 0;
            transition: all 0.4s ease;
            margin: 0 32px;
        }
        #formContainer.open {
            max-height: 500px;
            opacity: 1;
            padding: 28px;
            margin: 25px 32px;
        }

        .form-grid input, .form-grid select {
            padding: 12px;
            border: 1.5px solid var(--border);
            border-radius: 6px;
            font-family: inherit;
            outline: none;
        }

        .grid-productos {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            padding: 32px;
        }

        .card-user {
            background: #fff;
            border-radius: var(--radius);
            border-left: 6px solid var(--salarrué-guinda);
            box-shadow: 0 4px 6px rgba(0,0,0,0.02);
            transition: var(--transition);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        .card-user:hover { transform: translateY(-4px); box-shadow: 0 10px 20px rgba(0,0,0,0.08); }

        .info-user { padding: 20px; }
        
        .role-badge {
            font-size: 0.65rem;
            font-weight: 800;
            padding: 4px 10px;
            border-radius: 20px;
            text-transform: uppercase;
            display: inline-block;
            margin-bottom: 12px;
        }
        .role-admin { background: #7F000020; color: #7F0000; }
        .role-docente { background: #C5A05920; color: #917239; }
        .role-estudiante { background: #E4E8F0; color: #475569; }

        .info-user h3 {
            font-family: 'Crimson Pro', serif;
            font-size: 1.2rem;
            margin: 0 0 8px 0;
            color: var(--salarrué-guinda-oscuro);
        }

        .info-user p { font-size: 0.85rem; color: #64748b; margin: 4px 0; }

        .btn-acciones { background: #FDFDFA; border-top: 1px solid #EEE; display: flex; }
        .btn-acciones a {
            flex: 1; padding: 12px; text-align: center; text-decoration: none;
            font-size: 0.75rem; font-weight: 800; transition: 0.2s;
        }
        .btn-edit-item { color: #64748b; border-right: 1px solid #EEE; }
        .btn-edit-item:hover { background: #f1f5f9; }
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
    <h1>Gestión de <span>Cuentas</span></h1>
    <button class="btn-add" onclick="toggleForm()">
        <?= $uEdit ? '✏️ Editando...' : '+ Nuevo Usuario' ?>
    </button>
</header>

<main>
    <div id="formContainer" class="<?= $uEdit ? 'open' : '' ?>">
        <h2 style="color: var(--salarrué-guinda); font-size: 1.1rem; margin-bottom: 20px; text-transform: uppercase;">
            <?= $uEdit ? 'Modificar Credenciales' : 'Registrar Nuevo Acceso' ?>
        </h2>
        <form method="POST">
            <input type="hidden" name="id_usuario" value="<?= $uEdit['id_usuario'] ?? '' ?>">
            <div class="form-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                <input type="text" name="nombre_completo" placeholder="Nombre completo del titular" required value="<?= $uEdit['nombre_completo'] ?? '' ?>">
                <input type="text" name="username" placeholder="Nombre de usuario (Login)" required value="<?= $uEdit['username'] ?? '' ?>">
                <input type="password" name="password" placeholder="<?= $uEdit ? 'Nueva contraseña (opcional)' : 'Contraseña' ?>">
                <select name="rol" required>
                    <option value="estudiante" <?= (isset($uEdit) && $uEdit['rol'] == 'estudiante') ? 'selected' : '' ?>>Rol: Estudiante</option>
                    <option value="docente" <?= (isset($uEdit) && $uEdit['rol'] == 'docente') ? 'selected' : '' ?>>Rol: Docente</option>
                    <option value="admin" <?= (isset($uEdit) && $uEdit['rol'] == 'admin') ? 'selected' : '' ?>>Rol: Administrador</option>
                </select>
            </div>
            <div style="display:flex; gap: 10px; justify-content: flex-end; margin-top: 25px;">
                <?php if($uEdit): ?>
                    <a href="usuarios.php" style="text-decoration:none; padding:10px 20px; background:#EEE; border-radius:6px; color:#333; font-weight:bold; font-size:0.8rem;">CANCELAR</a>
                <?php endif; ?>
                <button type="submit" name="guardarUsuario" class="btn-add" style="background: var(--salarrué-guinda); color: white;">
                    <?= $uEdit ? 'ACTUALIZAR CUENTA' : 'CREAR USUARIO' ?>
                </button>
            </div>
        </form>
    </div>

    <div class="grid-productos">
        <?php if($listaUsuarios && $listaUsuarios->num_rows > 0): ?>
            <?php while($user = $listaUsuarios->fetch_assoc()){ ?>
                <div class="card-user">
                    <div class="info-user">
                        <span class="role-badge role-<?= $user['rol'] ?>"><?= $user['rol'] ?></span>
                        <h3><?= htmlspecialchars($user['nombre_completo']) ?></h3>
                        <p><strong>Usuario:</strong> <?= htmlspecialchars($user['username']) ?></p>
                        <p style="font-size: 0.75rem; margin-top: 10px; opacity: 0.7;">
                            Acceso ID: #<?= str_pad($user['id_usuario'], 4, "0", STR_PAD_LEFT) ?>
                        </p>
                    </div>
                    <div class="btn-acciones">
                        <a href="?editar=<?= $user['id_usuario'] ?>" class="btn-edit-item">✏️ EDITAR</a>
                        <a href="?eliminar=<?= $user['id_usuario'] ?>" class="btn-delete-item" onclick="return confirm('¿Eliminar cuenta de acceso?')">🗑️ BORRAR</a>
                    </div>
                </div>
            <?php } ?>
        <?php endif; ?>
    </div>
</main>

<script> function toggleForm() { document.getElementById('formContainer').classList.toggle('open'); } </script>
</body>
</html>