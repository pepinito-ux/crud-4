<?php
session_start();

$modelo = new Articulo();

$accion = $_GET['accion'] ?? 'listar';
$error = "";

switch ($accion) {
    case 'crear':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $titulo = trim($_POST['titulo'] ?? '');
            $contenido = trim($_POST['contenido'] ?? '');

            if ($titulo === '' || $contenido === '') {
                $error = "Todos los campos son obligatorios.";
                mostrarFormulario(null, $error);
            } else {
                $modelo->create($titulo, $contenido);
                header('Location: ?accion=listar');
                exit;
            }
        } else {
            mostrarFormulario();
        }
        break;

    case 'editar':
        $id = intval($_GET['id'] ?? 0);

        $articulo = $modelo->find($id);
        if (!$articulo) {
            echo "<p>Artículo no encontrado.</p><a href='?accion=listar'>Volver</a>";
            break;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $titulo = trim($_POST['titulo'] ?? '');
            $contenido = trim($_POST['contenido'] ?? '');

            if ($titulo === '' || $contenido === '') {
                $error = "Todos los campos son obligatorios.";
                mostrarFormulario($articulo, $error);
            } else {
                $modelo->update($id, $titulo, $contenido);
                header('Location: ?accion=listar');
                exit;
            }
        } else {
            mostrarFormulario($articulo);
        }
        break;

    case 'eliminar':
        $id = intval($_GET['id'] ?? 0);
        if ($modelo->delete($id)) {
            header('Location: ?accion=listar');
        } else {
            echo "<p>Error al eliminar artículo.</p><a href='?accion=listar'>Volver</a>";
        }
        break;
    case 'listar':
    default:
        $articulos = $modelo->all();
        mostrarLista($articulos);
        break;
}

// --- CLASE ARTICULO ---
class Articulo {
    private $sessionKey = "articulos";

    public function __construct() {
        if (!isset($_SESSION[$this->sessionKey])) {
            $_SESSION[$this->sessionKey] = [];
        }
    }

    public function all() {
        return $_SESSION[$this->sessionKey];
    }

    public function find($id) {
        foreach ($_SESSION[$this->sessionKey] as $art) {
            if ($art['id'] == $id) {
                return $art;
            }
        }
        return null;
    }

    public function create($titulo, $contenido) {
        $articulos = $_SESSION[$this->sessionKey];
        $id = (!empty($articulos)) ? max(array_column($articulos, 'id')) + 1 : 1;
        $nueva = ['id' => $id, 'titulo' => $titulo, 'contenido' => $contenido];
        $_SESSION[$this->sessionKey][] = $nueva;
    }

    public function update($id, $titulo, $contenido) {
        foreach ($_SESSION[$this->sessionKey] as &$art) {
            if ($art['id'] == $id) {
                $art['titulo'] = $titulo;
                $art['contenido'] = $contenido;
                // Guardar cambios en la sesión
                $_SESSION[$this->sessionKey] = array_values($_SESSION[$this->sessionKey]);
                return true;
            }
        }
        return false;
    }

    public function delete($id) {
        foreach ($_SESSION[$this->sessionKey] as $i => $art) {
            if ($art['id'] == $id) {
                array_splice($_SESSION[$this->sessionKey], $i, 1);
                return true;
            }
        }
        return false;
    }
}

// --- FUNCIONES DE VISTA ---
function mostrarLista($articulos) {
    ?>
    <h1>Lista de Artículos</h1>
    <a href="?accion=crear">Crear nuevo artículo</a>
    <table border="1" cellpadding="5" cellspacing="0" style="margin-top:10px;">
        <tr>
            <th>ID</th>
            <th>Título</th>
            <th>Acciones</th>
        </tr>
        <?php foreach ($articulos as $articulo) : ?>
            <tr>
                <td><?= htmlspecialchars($articulo['id']) ?></td>
                <td><?= htmlspecialchars($articulo['titulo']) ?></td>
                <td>
                    <a href="?accion=editar&id=<?= htmlspecialchars($articulo['id']) ?>">Editar</a> |
                    <a href="?accion=eliminar&id=<?= htmlspecialchars($articulo['id']) ?>" onclick="return confirm('¿Eliminar artículo?')">Eliminar</a>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($articulos)) : ?>
            <tr>
                <td colspan="3">No hay artículos todavía.</td>
            </tr>
        <?php endif; ?>
    </table>
    <?php
}

function mostrarFormulario($articulo = null, $error = '') {
    $titulo = $articulo['titulo'] ?? '';
    $contenido = $articulo['contenido'] ?? '';
    $id = $articulo['id'] ?? '';
    ?>
    <h1><?= $articulo ? 'Editar Artículo #'.$id : 'Crear Nuevo Artículo' ?></h1>
    <?php if ($error): ?>
        <p style="color:red;"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>
    <form action="" method="post">
        <input type="hidden" name="id" value="<?= htmlspecialchars($id) ?>">
        <label for="titulo">Título:</label>
        <input type="text" name="titulo" id="titulo" value="<?= htmlspecialchars($titulo) ?>" required>
        <br><br>
        <label for="contenido">Contenido:</label>
        <textarea name="contenido" rows="6" cols="50" required><?= htmlspecialchars($contenido) ?></textarea>
        <br><br>
        <input type="submit" value="<?= $id ? 'Actualizar' : 'Crear' ?>">
        <a href="?accion=listar" style="margin-left:15px;">Cancelar</a>
    </form>
    <?php
}
?>