<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

require 'conexao.php';
require 'funcoes.php';

/* =============================
   Validação dos dados
============================= */

if (
    empty($_POST['processo']) ||
    empty($_POST['usuario']) ||
    empty($_POST['data_visita']) ||
    empty($_POST['endereco'])
) {
    echo json_encode([
        'mensagem' => 'Dados insuficientes.'
    ]);
    exit;
}


/* =============================
   Receber dados
============================= */

$id_processo = (int) $_POST['processo'];

$fiscais = $_POST['usuario'];

$data_visita = $_POST['data_visita'];

$informacoes_adicionais = $_POST['informacoes_adicionais'] ?? '';

$endereco = $_POST['endereco'] ?? '';

$status_vistoria = $_POST['status'] ?? '';

$status = 'Visita Agendada';


/* =============================
   Garantir que fiscais seja array
============================= */

if (!is_array($fiscais)) {
    $fiscais = [$fiscais];
}


/* =============================
   Limpar IDs dos fiscais
============================= */

$fiscais = array_map('intval', $fiscais);

// Remove valores inválidos
$fiscais = array_filter($fiscais, function ($id) {
    return $id > 0;
});

// Remove possíveis duplicados
$fiscais = array_unique($fiscais);

// Reindexa o array
$fiscais = array_values($fiscais);


/* =============================
   Verificar se existe fiscal
============================= */

if (empty($fiscais)) {
    echo json_encode([
        'mensagem' => 'Selecione pelo menos um fiscal responsável.'
    ]);
    exit;
}


/* =============================
   Início da transação
============================= */

$conexao->begin_transaction();

try {

    /* =============================
       Atualizar status do processo
    ============================= */

    $sqlStatus = "
        UPDATE processos 
        SET status = ? 
        WHERE id = ?
    ";

    $stmt = $conexao->prepare($sqlStatus);

    if (!$stmt) {
        throw new Exception(
            'Erro ao preparar atualização do processo.'
        );
    }

    $stmt->bind_param(
        "si",
        $status,
        $id_processo
    );

    if (!$stmt->execute()) {
        throw new Exception(
            'Erro ao atualizar status do processo.'
        );
    }

    $stmt->close();


    /* =============================
       Inserir vistoria
    ============================= */

    $sqlVistoria = "
        INSERT INTO vistorias
        (
            processo,
            data_visita,
            informacoes_adicionais,
            endereco,
            status,
            created_by
        )
        VALUES (?, ?, ?, ?, ?, ?)
    ";

    $stmt = $conexao->prepare($sqlVistoria);

    if (!$stmt) {
        throw new Exception(
            'Erro ao preparar inserção da vistoria.'
        );
    }

    $id_usuario_criador = (int) $_SESSION['usuario_id'];

    $stmt->bind_param(
        "issssi",
        $id_processo,
        $data_visita,
        $informacoes_adicionais,
        $endereco,
        $status_vistoria,
        $id_usuario_criador
    );

    if (!$stmt->execute()) {
        throw new Exception(
            'Erro ao inserir vistoria.'
        );
    }

    /* =============================
       Recuperar ID da vistoria
    ============================= */

    $id_vistoria = $stmt->insert_id;

    $stmt->close();


    /* =============================
       Inserir fiscais da vistoria
    ============================= */

    $sqlFiscal = "
        INSERT INTO vistoria_fiscais
        (
            vistoria_id,
            usuario_id
        )
        VALUES (?, ?)
    ";

    $stmtFiscal = $conexao->prepare($sqlFiscal);

    if (!$stmtFiscal) {
        throw new Exception(
            'Erro ao preparar inserção dos fiscais.'
        );
    }


    foreach ($fiscais as $id_fiscal) {

        $stmtFiscal->bind_param(
            "ii",
            $id_vistoria,
            $id_fiscal
        );

        if (!$stmtFiscal->execute()) {
            throw new Exception(
                'Erro ao adicionar fiscal à vistoria.'
            );
        }
    }

    $stmtFiscal->close();


    /* =============================
       Buscar dados do processo
       para o log
    ============================= */

    $stmt = $conexao->prepare("
        SELECT 
            n_protocolo,
            data_processo
        FROM processos
        WHERE id = ?
    ");

    if (!$stmt) {
        throw new Exception(
            'Erro ao preparar consulta do processo.'
        );
    }

    $stmt->bind_param(
        "i",
        $id_processo
    );

    $stmt->execute();

    $resultado = $stmt->get_result();

    $processo = $resultado->fetch_assoc();

    $stmt->close();


    if (!$processo) {
        throw new Exception(
            'Processo não encontrado.'
        );
    }


    /* =============================
       Registrar log
    ============================= */

    $nome_usuario = $_SESSION['nome'];

    $id_usuario = $_SESSION['usuario_id'];

    $ano = date(
        'Y',
        strtotime($processo['data_processo'])
    );

    $data_atual = date(
        'd/m/Y H:i:s'
    );


    $detalhes = "{$nome_usuario} agendou a vistoria do processo "
              . "{$processo['n_protocolo']}/{$ano} "
              . "para {$data_visita} em {$data_atual}.";


    registrarAtividade(
        $conexao,
        $id_usuario,
        $nome_usuario,
        'agendar',
        'vistoria',
        $detalhes
    );


    /* =============================
       Commit
    ============================= */

    $conexao->commit();


    echo json_encode([
        'mensagem' => 'Vistoria agendada com sucesso.'
    ]);


} catch (Exception $e) {

    /* =============================
       Rollback
    ============================= */

    $conexao->rollback();


    echo json_encode([
        'mensagem' => $e->getMessage()
    ]);
}
