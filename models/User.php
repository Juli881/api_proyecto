<?php
// Importa el modelo base, que contiene la conexión PDO ($this->db)
require_once __DIR__ . '/../core/Model.php';

/**
 * Modelo User
 * Maneja el registro, login, validación por token y listado de usuarios.
 */
class User extends Model {

    // ==========================================================
    // REGISTRO DE USUARIO
    // ==========================================================
    public function register($nombre, $email, $password, $rol = 'cliente') {

        // Verifica si ya existe el email
        $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            return ['error' => 'email_exists'];
        }

        // Encripta la contraseña
        $hash = password_hash($password, PASSWORD_DEFAULT);

        // Inserta nuevo usuario
        $stmt = $this->db->prepare("
            INSERT INTO users (nombre, email, password, rol)
            VALUES (?, ?, ?, ?)
        ");

        $ok = $stmt->execute([$nombre, $email, $hash, $rol]);

        return $ok;
    }

    // ==========================================================
    // LOGIN + GENERACIÓN DE TOKEN
    // ==========================================================
    public function login($email, $password) {

        $stmt = $this->db->prepare("
            SELECT id, nombre, email, password, rol
            FROM users
            WHERE email = ?
        ");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Verifica usuario y contraseña
        if (!$user || !password_verify($password, $user['password'])) {
            return false;
        }

        // Genera token seguro
        $token = bin2hex(random_bytes(16));

        // Actualiza token en BD
        $update = $this->db->prepare("
            UPDATE users SET token = ? WHERE id = ?
        ");
        $update->execute([$token, $user['id']]);

        unset($user['password']); // Seguridad

        // Agrega token a la respuesta
        $user['token'] = $token;

        return $user;
    }

    // ==========================================================
    // BUSCAR USUARIO POR TOKEN
    // ==========================================================
    public function findByToken($token) {

        if (!$token) return false;

        $stmt = $this->db->prepare("
            SELECT id, nombre, email, rol
            FROM users
            WHERE token = ?
        ");
        $stmt->execute([$token]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // ==========================================================
    // LISTAR TODOS LOS USUARIOS
    // ==========================================================
    public function getAll() {

        $stmt = $this->db->query("
            SELECT id, nombre, email, rol
            FROM users
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
