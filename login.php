<?php
session_start();
require_once("FuncionesPrincipales.php");
$db = new AcademicSystem();

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['btn_ingresar'])) {
    $user = mysqli_real_escape_string($db->getConexion(), trim($_POST['username']));
    $pass = $_POST['password'];
    $sql = "SELECT * FROM usuarios WHERE username = '$user' LIMIT 1";
    $res = $db->consultar($sql);

    if ($res && $res->num_rows > 0) {
        $u = $res->fetch_assoc();

        if (password_verify($pass, $u['password_hash']) || $pass === $u['password_hash']) {
            $_SESSION['id_usuario'] = $u['id_usuario'];
            $_SESSION['nombre']     = $u['nombre_completo'];
            $_SESSION['rol']        = $u['rol'];
            
            $ahora = date('Y-m-d H:i:s');
            
            $db->consultar("UPDATE usuarios SET ultimo_login = '$ahora' WHERE id_usuario = " . $u['id_usuario']);

            header("Location: PagPrincipal.php");
            exit();
        } else {
            $error = "La contraseña es incorrecta.";
        }
    } else {
        $error = "El usuario '$user' no existe.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso | CE Salarrué</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        /* (Conserva aquí todo el CSS de tu login sin modificaciones) */
        :root { 
            --principal: #B31E24;
            --principal-dark: #8B161A;
            --acento: #FFD700;
            --acento-hover: #FFED4A;
            --suave: #26C6DA;
            --oscuro-trans: rgba(20, 0, 0, 0.85);
            --text-light: #f8f9fa;
            --text-dark: #2c3e50;
            --shadow-sm: 0 2px 4px rgba(0,0,0,0.1);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.2);
            --shadow-xl: 0 20px 40px rgba(0,0,0,0.3);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { 
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #000;
            min-height: 100vh; 
            display: flex; 
            align-items: center; 
            justify-content: center;
            position: relative;
        }

        .video-bg { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -3; object-fit: cover; filter: brightness(0.5) contrast(1.1) blur(2px); transform: scale(1.05); transition: transform 0.3s ease; }
        .overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(135deg, rgba(179, 30, 36, 0.7) 0%, rgba(0, 0, 0, 0.85) 100%); z-index: -2; backdrop-filter: blur(2px); }
        .fire-particles { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: radial-gradient(circle at 20% 40%, rgba(255, 215, 0, 0.1) 0%, transparent 70%); opacity: 0.6; z-index: -1; animation: particleFloat 20s ease-in-out infinite; pointer-events: none; }
        
        @keyframes particleFloat { 0%, 100% { transform: translateY(0px) scale(1); opacity: 0.6; } 50% { transform: translateY(-20px) scale(1.02); opacity: 0.8; } }
        @keyframes flameFlicker { 0%, 100% { filter: drop-shadow(0 0 5px rgba(255, 215, 0, 0.3)); } 50% { filter: drop-shadow(0 0 20px rgba(255, 215, 0, 0.6)); } }
        
        .login-card { background: rgba(255, 255, 255, 0.98); padding: 50px 40px; border-radius: 40px; box-shadow: var(--shadow-xl), 0 0 0 2px rgba(255, 215, 0, 0.3); width: 100%; max-width: 420px; border: 1px solid rgba(255, 215, 0, 0.3); backdrop-filter: blur(10px); position: relative; animation: slideIn 0.6s cubic-bezier(0.68, -0.55, 0.265, 1.55); transition: all 0.3s ease; }
        .login-card:hover { transform: translateY(-5px); box-shadow: 0 25px 50px rgba(0,0,0,0.4), 0 0 0 3px rgba(255, 215, 0, 0.4); }
        
        @keyframes slideIn { from { opacity: 0; transform: translateY(50px) scale(0.95); } to { opacity: 1; transform: translateY(0) scale(1); } }
        
        .logo-header { text-align: center; margin-bottom: 40px; position: relative; }
        .logo-header::before { content: ''; display: block; width: 80px; height: 80px; margin: 0 auto 15px auto; background-image: url('Logo.png'); background-size: contain; background-position: center; background-repeat: no-repeat; animation: flameFlicker 2s ease-in-out infinite; }
        .logo-header h1 { color: var(--principal); margin: 0; font-size: 2.5rem; font-weight: 800; letter-spacing: -1px; background: linear-gradient(135deg, var(--principal), var(--acento)); -webkit-background-clip: text; background-clip: text; color: transparent; text-shadow: none; }
        .logo-header span { color: #6c757d; font-weight: 600; font-size: 0.85rem; letter-spacing: 3px; text-transform: uppercase; display: block; margin-top: 8px; position: relative; }
        
        .form-group { margin-bottom: 25px; }
        .form-group label { display: block; margin-bottom: 10px; font-weight: 700; color: var(--principal-dark); font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px; }
        .form-group input { width: 100%; padding: 14px 16px; border: 2px solid #e9ecef; border-radius: 20px; box-sizing: border-box; outline: none; transition: all 0.3s ease; font-family: inherit; font-size: 1rem; background: #f8f9fa; }
        .form-group input:hover { background: #fff; border-color: #dee2e6; }
        .form-group input:focus { border-color: var(--acento); background: #fff; box-shadow: 0 0 0 4px rgba(255, 215, 0, 0.2); }
        
        .btn-submit { width: 100%; padding: 16px; border: none; border-radius: 25px; background: linear-gradient(135deg, var(--principal), var(--principal-dark)); color: white; font-weight: 800; font-size: 1rem; cursor: pointer; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); box-shadow: var(--shadow-lg); letter-spacing: 2px; text-transform: uppercase; position: relative; overflow: hidden; }
        .btn-submit::before { content: ''; position: absolute; top: 50%; left: 50%; width: 0; height: 0; border-radius: 50%; background: rgba(255, 255, 255, 0.3); transform: translate(-50%, -50%); transition: width 0.6s, height 0.6s; }
        .btn-submit:hover::before { width: 300px; height: 300px; }
        .btn-submit:hover { transform: translateY(-3px); box-shadow: var(--shadow-xl); filter: brightness(1.1); }
        .btn-submit:active { transform: translateY(1px); }
        
        .error { color: #fff; background: linear-gradient(135deg, #d32f2f, #b71c1c); padding: 14px; border-radius: 20px; margin-bottom: 25px; font-size: 0.9rem; text-align: center; font-weight: 600; animation: shake 0.4s cubic-bezier(0.36, 0.07, 0.19, 0.97); border-left: 4px solid var(--acento); }
        @keyframes shake { 0%, 100% { transform: translateX(0); } 10%, 30%, 50%, 70%, 90% { transform: translateX(-2px); } 20%, 40%, 60%, 80% { transform: translateX(2px); } }
        
        .footer-link { text-align: center; font-size: 0.85rem; color: #6c757d; margin-top: 30px; padding-top: 20px; border-top: 1px solid #e9ecef; }
        .footer-link a { color: var(--principal); text-decoration: none; font-weight: 800; transition: all 0.3s ease; position: relative; }
        .footer-link a::after { content: ''; position: absolute; bottom: -2px; left: 0; width: 0; height: 2px; background: var(--acento); transition: width 0.3s ease; }
        .footer-link a:hover { color: var(--acento); }
        .footer-link a:hover::after { width: 100%; }
        
        @media (max-width: 480px) {
            .login-card { margin: 20px; padding: 35px 25px; max-width: calc(100% - 40px); }
            .logo-header h1 { font-size: 2rem; }
            .logo-header::before { width: 60px; height: 60px; }
            .btn-submit { padding: 14px; font-size: 0.9rem; }
        }
        
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #f1f1f1; }
        ::-webkit-scrollbar-thumb { background: var(--principal); border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--principal-dark); }
    </style>
</head>
<body>

<img class="video-bg" src="https://images.unsplash.com/photo-1547401569-80b7e2ccf574?q=80&w=1920" alt="Tiger Background">
<div class="overlay"></div>
<div class="fire-particles"></div>

<div class="login-card">
    <div class="logo-header">
        <h1>SALARRUÉ</h1>
        <span>SISTEMA ACADÉMICO</span>
    </div>

    <?php if($error): ?> 
        <div class="error"><?= $error ?></div> 
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Usuario</label>
            <input type="text" name="username" placeholder="Ingrese su usuario" required>
        </div>
        <div class="form-group">
            <label>Contraseña</label>
            <input type="password" name="password" placeholder="••••••••" required>
        </div>
        <button type="submit" name="btn_ingresar" class="btn-submit">ENTRAR AL SISTEMA</button>
    </form>
    
    <div class="footer-link">
        ¿Eres nuevo? <a href="registro.php">Crea una cuenta</a>
    </div>
</div>

</body>
</html>