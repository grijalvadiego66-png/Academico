<?php
require_once("../Principal/FuncionesPrincipales.php");
include("../Principal/auth.php");

$objetoConexion = new AcademicSystem();

$errorMsg = "";

/* =====================================================
   ID DEL ESTUDIANTE LOGUEADO
===================================================== */

$id_estudiante_logueado = $_SESSION['id_estudiante'];

/* =====================================================
   ELIMINAR PAGO
===================================================== */

if(isset($_GET['eliminar'])) {

    $idEliminar = $_GET['eliminar'];

    $validar = $objetoConexion->consultaLibre("
        SELECT id_pago
        FROM pagos_colegiatura
        WHERE id_pago = '$idEliminar'
        AND id_estudiante = '$id_estudiante_logueado'
    ");

    if($validar && $validar->num_rows > 0){

        $objetoConexion->eliminarCampo(
            "pagos_colegiatura",
            "id_pago",
            $idEliminar
        );

        header("Location: pagos_estudiante.php?deleted=1");
        exit();
    }
}

/* =====================================================
   GUARDAR PAGO
===================================================== */

if(isset($_POST['guardarPago'])) {

    $id_pago  = $_POST['id_pago'];
    $id_ciclo = $_POST['id_ciclo'];
    $mes      = $_POST['mes_pagado'];

    $monto = filter_var(
        $_POST['monto'],
        FILTER_VALIDATE_FLOAT
    );

    if($monto <= 0){

        $errorMsg = "El monto debe ser mayor a 0.";

    } else {

        $check = "
            SELECT id_pago
            FROM pagos_colegiatura
            WHERE id_estudiante = '$id_estudiante_logueado'
            AND id_ciclo = '$id_ciclo'
            AND mes_pagado = '$mes'
        ";

        if(!empty($id_pago)){
            $check .= " AND id_pago != '$id_pago'";
        }

        $existe = $objetoConexion->consultaLibre($check);

        if($existe && $existe->num_rows > 0){

            $errorMsg = "Ya existe un pago registrado para este mes.";

        } else {

            $datos = [

                "id_estudiante" => $id_estudiante_logueado,
                "id_ciclo"      => $id_ciclo,
                "mes_pagado"    => $mes,
                "monto"         => $monto

            ];

            if(!empty($id_pago)){

                $objetoConexion->modificarCampo(
                    "pagos_colegiatura",
                    $datos,
                    "id_pago",
                    $id_pago
                );

            } else {

                $objetoConexion->insertarDatos(
                    "pagos_colegiatura",
                    $datos
                );
            }

            header("Location: pagos_estudiante.php?success=1");
            exit();
        }
    }
}

/* =====================================================
   EDITAR
===================================================== */

$pEdit = null;

if(isset($_GET['editar'])) {

    $res = $objetoConexion->consultaLibre("
        SELECT *
        FROM pagos_colegiatura
        WHERE id_pago = '".$_GET['editar']."'
        AND id_estudiante = '$id_estudiante_logueado'
    ");

    if($res && $res->num_rows > 0){

        $pEdit = $res->fetch_assoc();
    }
}

/* =====================================================
   DATOS ESTUDIANTE
===================================================== */

$datosEstudiante = $objetoConexion->seleccionarCampo(
    "estudiantes",
    "id_estudiante",
    $id_estudiante_logueado
);

$estudiante = $datosEstudiante->fetch_assoc();

/* =====================================================
   CONSULTAS
===================================================== */

$query = "

SELECT p.*,
       e.nombre_estudiante,
       e.apellido_estudiante,
       c.nombre_ciclo

FROM pagos_colegiatura p

JOIN estudiantes e
ON p.id_estudiante = e.id_estudiante

JOIN ciclos c
ON p.id_ciclo = c.id_ciclo

WHERE p.id_estudiante = '$id_estudiante_logueado'

ORDER BY p.fecha_registro DESC

";

$listaPagos = $objetoConexion->consultaLibre($query);

$listaCiclos = $objetoConexion->obtenerTabla("ciclos");

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Mis Pagos | Salarrué</title>

<style>

@import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap');

:root{
    --guinda:#7F0000;
    --dorado:#C5A059;
    --bg:#F8FAFC;
    --verde:#16a34a;
    --rojo:#dc2626;
}

body{
    font-family:'Plus Jakarta Sans', sans-serif;
    margin:0;
    background:var(--bg);
    color:#1e293b;
}

/* =====================================
   NAVBAR
===================================== */

.nav-top{
    background:white;
    padding:15px 40px;
    display:flex;
    gap:20px;
    border-bottom:2px solid var(--dorado);
}

.nav-top a{
    text-decoration:none;
    color:var(--guinda);
    font-weight:800;
    font-size:0.75rem;
    text-transform:uppercase;
}

/* =====================================
   HEADER
===================================== */

header{
    background:var(--guinda);
    padding:30px 40px;
    color:white;
    display:flex;
    justify-content:space-between;
    align-items:center;
    border-bottom:5px solid var(--dorado);
}

header h1{
    margin:0;
}

/* =====================================
   CONTENIDO
===================================== */

.main-container{
    padding:20px 40px;
}

/* =====================================
   BUSCADOR
===================================== */

.search-box{
    margin-bottom:25px;
}

#searchInput{
    width:100%;
    padding:12px;
    border:2px solid #e2e8f0;
    border-radius:8px;
    font-size:1rem;
    box-sizing:border-box;
}

/* =====================================
   MENSAJES
===================================== */

.msg{
    padding:15px;
    border-radius:8px;
    margin-bottom:20px;
    font-weight:bold;
}

.success{
    background:#dcfce7;
    color:#166534;
}

.error{
    background:#fee2e2;
    color:#991b1b;
}

.deleted{
    background:#fef3c7;
    color:#92400e;
}

/* =====================================
   FORMULARIO
===================================== */

#formContainer{
    background:white;
    padding:30px;
    border-radius:12px;
    margin-bottom:30px;
    box-shadow:0 4px 20px rgba(0,0,0,0.05);
    border-top:5px solid var(--guinda);

    display:<?= ($pEdit || $errorMsg) ? 'block' : 'none' ?>;
}

