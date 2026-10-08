<?php
ob_start();
session_start();

include("conexao.php");
include("funcoes.php");

/*
// Controle de acesso (se quiser reativar)
if (!in_array($_SESSION["categoria"] ?? null, [1, 2, 3])) {
    echo json_encode(["mensagem" => "Acesso negado."]);
    exit;
}
*/

$id = (int) ($_POST["id"] ?? 0);

$id_processo = (int) ($_POST['processo'] ?? 0);

$fiscais = $_POST['usuario'] ?? [];

$data_visita = $_POST['data_visita'] ?? null;
$data_processo = $_POST['data_processo'] ?? null;
$n_protocolo = $_POST['n_protocolo'] ?? null;
$informacoes_adicionais = $_POST['informacoes_adicionais'] ?? null;
$endereco = $_POST['endereco'] ?? null;
$status_vistoria = $_POST['status'] ?? null;


/*
|--------------------------------------------------------------------------
| Validar fiscais
|--------------------------------------------------------------------------
*/

if (!is_array($fiscais)) {
    $fiscais = [$fiscais];
}

$fiscais = array_map('intval', $fiscais);

$fiscais = array_filter($fiscais, function ($id) {
    return $id > 0;
});

$fiscais = array_unique($fiscais);
$fiscais = array_values($fiscais);

if ($id <= 0) {
    echo json_encode([
        "mensagem" => "Vistoria inválida."
    ]);
    exit;
}

if (empty($fiscais)) {
    echo json_encode([
        "mensagem" => "Selecione pelo menos um fiscal responsável."
    ]);
    exit;
}


$conexao->begin_transaction();

