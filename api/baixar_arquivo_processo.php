<?php

session_start();

require 'conexao.php';


// =====================================================
// VERIFICAR LOGIN
// =====================================================

if (!isset($_SESSION['usuario_id'])) {

    http_response_code(403);
    exit('Acesso negado.');
}


// =====================================================
// PEGAR ID
// =====================================================

$id = isset($_GET['id'])
    ? (int) $_GET['id']
    : 0;

if ($id <= 0) {

    http_response_code(400);
    exit('Arquivo inválido.');
}


// =====================================================
// BUSCAR ARQUIVO
// =====================================================

$stmt = $conexao->prepare("
    SELECT
        nome_original,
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

    http_response_code(404);
    exit('Arquivo não encontrado.');
}


// =====================================================
// CAMINHO FÍSICO
// =====================================================

$caminho =
    __DIR__ . '/../' . $arquivo['caminho'];


// =====================================================
// VERIFICAR EXISTÊNCIA
// =====================================================

if (!file_exists($caminho) || !is_file($caminho)) {

    http_response_code(404);
    exit('Arquivo físico não encontrado.');
}


// =====================================================
// IDENTIFICAR MIME
// =====================================================

$mime = mime_content_type($caminho);

if (!$mime) {
    $mime = 'application/octet-stream';
}


// =====================================================
// ENVIAR ARQUIVO
// =====================================================

header('Content-Type: ' . $mime);

header(
    'Content-Disposition: inline; filename="' .
    basename($arquivo['nome_original']) .
    '"'
);

header(
    'Content-Length: ' . filesize($caminho)
);

readfile($caminho);

exit;