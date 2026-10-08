<?php

ob_start();

session_start();

include("conexao.php");
include("funcoes.php");

/*
// if ($_SESSION["categoria"] != 1 && $_SESSION["categoria"] != 2 && $_SESSION["categoria"] != 3) {
//     echo json_encode(["mensagem" => "Acesso negado. Apenas Administradores podem excluir vistorias."]);
//     exit;
// }
*/

$id = (int) ($_POST["id"] ?? 0);
$nome = $_POST["n_protocolo"] ?? '';

if ($id <= 0) {

    echo json_encode([
        "mensagem" => "Vistoria inválida."
    ]);

    exit;
}

$conexao->begin_transaction();

try {

    /*
    |--------------------------------------------------------------------------
    | 1. Desativar vistoria
    |--------------------------------------------------------------------------
    */

    $stmt = $conexao->prepare("
        UPDATE vistorias
        SET ativo = 0
        WHERE id = ?
    ");

    if (!$stmt) {
        throw new Exception("Erro ao preparar exclusão da vistoria.");
    }

    $stmt->bind_param("i", $id);

    if (!$stmt->execute()) {
        throw new Exception("Erro ao excluir vistoria.");
    }

    if ($stmt->affected_rows === 0) {
        throw new Exception("Vistoria não encontrada ou já excluída.");
    }

    $stmt->close();


    /*
    |--------------------------------------------------------------------------
    | 2. Log da alteração
    |--------------------------------------------------------------------------
    */

    $nome_usuario = $_SESSION["nome"] ?? 'Sistema';
    $id_usuario = $_SESSION["usuario_id"] ?? null;

    $tipo = "deletar";
    $objeto = "vistoria";

    $data_atual = date("d/m/Y H:i:s");

    $detalhes =
        "$nome_usuario deletou o $objeto "
        . "$nome em $data_atual.";

    registrarAtividade(
        $conexao,
        $id_usuario,
        $nome_usuario,
        $tipo,
        $objeto,
        $detalhes
    );


    /*
    |--------------------------------------------------------------------------
    | 3. Finalizar
    |--------------------------------------------------------------------------
    */

    $conexao->commit();

    if (ob_get_length()) {
        ob_clean();
    }

    echo json_encode([
        "mensagem" => "Vistoria deletada com sucesso!"
    ]);

} catch (Exception $e) {

    $conexao->rollback();

    if (ob_get_length()) {
        ob_clean();
    }

    echo json_encode([
        "mensagem" => "Erro ao deletar vistoria: " . $e->getMessage()
    ]);
}