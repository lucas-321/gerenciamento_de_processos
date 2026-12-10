<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <title>Processos</title>

  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/forms.css">
  <link rel="stylesheet" href="../css/lists.css">
  <link rel="stylesheet" href="../css/pagination.css">
  <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">

</head>
<body>

  <?php include('header.php');
        if (!isset($_SESSION['usuario_id'])) {
            header("Location: ./index.php");
            exit;
        }
        include('../api/conexao.php');
  ?>

  <div class="content list-box">


    <div class="content-list list-model">
        <div class="list-title">Relatórios</div>

        <a href="relatorios_usuario.php">
            <button class="form-btn blue-btn">Usuários</button>
        </a>
        <a href="relatorios_assunto.php">
            <button class="form-btn blue-btn">Assuntos</button>
        </a>
        <a href="relatorios_certidao.php">
            <button class="form-btn blue-btn">Certidões</button>
        </a>
    </div>

  </div>
  <script src="../js/geral.js"></script>
</body>
</html>