try {

    /*
    |--------------------------------------------------------------------------
    | 1. Buscar dados antigos da vistoria
    |--------------------------------------------------------------------------
    */

    $stmtOld = $conexao->prepare("
        SELECT 
            vistorias.processo,
            vistorias.data_visita,
            vistorias.informacoes_adicionais,
            vistorias.endereco,
            vistorias.status
        FROM vistorias
        WHERE vistorias.id = ?
    ");

    if (!$stmtOld) {
        throw new Exception("Erro ao preparar consulta da vistoria.");
    }

    $stmtOld->bind_param("i", $id);
    $stmtOld->execute();

    $antigo = $stmtOld->get_result()->fetch_assoc();

    $stmtOld->close();

    if (!$antigo) {
        throw new Exception("Vistoria não encontrada.");
    }


    /*
    |--------------------------------------------------------------------------
    | 2. Buscar fiscais atuais
    |--------------------------------------------------------------------------
    */

    $stmtFiscaisAntigos = $conexao->prepare("
        SELECT 
            vf.usuario_id,
            agentes.nome
        FROM vistoria_fiscais vf
        INNER JOIN usuarios 
            ON vf.usuario_id = usuarios.id
        INNER JOIN agentes 
            ON usuarios.agente_id = agentes.id
        WHERE vf.vistoria_id = ?
        ORDER BY agentes.nome
    ");

    if (!$stmtFiscaisAntigos) {
        throw new Exception("Erro ao preparar consulta dos fiscais.");
    }

    $stmtFiscaisAntigos->bind_param("i", $id);
    $stmtFiscaisAntigos->execute();

    $resultadoFiscaisAntigos = $stmtFiscaisAntigos->get_result();

    $fiscais_antigos_ids = [];
    $nomes_fiscais_antigos = [];

    while ($fiscal = $resultadoFiscaisAntigos->fetch_assoc()) {

        $fiscais_antigos_ids[] = (int) $fiscal['usuario_id'];
        $nomes_fiscais_antigos[] = $fiscal['nome'];
    }

    $stmtFiscaisAntigos->close();


    /*
    |--------------------------------------------------------------------------
    | 3. Buscar nomes dos novos fiscais
    |--------------------------------------------------------------------------
    */

    $placeholders = implode(',', array_fill(0, count($fiscais), '?'));

    $sqlNovosFiscais = "
        SELECT 
            usuarios.id,
            agentes.nome
        FROM usuarios
        INNER JOIN agentes
            ON usuarios.agente_id = agentes.id
        WHERE usuarios.id IN ($placeholders)
    ";

    $stmtNovosFiscais = $conexao->prepare($sqlNovosFiscais);

    if (!$stmtNovosFiscais) {
        throw new Exception("Erro ao preparar consulta dos novos fiscais.");
    }

    $tipos = str_repeat('i', count($fiscais));

    $stmtNovosFiscais->bind_param(
        $tipos,
        ...$fiscais
    );

    $stmtNovosFiscais->execute();

    $resultadoNovosFiscais = $stmtNovosFiscais->get_result();

    $nomes_fiscais_novos = [];

    while ($fiscal = $resultadoNovosFiscais->fetch_assoc()) {

        $nomes_fiscais_novos[] = $fiscal['nome'];
    }

    $stmtNovosFiscais->close();


    /*
    |--------------------------------------------------------------------------
    | 4. Atualizar dados básicos da vistoria
    |--------------------------------------------------------------------------
    */

    $queryUpdate = "
        UPDATE vistorias 
        SET 
            processo = ?, 
            data_visita = ?, 
            informacoes_adicionais = ?,
            endereco = ?,
            status = ?
        WHERE id = ?
    ";

    $stmt = $conexao->prepare($queryUpdate);

    if (!$stmt) {
        throw new Exception("Erro ao preparar atualização da vistoria.");
    }

    $stmt->bind_param(
        "issssi",
        $id_processo,
        $data_visita,
        $informacoes_adicionais,
        $endereco,
        $status_vistoria,
        $id
    );

    if (!$stmt->execute()) {
        throw new Exception("Erro ao atualizar vistoria.");
    }

    $stmt->close();


    /*
    |--------------------------------------------------------------------------
    | 5. Atualizar fiscais da vistoria
    |--------------------------------------------------------------------------
    |
    | Primeiro removemos os vínculos antigos.
    | Depois inserimos os fiscais atualmente selecionados.
    |
    */

    $stmtDeleteFiscais = $conexao->prepare("
        DELETE FROM vistoria_fiscais
        WHERE vistoria_id = ?
    ");

    if (!$stmtDeleteFiscais) {
        throw new Exception("Erro ao preparar remoção dos fiscais.");
    }

    $stmtDeleteFiscais->bind_param("i", $id);

    if (!$stmtDeleteFiscais->execute()) {
        throw new Exception("Erro ao remover fiscais antigos.");
    }

    $stmtDeleteFiscais->close();


    /*
    |--------------------------------------------------------------------------
    | 6. Inserir novos fiscais
    |--------------------------------------------------------------------------
    */

    $stmtInsertFiscal = $conexao->prepare("
        INSERT INTO vistoria_fiscais
        (
            vistoria_id,
            usuario_id
        )
        VALUES (?, ?)
    ");

    if (!$stmtInsertFiscal) {
        throw new Exception("Erro ao preparar inserção dos fiscais.");
    }

    foreach ($fiscais as $id_fiscal) {

        $stmtInsertFiscal->bind_param(
            "ii",
            $id,
            $id_fiscal
        );

        if (!$stmtInsertFiscal->execute()) {
            throw new Exception("Erro ao adicionar fiscal à vistoria.");
        }
    }

    $stmtInsertFiscal->close();


    /*
    |--------------------------------------------------------------------------
    | 7. Montar log de alterações
    |--------------------------------------------------------------------------
    */

    $alteracoes = [];


    // Data da visita
    if ($antigo['data_visita'] !== $data_visita) {

        $alteracoes[] =
            "data_visita de \"{$antigo['data_visita']}\" para \"$data_visita\"";
    }


    // Fiscais
    $fiscais_antigos_ids = array_map('intval', $fiscais_antigos_ids);
    $fiscais_novos_ids = array_map('intval', $fiscais);

    sort($fiscais_antigos_ids);
    sort($fiscais_novos_ids);

    if ($fiscais_antigos_ids !== $fiscais_novos_ids) {

        $nomeAntigos = !empty($nomes_fiscais_antigos)
            ? implode(', ', $nomes_fiscais_antigos)
            : 'Nenhum';

        $nomeNovos = !empty($nomes_fiscais_novos)
            ? implode(', ', $nomes_fiscais_novos)
            : 'Nenhum';

        $alteracoes[] =
            "Fiscais responsáveis de \"$nomeAntigos\" para \"$nomeNovos\"";
    }


    // Informações adicionais
    if ($antigo['informacoes_adicionais'] !== $informacoes_adicionais) {

        $alteracoes[] = "Informações Adicionais alteradas";
    }

    // Endereço
    if ($antigo['endereco'] !== $endereco) {

        $alteracoes[] = "Endereço alterado";
    }

    // Status Vistoria
    if ($antigo['status'] !== $status_vistoria) {

        $alteracoes[] = "Status alterado";
    }


    /*
    |--------------------------------------------------------------------------
    | 8. Registrar atividade
    |--------------------------------------------------------------------------
    */

    if (!empty($alteracoes)) {

        $alteracoesTexto = implode("; ", $alteracoes);

        $data_atual = date("d/m/Y H:i:s");

        $nome_usuario = $_SESSION["nome"] ?? 'Sistema';
        $id_usuario = $_SESSION["usuario_id"] ?? null;

        $tipo = "editar";
        $objeto = "processo";

        $ano = $data_processo
            ? date("Y", strtotime($data_processo))
            : date("Y");

        $detalhes =
            "$nome_usuario alterou o $objeto "
            . "$n_protocolo/$ano: "
            . "$alteracoesTexto em $data_atual.";

        registrarAtividade(
            $conexao,
            $id_usuario,
            $nome_usuario,
            $tipo,
            $objeto,
            $detalhes
        );
    }


    /*
    |--------------------------------------------------------------------------
    | 9. Finalizar transação
    |--------------------------------------------------------------------------
    */

    $conexao->commit();

    if (ob_get_length()) {
        ob_clean();
    }

    echo json_encode([
        "mensagem" => "Vistoria alterada com sucesso."
    ]);

} catch (Exception $e) {

    $conexao->rollback();

    if (ob_get_length()) {
        ob_clean();
    }

    echo json_encode([
        "mensagem" => "Erro ao atualizar vistoria: " . $e->getMessage()
    ]);
}
