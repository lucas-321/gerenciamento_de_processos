<?php

session_start();

header('Content-Type: application/json; charset=utf-8');

require 'conexao.php';


// =====================================================
// VERIFICAR LOGIN
// =====================================================

if (!isset($_SESSION['usuario_id'])) {

    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Usuário não autenticado.'
    ]);

    exit;
}


// =====================================================
// PEGAR ID
// =====================================================

$id = isset($_POST['id'])
    ? (int) $_POST['id']
    : 0;

if ($id <= 0) {

    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Arquivo inválido.'
    ]);

    exit;
}


// =====================================================
// BUSCAR ARQUIVO
// =====================================================

$stmt = $conexao->prepare("
    SELECT
        id,
        processo_id,
        nome_arquivo,
        caminho
    FROM processos_arquivos
    WHERE id = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();

$arquivo = $result->fetch_assoc();

$stmt->close();


if (!$arquivo) {

    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Arquivo não encontrado.'
    ]);

    exit;
}


// =====================================================
// CAMINHO FÍSICO
// =====================================================

$arquivo_fisico =
    __DIR__ . '/../' . $arquivo['caminho'];


// =====================================================
// EXCLUIR DO BANCO
// =====================================================

$stmt = $conexao->prepare("
    DELETE FROM processos_arquivos
    WHERE id = ?
");

$stmt->bind_param("i", $id);


if (!$stmt->execute()) {

    $stmt->close();

    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Não foi possível remover o arquivo.'
    ]);

    exit;
}

$stmt->close();


// =====================================================
// EXCLUIR ARQUIVO FÍSICO
// =====================================================

if (
    file_exists($arquivo_fisico) &&
    is_file($arquivo_fisico)
) {
    unlink($arquivo_fisico);
}


echo json_encode([
    'sucesso' => true,
    'mensagem' => 'Arquivo removido com sucesso.'
]);