.form-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:20px;
}

label{
    display:block;
    font-weight:800;
    font-size:0.75rem;
    margin-bottom:5px;
    color:var(--guinda);
}

input,
select{
    width:100%;
    padding:12px;
    border:1px solid #ddd;
    border-radius:8px;
    box-sizing:border-box;
}

.btn-submit{
    background:var(--guinda);
    color:white;
    padding:12px 25px;
    border:none;
    border-radius:8px;
    cursor:pointer;
    font-weight:800;
}

/* =====================================
   CARDS
===================================== */

.cards{
    display:grid;
    grid-template-columns:repeat(auto-fill,minmax(350px,1fr));
    gap:25px;
}

.card{
    background:white;
    border-radius:12px;
    padding:20px;
    box-shadow:0 2px 10px rgba(0,0,0,0.03);
    border-top:5px solid var(--dorado);
    transition:0.3s;
}

.card:hover{
    transform:translateY(-5px);
}

.badge{
    display:inline-block;
    background:#f1f5f9;
    padding:5px 12px;
    border-radius:20px;
    font-size:0.7rem;
    font-weight:800;
}

.student-name{
    margin:10px 0 5px 0;
    font-size:1.2rem;
}

.amount{
    font-size:2rem;
    font-weight:800;
    color:var(--guinda);
}

.actions{
    display:flex;
    gap:10px;
    justify-content:center;
    margin-top:15px;
}

.actions a{
    text-decoration:none;
    font-size:0.75rem;
    font-weight:800;
}

.edit{
    color:#64748b;
}

.delete{
    color:var(--rojo);
}

.toggle-btn{
    background:var(--dorado);
    color:white;
    border:none;
    padding:10px 20px;
    border-radius:8px;
    cursor:pointer;
    font-weight:800;
}

</style>

</head>

<body>

<!-- =====================================
     NAVBAR
===================================== -->

<div class="nav-top">

    <a href="../Principal/PagPrincipal.php">
        🏠 Inicio
    </a>

    <a href="pagos_estudiante.php">
        💳 Mis Pagos
    </a>

</div>

<!-- =====================================
     HEADER
===================================== -->

<header>

    <h1>Control de Colegiaturas</h1>

    <button class="toggle-btn" onclick="toggleForm()">
        + Registrar Pago
    </button>

</header>

<!-- =====================================
     CONTENIDO
===================================== -->

<div class="main-container">

<?php if($errorMsg){ ?>
    <div class="msg error">
        ⚠️ <?= $errorMsg ?>
    </div>
<?php } ?>

