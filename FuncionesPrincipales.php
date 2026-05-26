<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

class AcademicSystem {
    private $host = "localhost";
    private $usuario = "root";
    private $password = "90809080";
    private $bd = "ce_nextgen_dev_school";
    private $conexion;

    public function __construct() {
        $this->conexion = new mysqli($this->host, $this->usuario, $this->password, $this->bd);
     
        if ($this->conexion->connect_error) {
            die("Error de conexión a la base de datos: " . $this->conexion->connect_error);
        }
        
        $this->conexion->set_charset("utf8mb4");
    }

    public function consultar($sql) {
        return $this->conexion->query($sql);
    }

    public function obtenerUltimoId() {
        return $this->conexion->insert_id;
    }

    public function obtenerTabla($tabla) {
        $tabla = $this->conexion->real_escape_string($tabla);
        $sql = "SELECT * FROM $tabla";
        return $this->conexion->query($sql);
    }

    public function insertarDatos($tabla, $datos) {
        $tabla = $this->conexion->real_escape_string($tabla);
        $columnas = implode(", ", array_keys($datos));
        $placeholders = implode(", ", array_fill(0, count($datos), "?"));
        
        $sql = "INSERT INTO $tabla ($columnas) VALUES ($placeholders)";
        $stmt = $this->conexion->prepare($sql);
        
        if (!$stmt) return false;

        $tipos = "";
        foreach ($datos as $valor) {
            if (is_int($valor)) $tipos .= "i";
            elseif (is_double($valor) || is_float($valor)) $tipos .= "d";
            else $tipos .= "s";
        }

        $valores = array_values($datos);
        $stmt->bind_param($tipos, ...$valores);
        return $stmt->execute();
    }

    
    public function modificarCampo($tabla, $datos, $campoCondicion, $valorCondicion) {
        $tabla = $this->conexion->real_escape_string($tabla);
        $campoCondicion = $this->conexion->real_escape_string($campoCondicion);
        
        $sets = [];
        foreach ($datos as $campo => $valor) {
            $sets[] = "$campo = ?";
        }
        
        $sql = "UPDATE $tabla SET " . implode(", ", $sets) . " WHERE $campoCondicion = ?";
        $stmt = $this->conexion->prepare($sql);
        
        if (!$stmt) return false;

        $valores = array_values($datos);
        $valores[] = $valorCondicion;
        
        $tipos = str_repeat("s", count($valores)); 
        $stmt->bind_param($tipos, ...$valores);
        return $stmt->execute();
    }

    public function eliminarCampo($tabla, $campo, $valor) {
        $tabla = $this->conexion->real_escape_string($tabla);
        $campo = $this->conexion->real_escape_string($campo);
        
        $sql = "DELETE FROM $tabla WHERE $campo = ?";
        $stmt = $this->conexion->prepare($sql);
        
        if (!$stmt) return false;

        $stmt->bind_param("s", $valor);
        return $stmt->execute();
    }

    public function seleccionarCampo($tabla, $campo, $valor) {
        $tabla = $this->conexion->real_escape_string($tabla);
        $campo = $this->conexion->real_escape_string($campo);
        
        $sql = "SELECT * FROM $tabla WHERE $campo = ?";
        $stmt = $this->conexion->prepare($sql);
        
        if (!$stmt) return null;

        $stmt->bind_param("s", $valor);
        $stmt->execute();
        return $stmt->get_result();
    }

    public function getConexion() {
        return $this->conexion;
    }
    
public function conexion() {
    return $this->conexion; 
}

public function consultaLibre($sql) {
    return $this->conexion->query($sql);
}
}
?>