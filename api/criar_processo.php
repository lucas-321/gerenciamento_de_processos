<?php

ob_start();
session_start();

include("conexao.php");
include("funcoes.php");

if (
    $_SESSION["categoria"] != 1 &&
    $_SESSION["categoria"] != 2 &&
    $_SESSION["categoria"] != 3
) {
    echo json_encode([
        "mensagem" => "Acesso negado. Apenas administradores podem cadastrar processos."
    ]);
    exit;
}


// =====================================================
// DADOS VINDOS DO FORMULÁRIO
// =====================================================

$n_protocolo      = $_POST["n_protocolo"];
$data_processo    = $_POST["data_processo"];
$assunto          = $_POST["assunto"];

$inscricoes = isset($_POST["inscricao"])
    ? $_POST["inscricao"]
    : [];

$inscricao        = implode(", ", $inscricoes);

$nome_interessado = $_POST["nome_interessado"];
$cpf              = $_POST["cpf"];
$email            = $_POST["email"];
$telefone         = $_POST["telefone"];
$observacoes      = $_POST["observacoes"];

$criado_por       = $_SESSION["usuario_id"];


// =====================================================
// VERIFICAÇÃO DE DUPLICIDADE
// =====================================================

$check = $conexao->prepare("
    SELECT id
    FROM processos
    WHERE n_protocolo = ?
      AND data_processo = ?
");

if (!$check) {
    echo json_encode([
        "mensagem" => "Erro ao preparar verificação de duplicidade."
    ]);
    exit;
}

$check->bind_param(
    "ss",
    $n_protocolo,
    $data_processo
);

$check->execute();
$check->store_result();

if ($check->num_rows > 0) {

    $check->close();

    echo json_encode([
        "mensagem" => "Já existe um processo com este número de protocolo para esta data."
    ]);

    exit;
}

$check->close();


// =====================================================
// CONFIGURAÇÃO DOS ARQUIVOS
// =====================================================

$diretorio = __DIR__ . '/../arquivos_processos/';

$extensoes_permitidas = [
    'pdf',
    'jpg',
    'jpeg',
    'png',
    'doc',
    'docx',
    'xls',
    'xlsx'
];

$tamanho_maximo = 10 * 1024 * 1024; // 10 MB por arquivo

$arquivos_salvos = [];


// =====================================================
// INÍCIO DA TRANSAÇÃO
// =====================================================

$conexao->begin_transaction();

try {

    // =================================================
    // CRIAR DIRETÓRIO SE NÃO EXISTIR
    // =================================================

    if (!is_dir($diretorio)) {

        if (!mkdir($diretorio, 0755, true)) {
            throw new Exception(
                "Não foi possível criar o diretório para os arquivos."
            );
        }
    }


    // =================================================
    // INSERIR PROCESSO
    // =================================================

    $stmt = $conexao->prepare("
        INSERT INTO processos (
            n_protocolo,
            data_processo,
            assunto,
            inscricao,
            nome_interessado,
            cpf_cnpj,
            email,
            telefone,
            observacoes,
            ativo,
            created_at,
            created_by
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW(), ?)
    ");

    if (!$stmt) {
        throw new Exception(
            "Erro ao preparar inserção do processo."
        );
    }

    // $stmt->bind_param(
    //     "ssisssssssi",
    //     $n_protocolo,
    //     $data_processo,
    //     $assunto,
    //     $inscricao,
    //     $nome_interessado,
    //     $cpf,
    //     $email,
    //     $telefone,
    //     $observacoes,
    //     $criado_por
    // );
    $stmt->bind_param(
        "ssissssssi",
        $n_protocolo,
        $data_processo,
        $assunto,
        $inscricao,
        $nome_interessado,
        $cpf,
        $email,
        $telefone,
        $observacoes,
        $criado_por
    );

    if (!$stmt->execute()) {
        throw new Exception(
            "Erro ao inserir processo."
        );
    }

    // ID do processo recém-criado
    $id_processo = $stmt->insert_id;

    $stmt->close();


    // =================================================
    // PROCESSAR OS ARQUIVOS
    // =================================================

    if (
        isset($_FILES['arquivos']) &&
        is_array($_FILES['arquivos']['name'])
    ) {

        $total_arquivos = count($_FILES['arquivos']['name']);

        for ($i = 0; $i < $total_arquivos; $i++) {

            // -----------------------------------------
            // Verificar erro do upload
            // -----------------------------------------

            if (
                $_FILES['arquivos']['error'][$i]
                === UPLOAD_ERR_NO_FILE
            ) {
                continue;
            }

            if (
                $_FILES['arquivos']['error'][$i]
                !== UPLOAD_ERR_OK
            ) {
                throw new Exception(
                    "Erro ao enviar o arquivo: " .
                    $_FILES['arquivos']['name'][$i]
                );
            }


            // -----------------------------------------
            // Dados do arquivo
            // -----------------------------------------

            $nome_original =
                $_FILES['arquivos']['name'][$i];

            $arquivo_tmp =
                $_FILES['arquivos']['tmp_name'][$i];

            $tamanho =
                $_FILES['arquivos']['size'][$i];


            // -----------------------------------------
            // Verificar tamanho
            // -----------------------------------------

            if ($tamanho > $tamanho_maximo) {

                throw new Exception(
                    "O arquivo \"$nome_original\" ultrapassa o limite de 10 MB."
                );
            }


            // -----------------------------------------
            // Verificar extensão
            // -----------------------------------------

            $extensao = strtolower(
                pathinfo(
                    $nome_original,
                    PATHINFO_EXTENSION
                )
            );

            if (
                !in_array(
                    $extensao,
                    $extensoes_permitidas,
                    true
                )
            ) {

                throw new Exception(
                    "O tipo de arquivo \"$nome_original\" não é permitido."
                );
            }


            // -----------------------------------------
            // Gerar nome único
            // -----------------------------------------

            $nome_arquivo =
                uniqid('arquivo_', true)
                . '.'
                . $extensao;


            $destino =
                $diretorio . $nome_arquivo;


            // -----------------------------------------
            // Mover arquivo
            // -----------------------------------------

            if (
                !move_uploaded_file(
                    $arquivo_tmp,
                    $destino
                )
            ) {

                throw new Exception(
                    "Não foi possível salvar o arquivo \"$nome_original\"."
                );
            }


            // Guardar para eventual exclusão
            // caso aconteça algum erro posteriormente
            $arquivos_salvos[] = $destino;


            // -----------------------------------------
            // Caminho armazenado no banco
            // -----------------------------------------

            $caminho =
                'arquivos_processos/' .
                $nome_arquivo;


            // -----------------------------------------
            // Registrar arquivo no banco
            // -----------------------------------------

            $stmtArquivo = $conexao->prepare("
                INSERT INTO processos_arquivos (
                    processo_id,
                    nome_original,
                    nome_arquivo,
                    caminho
                )
                VALUES (?, ?, ?, ?)
            ");

            if (!$stmtArquivo) {
                throw new Exception(
                    "Erro ao preparar registro do arquivo."
                );
            }

            $stmtArquivo->bind_param(
                "isss",
                $id_processo,
                $nome_original,
                $nome_arquivo,
                $caminho
            );

            if (!$stmtArquivo->execute()) {
                throw new Exception(
                    "Erro ao registrar o arquivo no banco."
                );
            }

            $stmtArquivo->close();
        }
    }


    // =================================================
    // REGISTRAR ATIVIDADE
    // =================================================

    $nome_usuario = $_SESSION["nome"];
    $id_usuario   = $_SESSION["usuario_id"];

    $tipo   = "criar";
    $objeto = "processo";

    $ano = date(
        "Y",
        strtotime($data_processo)
    );

    $data_atual = date(
        "d/m/Y H:i:s"
    );

    $detalhes =
        "$nome_usuario criou o $objeto "
        . "$n_protocolo/$ano em $data_atual.";


    registrarAtividade(
        $conexao,
        $id_usuario,
        $nome_usuario,
        $tipo,
        $objeto,
        $detalhes
    );


    // =================================================
    // FINALIZAR TRANSAÇÃO
    // =================================================

    $conexao->commit();

    ob_clean();

    echo json_encode([
        "mensagem" => "Processo criado com sucesso."
    ]);


} catch (Exception $e) {

    // ================================================
    // DESFAZER BANCO
    // ================================================

    $conexao->rollback();


    // ================================================
    // EXCLUIR ARQUIVOS QUE JÁ FORAM SALVOS
    // ================================================

    foreach ($arquivos_salvos as $arquivo) {

        if (file_exists($arquivo)) {
            unlink($arquivo);
        }
    }


    // ================================================
    // RETORNAR ERRO
    // ================================================

    ob_clean();

    echo json_encode([
        "mensagem" =>
            "Erro ao criar processo: "
            . $e->getMessage()
    ]);
}
