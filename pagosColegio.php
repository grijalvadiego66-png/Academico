<?php
require_once("../Principal/FuncionesPrincipales.php"); 
include("../Principal/auth.php");

$objetoConexion = new AcademicSystem();
$errorMsg = "";

if(isset($_GET['eliminar'])) {
    $objetoConexion->eliminarCampo("pagos_colegiatura", "id_pago", $_GET['eliminar']);
    header("Location: pagosColegio.php?deleted=1");
    exit();
}

if(isset($_POST['guardarPago'])) {
    $id_pago = $_POST['id_pago'];
    $id_est  = $_POST['id_estudiante'];
    $id_ciclo = $_POST['id_ciclo'];
    $mes     = $_POST['mes_pagado'];
    $monto   = filter_var($_POST['monto'], FILTER_VALIDATE_FLOAT);

    if($monto <= 0) {
        $errorMsg = "Monto inválido. Debe ser mayor a 0.";
    } else {
        $checkQuery = "SELECT id_pago FROM pagos_colegiatura 
                       WHERE id_estudiante = '$id_est' 
                       AND id_ciclo = '$id_ciclo' 
                       AND mes_pagado = '$mes'";
        
        if(!empty($id_pago)) { $checkQuery .= " AND id_pago != '$id_pago'"; }
        
        $existe = $objetoConexion->consultaLibre($checkQuery);

        if($existe && $existe->num_rows > 0) {
            $errorMsg = "Ya existe un registro de pago para $mes en este ciclo.";
        } else {
            $datos = [
                "id_estudiante" => $id_est,
                "id_ciclo"      => $id_ciclo,
                "mes_pagado"    => $mes,
                "monto"         => $monto
            ];

            if(!empty($id_pago)) {
                $objetoConexion->modificarCampo("pagos_colegiatura", $datos, "id_pago", $id_pago);
            } else {
                $objetoConexion->insertarDatos("pagos_colegiatura", $datos);
            }
            header("Location: pagosColegio.php?success=1");
            exit();
        }
    }
}

$pEdit = null;
if(isset($_GET['editar'])) {
    $res = $objetoConexion->seleccionarCampo("pagos_colegiatura", "id_pago", $_GET['editar']);
    if($res) { $pEdit = $res->fetch_assoc(); }
}

$query = "SELECT p.*, e.nombre_estudiante, e.apellido_estudiante, c.nombre_ciclo 
          FROM pagos_colegiatura p
          JOIN estudiantes e ON p.id_estudiante = e.id_estudiante
          JOIN ciclos c ON p.id_ciclo = c.id_ciclo
          ORDER BY p.fecha_registro DESC";

