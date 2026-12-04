<?php
// Incluir conexión a PostgreSQL
require_once "../../backend/config/conexionposgres.php";

session_start();

// Validar que solo los administradores puedan acceder
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: principal.index.php");
    exit();
}

$idUsuario = $_GET['id'] ?? '';

if ($idUsuario) {
    try {
        $stmt = $conexion->prepare("DELETE FROM public.usuarios WHERE id = ?");
        $stmt->execute([$idUsuario]);
    } catch (PDOException $e) {
        // Error silencioso o manejo opcional
    }
}

// Redirigir de vuelta al listado de usuarios
header("Location: ver_usuarios.php");
exit();