<?php if(isset($_GET['success'])){ ?>
    <div class="msg success">
        ✅ Pago registrado correctamente.
    </div>
<?php } ?>

<?php if(isset($_GET['deleted'])){ ?>
    <div class="msg deleted">
        🗑️ Pago eliminado correctamente.
    </div>
<?php } ?>

<!-- =====================================
     BUSCADOR
===================================== -->

<div class="search-box">

    <input type="text"
           id="searchInput"
           placeholder="Buscar por mes o ciclo..."
           onkeyup="filterCards()">

</div>

<!-- =====================================
     FORMULARIO
===================================== -->

<div id="formContainer">

<form method="POST">

<input type="hidden"
       name="id_pago"
       value="<?= $pEdit['id_pago'] ?? '' ?>">

<div class="form-grid">

<div>

<label>Estudiante</label>

<input type="text"
value="<?= $estudiante['nombre_estudiante']." ".$estudiante['apellido_estudiante'] ?>"
disabled>

</div>

<div>

<label>Ciclo Académico</label>

<select name="id_ciclo" required>

<option value="">Seleccione...</option>

<?php

$listaCiclos->data_seek(0);

while($c = $listaCiclos->fetch_assoc()){

?>

<option value="<?= $c['id_ciclo'] ?>"
<?= (isset($pEdit) && $pEdit['id_ciclo'] == $c['id_ciclo']) ? 'selected' : '' ?>>

<?= $c['nombre_ciclo'] ?>

</option>

<?php } ?>

</select>

</div>

<div>

<label>Monto ($)</label>

<input type="number"
step="0.01"
min="0.01"
name="monto"
required
value="<?= $pEdit['monto'] ?? '' ?>">

</div>

<div>

<label>Mes Pagado</label>

<select name="mes_pagado" required>

<option value="">Seleccione...</option>

<?php

$meses = [
"Enero","Febrero","Marzo","Abril",
"Mayo","Junio","Julio","Agosto",
"Septiembre","Octubre","Noviembre","Diciembre"
];

foreach($meses as $m){

?>

<option value="<?= $m ?>"
<?= (isset($pEdit) && $pEdit['mes_pagado'] == $m) ? 'selected' : '' ?>>

<?= $m ?>

</option>

<?php } ?>

</select>

</div>

</div>

<br>

<button type="submit"
        name="guardarPago"
        class="btn-submit">

<?= $pEdit ? 'Guardar Cambios' : 'Registrar Pago' ?>

</button>

</form>

</div>

<!-- =====================================
     CARDS
===================================== -->

<div class="cards" id="cardsContainer">

<?php if($listaPagos && $listaPagos->num_rows > 0){ ?>

<?php while($p = $listaPagos->fetch_assoc()){ ?>

<div class="card"
data-search="<?= strtolower($p['mes_pagado']." ".$p['nombre_ciclo']) ?>">

<span class="badge">
📅 <?= $p['mes_pagado'] ?>
</span>

<h3 class="student-name">
<?= $p['nombre_estudiante']." ".$p['apellido_estudiante'] ?>
</h3>

<p>
🎓 <?= $p['nombre_ciclo'] ?>
</p>

<div class="amount">
$<?= number_format($p['monto'],2) ?>
</div>

<p style="font-size:0.75rem; color:#64748b;">
🕒 <?= date("d/m/Y h:i A", strtotime($p['fecha_registro'])) ?>
</p>

<div class="actions">

<a href="?editar=<?= $p['id_pago'] ?>"
class="edit">

✏️ Editar

</a>

<a href="?eliminar=<?= $p['id_pago'] ?>"
class="delete"
onclick="return confirm('¿Eliminar pago?')">

🗑️ Eliminar

</a>

</div>

</div>

<?php } ?>

<?php } else { ?>

<p>No hay pagos registrados.</p>

<?php } ?>

</div>

</div>

<!-- =====================================
     SCRIPT
===================================== -->

<script>

function toggleForm(){

    let form = document.getElementById('formContainer');

    form.style.display =
        (form.style.display === 'none' || form.style.display === '')
        ? 'block'
        : 'none';
}

function filterCards(){

    let query = document
        .getElementById('searchInput')
        .value
        .toLowerCase();

    let cards = document.getElementsByClassName('card');

    for(let card of cards){

        let content = card.getAttribute('data-search');

        card.style.display =
            content.includes(query)
            ? 'block'
            : 'none';
    }
}

</script>

</body>
</html>