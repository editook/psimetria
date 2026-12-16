<?php
include_once('../configs.php');
require_once '../connection.php';
require_once '../models/model_user.php';
session_start();

if (empty($_SESSION['REST_id_user'])) {
    header('Location: ' . LOCALHOST . '/signin.php');
    exit;
}

if (empty($_SESSION['profile_csrf'])) {
    $_SESSION['profile_csrf'] = bin2hex(random_bytes(32));
}

$userModel = new User_Model();
$idUser = (int) $_SESSION['REST_id_user'];
$user = $userModel->getById($idUser);
if (!$user) {
    session_destroy();
    header('Location: ' . LOCALHOST . '/signin.php');
    exit;
}

$error = '';
$success = isset($_GET['ok']) && $_GET['ok'] === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = (string) ($_POST['csrf_token'] ?? '');
    $nameUser = trim((string) ($_POST['name_user'] ?? ''));
    $email = trim((string) ($_POST['email_user'] ?? ''));

    if (!hash_equals($_SESSION['profile_csrf'], $postedToken)) {
        $error = 'La solicitud expiró. Vuelve a intentarlo.';
    } elseif ($nameUser === '') {
        $error = 'El nombre de usuario es obligatorio.';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Ingresa un correo electrónico válido.';
    } elseif (!$userModel->updateProfile($idUser, $nameUser, $email === '' ? null : $email)) {
        $error = 'No se pudo guardar el perfil. Verifica que el nombre de usuario no esté en uso.';
    } else {
        header('Location: ' . LOCALHOST . '/view/profile.php?ok=1');
        exit;
    }

    $user['name_user'] = $nameUser;
    $user['email_user'] = $email;
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title><?= WEB_TITLE ?> - Perfil</title>
    <link rel="icon" href="../../assets/img/brand/favicon.png" type="image/x-icon">
    <link href="../../assets/css/icons.css?v=<?= VERSION_CODE ?>" rel="stylesheet">
    <link href="../../assets/plugins/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/plugins/sidebar/sidebar.css" rel="stylesheet">
    <link href="../../assets/plugins/mscrollbar/jquery.mCustomScrollbar.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <link href="../../assets/css/style-dark.css" rel="stylesheet">
    <link href="../../assets/css/boxed.css" rel="stylesheet">
    <link href="../../assets/css/dark-boxed.css" rel="stylesheet">
    <link href="../../assets/css/skin-modes.css" rel="stylesheet">
    <link href="../../assets/css/animate.css" rel="stylesheet">
</head>

<body class="main-body">
    <div id="global-loader"><img src="../../assets/img/loader.svg" class="loader-img" alt="Cargando"></div>
    <div class="page <?= TESTING == '1' ? 'istesting' : '' ?>">
        <?php include('../include/header_top.php'); ?>
        <?php include('../include/header_bottom.php'); ?>

        <div class="main-content horizontal-content">
            <div class="container containermobile">
                <br>
                <div class="row row-sm justify-content-center">
                    <div class="col-lg-8 col-md-10 col-sm-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title mb-1">Perfil de usuario</h3>
                                <p class="tx-12 mb-0 text-muted">Consulta y actualiza tu información.</p>
                            </div>
                            <div class="card-body">
                                <?php if ($success): ?>
                                    <div class="alert alert-success">Perfil actualizado correctamente.</div>
                                <?php endif; ?>
                                <?php if ($error !== ''): ?>
                                    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div>
                                <?php endif; ?>

                                <form action="profile.php" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['profile_csrf']) ?>">

                                    <div class="form-group">
                                        <label for="full_name">Nombre completo</label>
                                        <input class="form-control" id="full_name" type="text" value="<?= htmlspecialchars($user['full_name'] ?? '') ?>" readonly>
                                    </div>
                                    <div class="form-group">
                                        <label for="name_user">Nombre de usuario</label>
                                        <input class="form-control" id="name_user" name="name_user" type="text" maxlength="100" value="<?= htmlspecialchars($user['name_user'] ?? '') ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="email_user">Correo electrónico</label>
                                        <input class="form-control" id="email_user" name="email_user" type="email" maxlength="50" value="<?= htmlspecialchars($user['email_user'] ?? '') ?>">
                                    </div>
                                    <div class="form-group">
                                        <label for="type_user">Tipo de usuario</label>
                                        <input class="form-control" id="type_user" type="text" value="<?= htmlspecialchars($user['type_user'] ?? '') ?>" readonly>
                                    </div>
                                    <div class="form-group">
                                        <label for="date_create">Fecha de registro</label>
                                        <input class="form-control" id="date_create" type="text" value="<?= htmlspecialchars($user['date_create'] ?? '') ?>" readonly>
                                    </div>

                                    <div class="d-flex flex-wrap align-items-center">
                                        <button type="submit" class="btn btn-main-primary me-3">Guardar cambios</button>
                                        <a class="btn btn-outline-primary" href="<?= LOCALHOST ?>/view/password.php">Cambiar contraseña</a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php include('../include/footer.php'); ?>
    </div>
    <a href="#top" id="back-to-top"><i class="las la-angle-double-up"></i></a>
    <script src="../../assets/plugins/jquery/jquery.min.js"></script>
    <script src="../../assets/plugins/bootstrap/js/popper.min.js"></script>
    <script src="../../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/plugins/ionicons/ionicons.js"></script>
    <script src="../../assets/plugins/perfect-scrollbar/perfect-scrollbar.min.js"></script>
    <script src="../../assets/js/eva-icons.min.js"></script>
    <script src="../../assets/plugins/mscrollbar/jquery.mCustomScrollbar.concat.min.js"></script>
    <script src="../../assets/plugins/horizontal-menu/horizontal-menu-2/horizontal-menu.js"></script>
    <script src="../../assets/js/sticky.js"></script>
    <script src="../../assets/plugins/sidebar/sidebar.js"></script>
    <script src="../../assets/plugins/sidebar/sidebar-custom.js"></script>
    <script src="../../assets/js/custom.js?v=<?= VERSION_CODE ?>"></script>
</body>

</html>