$listaPagos = $objetoConexion->consultaLibre($query);
$listaEstudiantes = $objetoConexion->obtenerTabla("estudiantes");
$listaCiclos = $objetoConexion->obtenerTabla("ciclos");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salarrué SGE | Control de Colegiaturas</title>
    
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=Crimson+Pro:wght@700;900&display=swap');
        
        :root {
            --salarrué-guinda: #7F0000;
            --salarrué-dorado: #C5A059;
            --crema-bg: #FDFDFA;
            --bg: #F4F7FA;
            --border: #E0E6EF;
            --card-shadow: 0 4px 15px rgba(0,0,0,0.03);
            --card-shadow-hover: 0 12px 30px rgba(127,0,0,0.08);
            --radius-md: 10px;
            --transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }

        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); color: #1e293b; margin: 0; line-height: 1.5; }

        .nav-top { background: #fff; padding: 15px 40px; border-bottom: 2px solid var(--border); display: flex; align-items: center; justify-content: flex-start; gap: 20px; box-shadow: var(--card-shadow); }
        .nav-top a { text-decoration: none; color: var(--salarrué-guinda); font-weight: 700; font-size: 0.8rem; text-transform: uppercase; transition: var(--transition); opacity: 0.8; }
        .nav-top a:hover { opacity: 1; border-bottom: 2px solid var(--salarrué-guinda); }

        header { background: var(--salarrué-guinda); padding: 30px 40px; display: flex; align-items: center; justify-content: space-between; border-bottom: 5px solid var(--salarrué-dorado); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        header h1 { color: #fff; font-size: 1.6rem; margin: 0; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; }
        header h1 span { color: var(--salarrué-dorado); }

        .btn-add, .btn-submit, .btn-cancel { padding: 12px 25px; border-radius: var(--radius-md); font-weight: 800; border: none; cursor: pointer; text-transform: uppercase; font-size: 0.8rem; transition: var(--transition); letter-spacing: 0.5px; }
        
        .btn-add { background: var(--salarrué-dorado); color: var(--salarrué-guinda); box-shadow: 0 4px 10px rgba(197, 160, 89, 0.3); }
        .btn-add:hover { background: #fff; transform: translateY(-2px); box-shadow: 0 6px 15px rgba(197, 160, 89, 0.4); }

        .btn-submit { background: var(--salarrué-guinda); color: white; box-shadow: 0 4px 10px rgba(127, 0, 0, 0.2); }
        .btn-submit:hover { background: #5c0000; }
        
        .btn-cancel { background: #f1f5f9; color: #475569; text-decoration: none; }
        .btn-cancel:hover { background: #e2e8f0; }

        .filter-section { padding: 25px 40px 0; display: flex; justify-content: space-between; align-items: center; gap: 20px; }
        .search-box { flex-grow: 1; display: flex; }
        #globalSearch { width: 100%; padding: 12px 20px; border-radius: var(--radius-md); border: 2px solid var(--border); outline: none; font-family: inherit; font-size: 0.9rem; transition: var(--transition); }
        #globalSearch:focus { border-color: var(--salarrué-dorado); box-shadow: 0 0 0 3px rgba(197, 160, 89, 0.1); }

        #formContainer { background: #fff; border-radius: var(--radius-md); border-top: 6px solid var(--salarrué-guinda); box-shadow: 0 10px 40px rgba(0,0,0,0.08); padding: 0 30px; max-height: 0; overflow: hidden; opacity: 0; transition: var(--transition); margin: 0 40px; }
        #formContainer.open { max-height: 600px; opacity: 1; padding: 30px; margin: 30px 40px 0; }
        .form-title { color: var(--salarrué-guinda); font-size: 1.1rem; margin-top: 0; margin-bottom: 25px; font-weight: 800; text-transform: uppercase; }
        
        .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-bottom: 25px; }
        .input-group label { display: block; font-weight: 800; font-size: 0.75rem; color: #64748b; margin-bottom: 7px; text-transform: uppercase; }
        .input-group select, .input-group input { padding: 12px; border: 2px solid var(--border); border-radius: var(--radius-md); font-family: inherit; outline: none; transition: var(--transition); font-size: 0.9rem; width: 100%; box-sizing: border-box; }
        .input-group select:focus, .input-group input:focus { border-color: var(--salarrué-guinda); }

        .select2-container--default .select2-selection--single { height: 48px !important; border: 2px solid var(--border) !important; border-radius: var(--radius-md) !important; display: flex; align-items: center; }
        .select2-container--default .select2-selection--single .select2-selection__rendered { font-weight: 600; font-size: 0.9rem; color: #1e293b; }
        .select2-container--default .select2-selection--single .select2-selection__arrow { top: 12px !important; }
        .select2-dropdown { border-color: var(--border) !important; border-radius: var(--radius-md) !important; box-shadow: 0 5px 15px rgba(0,0,0,0.05) !important; }
        .select2-results__option--highlighted[aria-selected] { background-color: var(--salarrué-guinda) !important; }

        .grid-pagos { display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 30px; padding: 30px 40px 40px; }
        .card-pago { background: #fff; border-radius: var(--radius-md); box-shadow: var(--card-shadow); transition: var(--transition); display: flex; flex-direction: column; border: 1px solid #f0f3f6; position: relative; }
        .card-pago:hover { transform: translateY(-7px); box-shadow: var(--card-shadow-hover); border-color: #fcefd6; }
        .card-pago::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 6px; background: var(--salarrué-dorado); border-radius: 6px 0 0 6px; }

        .info-pago { padding: 25px 25px 15px; }
        .badge-group { display: flex; gap: 8px; margin-bottom: 20px; }
        .badge { font-weight: 800; font-size: 0.7rem; text-transform: uppercase; padding: 5px 12px; border-radius: 20px; letter-spacing: 0.5px; }
        .mes-badge { background: #FFF9E6; color: #B7950B; border: 1px solid #F9E79F; }
        .ciclo-badge { background: #f0f7ff; color: #075985; }

        .estudiante-nombre { font-family: 'Crimson Pro', serif; font-size: 1.4rem; color: #4A0000; margin: 0 0 10px 0; font-weight: 900; }
        .monto-tag { font-size: 1.8rem; font-weight: 900; color: var(--salarrué-guinda); display: block; margin-bottom: 15px; }
        .registro-fecha { font-size: 0.75rem; color: #94a3b8; font-weight: 600; display: flex; align-items: center; gap: 6px; }

        .btn-acciones { background: #FAFBFD; border-top: 1px solid var(--border); display: flex; }
        .btn-acciones a { flex: 1; padding: 15px; text-align: center; text-decoration: none; font-size: 0.75rem; font-weight: 800; transition: var(--transition); text-transform: uppercase; letter-spacing: 0.5px; }
        .btn-edit-item { color: #64748b; border-right: 1px solid var(--border); }
        .btn-edit-item:hover { background: #f1f5f9; color: #1e293b; }
        .btn-delete-item { color: var(--salarrué-guinda); }
        .btn-delete-item:hover { background: #fef2f2; }

        .error-msg, .success-msg, .deleted-msg { padding: 15px 20px; border-radius: var(--radius-md); margin: 25px 40px 0; font-weight: 700; font-size: 0.9rem; border-left: 6px solid; display: flex; align-items: center; gap: 10px; }
        .error-msg { background: #FEE2E2; color: #991B1B; border-color: #EF4444; }
        .success-msg { background: #DCFCE7; color: #166534; border-color: #22C55E; }
        .deleted-msg { background: #fef3c7; color: #92400e; border-color: #f59e0b; }

        .empty-state { grid-column: 1/-1; text-align: center; padding: 80px; background: #fff; border-radius: var(--radius-md); border: 3px dashed var(--border); }
        .empty-state p { color: #94a3b8; font-weight: 700; font-size: 1rem; margin: 0; }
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
    <h1>Control de <span>Colegiaturas</span></h1>
    <button class="btn-add" onclick="toggleForm()">
        <?= $pEdit ? '✏️ Modo Edición' : '+ Registrar Pago' ?>
    </button>
</header>

<main>
    <?php if($errorMsg): ?>
        <div class="error-msg">⚠️ <?= $errorMsg ?></div>
    <?php endif; ?>
    <?php if(isset($_GET['success'])): ?>
        <div class="success-msg">✅ Pago registrado exitosamente en el expediente.</div>
    <?php endif; ?>
    <?php if(isset($_GET['deleted'])): ?>
        <div class="deleted-msg">🗑️ El registro de pago ha sido anulado correctamente.</div>
    <?php endif; ?>

    <div id="formContainer" class="<?= ($pEdit || $errorMsg) ? 'open' : '' ?>">
        <h2 class="form-title"><?= $pEdit ? 'Actualizar Comprobante de Pago' : 'Nuevo Registro de Colegiatura' ?></h2>
        <form method="POST">
            <input type="hidden" name="id_pago" value="<?= $pEdit['id_pago'] ?? '' ?>">
            
            <div class="form-grid">
                <div class="input-group" style="grid-column: 1 / -1;">
                    <label>Búsqueda de Estudiante</label>
                    <select name="id_estudiante" id="selectEstudiante" required style="width:100%;">
                        <option value="">Seleccione o escriba nombre...</option>
                        <?php $listaEstudiantes->data_seek(0); while($est = $listaEstudiantes->fetch_assoc()){ ?>
                            <option value="<?= $est['id_estudiante'] ?>" <?= (isset($pEdit) && $pEdit['id_estudiante'] == $est['id_estudiante']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($est['apellido_estudiante'].", ".$est['nombre_estudiante']) ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="input-group">
                    <label>Ciclo Académico Correspondiente</label>
                    <select name="id_ciclo" required>
                        <option value="">Seleccione Ciclo...</option>
                        <?php $listaCiclos->data_seek(0); while($c = $listaCiclos->fetch_assoc()){ ?>
                            <option value="<?= $c['id_ciclo'] ?>" <?= (isset($pEdit) && $pEdit['id_ciclo'] == $c['id_ciclo']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['nombre_ciclo']) ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="input-group">
                    <label>Monto Recibido ($)</label>
                    <input type="number" step="0.01" min="0.01" name="monto" placeholder="Ej: 35.00" required value="<?= $pEdit['monto'] ?? '' ?>">
                </div>

                <div class="input-group" style="grid-column: 1 / -1;">
                    <label>Mes Cancelado</label>
                    <select name="mes_pagado" required>
                        <option value="">Seleccione Mes...</option>
                        <?php 
                        $meses = ["Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"];
                        foreach($meses as $m): ?>
                            <option value="<?= $m ?>" <?= (isset($pEdit) && $pEdit['mes_pagado'] == $m) ? 'selected' : '' ?>><?= $m ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div style="display:flex; gap: 15px; justify-content: flex-end; margin-top: 30px; border-top: 1px solid #eee; padding-top: 25px;">
                <?php if($pEdit): ?>
                    <a href="pagosColegio.php" class="btn-cancel">CANCELAR</a>
                <?php endif; ?>
                <button type="submit" name="guardarPago" class="btn-submit">
                    <?= $pEdit ? 'GUARDAR CAMBIOS' : 'CONFIRMAR PAGO' ?>
                </button>
            </div>
        </form>
    </div>

    <div class="filter-section">
        <div class="search-box">
            <input type="text" id="globalSearch" placeholder="Buscar por estudiante, mes cancelado o ciclo..." onkeyup="filtrarTarjetas()">
        </div>
    </div>

    <div class="grid-pagos" id="pagosGrid">
        <?php if($listaPagos && $listaPagos->num_rows > 0): ?>
            <?php while($p = $listaPagos->fetch_assoc()){ ?>
                <div class="card-pago" data-search="<?= strtolower($p['nombre_estudiante']." ".$p['apellido_estudiante']." ".$p['mes_pagado']." ".$p['nombre_ciclo']) ?>">
                    <div class="info-pago">
                        <div class="badge-group">
                            <span class="badge mes-badge">🗓️ <?= htmlspecialchars($p['mes_pagado']) ?></span>
                            <span class="badge ciclo-badge">🎓 <?= htmlspecialchars($p['nombre_ciclo']) ?></span>
                        </div>
                        <h3 class="estudiante-nombre"><?= htmlspecialchars($p['nombre_estudiante'] . " " . $p['apellido_estudiante']) ?></h3>
                        <span class="monto-tag">$<?= number_format($p['monto'], 2) ?></span>
                        <div class="registro-fecha">
                            <span>🕒</span> REGISTRO: <?= date("d/m/Y h:i A", strtotime($p['fecha_registro'])) ?>
                        </div>
                    </div>
                    <div class="btn-acciones">
                        <a href="?editar=<?= $p['id_pago'] ?>" class="btn-edit-item">✏️ Editar</a>
                        <a href="?eliminar=<?= $p['id_pago'] ?>" class="btn-delete-item" onclick="return confirm('¿Está seguro de anular este registro de pago de colegiatura?')">🗑️ Anular</a>
                    </div>
                </div>
            <?php } ?>
        <?php else: ?>
            <div class="empty-state">
                <p>No se encontraron registros de pagos. Pulse "+ Registrar Pago" para empezar.</p>
            </div>
        <?php endif; ?>
    </div>
</main>

<script>
    $(document).ready(function() {
        $('#selectEstudiante').select2({
            placeholder: "Escriba o seleccione nombre del estudiante...",
            allowClear: true,
            dropdownParent: $('#formContainer') 
        });
    });

    function toggleForm() {
        $('#formContainer').toggleClass('open');
    }

    function filtrarTarjetas() {
        const val = document.getElementById('globalSearch').value.toLowerCase();
        const grid = document.getElementById('pagosGrid');
        const cards = grid.getElementsByClassName('card-pago');
        let resultados = false;

        for (let card of cards) {
            const content = card.getAttribute('data-search');
            if (content.includes(val)) {
                card.style.display = "flex";
                resultados = true;
            } else {
                card.style.display = "none";
            }
        }
    }
</script>

</body>
</html>