<?php

include('../api/conexao.php');

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ./index.php");
    exit;
}


/* =====================================================
   Validar processo
===================================================== */

if (!isset($_POST['id']) || empty($_POST['id'])) {
    exit('Processo não informado.');
}

$id_processo = (int) $_POST['id'];


/* =====================================================
   Buscar a vistoria
===================================================== */

$sql_vistoria = "
    SELECT 
        vistorias.*,
        vistorias.id AS id_vistoria
    FROM vistorias
    WHERE vistorias.processo = ?
    ORDER BY vistorias.id DESC
    LIMIT 1
";


$stmt = $conexao->prepare($sql_vistoria);

if (!$stmt) {
    exit('Erro ao preparar consulta da vistoria.');
}

$stmt->bind_param("i", $id_processo);

$stmt->execute();

$result_vistoria = $stmt->get_result();


/* =====================================================
   Verificar se existe vistoria
===================================================== */

if ($result_vistoria->num_rows > 0) {

    $dados_vistoria = $result_vistoria->fetch_assoc();


    /* =================================================
       Dados da vistoria
    ================================================= */

    $id_vistoria = $dados_vistoria["id_vistoria"];

    $data_vistoria = $dados_vistoria["data_visita"];

    $informacoes_adicionais =
        $dados_vistoria["informacoes_adicionais"];

    $endereco =
        $dados_vistoria["endereco"];

     $status_vistoria =
        $dados_vistoria["status"];


    /* =================================================
       Buscar fiscais da vistoria
    ================================================= */

    $sql_fiscais = "
        SELECT 
            usuarios.id,
            agentes.nome
        FROM vistoria_fiscais
        INNER JOIN usuarios 
            ON vistoria_fiscais.usuario_id = usuarios.id
        INNER JOIN agentes
            ON agentes.id = usuarios.agente_id
        WHERE vistoria_fiscais.vistoria_id = ?
        ORDER BY agentes.nome
    ";


    $stmt_fiscais = $conexao->prepare($sql_fiscais);

    if (!$stmt_fiscais) {
        exit('Erro ao preparar consulta dos fiscais.');
    }

    $stmt_fiscais->bind_param(
        "i",
        $id_vistoria
    );

    $stmt_fiscais->execute();

    $result_fiscais = $stmt_fiscais->get_result();


    /* =================================================
       Montar array de fiscais
    ================================================= */

    $fiscais_vistoria = [];


    while ($fiscal = $result_fiscais->fetch_assoc()) {

        $fiscais_vistoria[] = [
            'id'   => (int) $fiscal['id'],
            'nome' => $fiscal['nome']
        ];

    }


    $stmt_fiscais->close();

}

$stmt->close();

?>