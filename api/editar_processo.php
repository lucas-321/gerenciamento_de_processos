<?php

ob_start();
session_start();

include("conexao.php");
include("funcoes.php");

header('Content-Type: application/json; charset=utf-8');


/*
|--------------------------------------------------------------------------
| Verificação de acesso
|--------------------------------------------------------------------------
*/

if (
    !isset($_SESSION["categoria"]) ||
    ($_SESSION["categoria"] != 1 &&
     $_SESSION["categoria"] != 2 &&
     $_SESSION["categoria"] != 3)
) {
    echo json_encode([
        "sucesso" => false,
        "mensagem" => "Acesso negado. Apenas usuários autorizados podem alterar processos."
    ]);
    exit;
}


/*
|--------------------------------------------------------------------------
| Dados recebidos
|--------------------------------------------------------------------------
*/

$id = isset($_POST["id"]) ? (int) $_POST["id"] : 0;

if ($id <= 0) {
    echo json_encode([
        "sucesso" => false,
        "mensagem" => "Processo inválido."
    ]);
    exit;
}

$n_protocolo = $_POST["n_protocolo"] ?? "";
$data_processo = $_POST["data_processo"] ?? "";
$assunto = $_POST["assunto"] ?? "";

$inscricoes = isset($_POST["inscricao"])
    ? $_POST["inscricao"]
    : [];

$inscricao = implode(", ", $inscricoes);

$nome_interessado = $_POST["nome_interessado"] ?? "";
$cpf = $_POST["cpf_cnpj"] ?? "";
$email = $_POST["email"] ?? "";
$telefone = $_POST["telefone"] ?? "";
$observacoes = $_POST["observacoes"] ?? "";

$nome_assunto = $_POST["nome_assunto"] ?? "";


/*
|--------------------------------------------------------------------------
| Configuração dos arquivos
|--------------------------------------------------------------------------
*/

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

$tamanho_maximo = 10 * 1024 * 1024; // 10 MB

$arquivos_salvos = [];


/*
|--------------------------------------------------------------------------
| Transação
|--------------------------------------------------------------------------
*/

$conexao->begin_transaction();


try {

    /*
    |--------------------------------------------------------------------------
    | 1. Buscar dados antigos
    |--------------------------------------------------------------------------
    */

    $stmtOld = $conexao->prepare("
        SELECT
            n_protocolo,
            data_processo,
            assunto,
            inscricao,
            nome_interessado,
            cpf_cnpj,
            email,
            telefone,
            observacoes,
            assuntos.nome AS n_assunto
        FROM processos
        INNER JOIN assuntos
            ON assuntos.id = processos.assunto
        WHERE processos.id = ?
    ");

    $stmtOld->bind_param("i", $id);
    $stmtOld->execute();

    $resultado = $stmtOld->get_result();
    $antigo = $resultado->fetch_assoc();

    $stmtOld->close();

    if (!$antigo) {
        throw new Exception("Processo não encontrado.");
    }


    /*
    |--------------------------------------------------------------------------
    | 2. Atualizar processo
    |--------------------------------------------------------------------------
    */

    $querySessao = "
        UPDATE processos
        SET
            n_protocolo = ?,
            data_processo = ?,
            assunto = ?,
            inscricao = ?,
            nome_interessado = ?,
            cpf_cnpj = ?,
            email = ?,
            telefone = ?,
            observacoes = ?
        WHERE id = ?
    ";

    $params = [
        $n_protocolo,
        $data_processo,
        $assunto,
        $inscricao,
        $nome_interessado,
        $cpf,
        $email,
        $telefone,
        $observacoes,
        $id
    ];

    $types = "isissssssi";

    $stmt = $conexao->prepare($querySessao);
    $stmt->bind_param($types, ...$params);

    if (!$stmt->execute()) {
        throw new Exception("Não foi possível atualizar o processo.");
    }

    $stmt->close();


    /*
    |--------------------------------------------------------------------------
    | 3. Adicionar novos arquivos
    |--------------------------------------------------------------------------
    */

    if (
        isset($_FILES['arquivos']) &&
        isset($_FILES['arquivos']['name']) &&
        is_array($_FILES['arquivos']['name'])
    ) {

        /*
        | Cria a pasta caso ainda não exista
        */

        if (!is_dir($diretorio)) {

            if (!mkdir($diretorio, 0755, true)) {
                throw new Exception("Não foi possível criar o diretório de arquivos.");
            }
        }


        /*
        | Percorre todos os arquivos enviados
        */

        foreach ($_FILES['arquivos']['name'] as $indice => $nome_original) {

            /*
            | Ignora campos vazios
            */

            if (
                empty($nome_original) &&
                $_FILES['arquivos']['error'][$indice] === UPLOAD_ERR_NO_FILE
            ) {
                continue;
            }


            /*
            | Verifica erro do upload
            */

            $erro = $_FILES['arquivos']['error'][$indice];

            if ($erro !== UPLOAD_ERR_OK) {
                throw new Exception(
                    "Erro ao enviar o arquivo: " . $nome_original
                );
            }


            /*
            | Tamanho máximo
            */

            $tamanho = $_FILES['arquivos']['size'][$indice];

            if ($tamanho > $tamanho_maximo) {

                throw new Exception(
                    "O arquivo \"$nome_original\" ultrapassa o limite de 10 MB."
                );
            }


            /*
            | Extensão
            */

            $extensao = strtolower(
                pathinfo($nome_original, PATHINFO_EXTENSION)
            );

            if (!in_array($extensao, $extensoes_permitidas)) {

                throw new Exception(
                    "O arquivo \"$nome_original\" possui uma extensão não permitida."
                );
            }


            /*
            | Nome físico único
            */

            $nome_arquivo = uniqid('arquivo_', true) . '.' . $extensao;

            $caminho_fisico = $diretorio . $nome_arquivo;

            /*
            | Caminho salvo no banco
            */

            $caminho_banco = 'arquivos_processos/' . $nome_arquivo;


            /*
            | Move arquivo
            */

            if (
                !move_uploaded_file(
                    $_FILES['arquivos']['tmp_name'][$indice],
                    $caminho_fisico
                )
            ) {

                throw new Exception(
                    "Não foi possível salvar o arquivo \"$nome_original\"."
                );
            }


            /*
            | Guarda o arquivo para possível limpeza
            | caso alguma etapa posterior falhe.
            */

            $arquivos_salvos[] = $caminho_fisico;


            /*
            | Insere no banco
            */

            $stmtArquivo = $conexao->prepare("
                INSERT INTO processos_arquivos
                (
                    processo_id,
                    nome_original,
                    nome_arquivo,
                    caminho
                )
                VALUES (?, ?, ?, ?)
            ");

            $stmtArquivo->bind_param(
                "isss",
                $id,
                $nome_original,
                $nome_arquivo,
                $caminho_banco
            );

            if (!$stmtArquivo->execute()) {

                $stmtArquivo->close();

                throw new Exception(
                    "Não foi possível registrar o arquivo \"$nome_original\" no banco de dados."
                );
            }

            $stmtArquivo->close();
        }
    }


    /*
    |--------------------------------------------------------------------------
    | 4. Montar log das alterações
    |--------------------------------------------------------------------------
    */

    $alteracoes = [];

    if ($antigo["n_protocolo"] !== $n_protocolo) {

        $alteracoes[] =
            "nº de protocolo de \"{$antigo['n_protocolo']}\" para \"$n_protocolo\"";
    }


    if ($antigo["data_processo"] !== $data_processo) {

        $alteracoes[] =
            "data_processo de \"{$antigo['data_processo']}\" para \"$data_processo\"";
    }


    if ($antigo["assunto"] != $assunto) {

        $alteracoes[] =
            "assunto de \"{$antigo['n_assunto']}\" para \"$nome_assunto\"";
    }


    if ($antigo["inscricao"] !== $inscricao) {

        $alteracoes[] =
            "inscrição de \"{$antigo['inscricao']}\" para \"$inscricao\"";
    }


    if ($antigo["nome_interessado"] !== $nome_interessado) {

        $alteracoes[] =
            "nome do interessado de \"{$antigo['nome_interessado']}\" para \"$nome_interessado\"";
    }


    if ($antigo["cpf_cnpj"] !== $cpf) {

        $alteracoes[] =
            "CPF ou CNPJ de \"{$antigo['cpf_cnpj']}\" para \"$cpf\"";
    }


    if ($antigo["email"] !== $email) {

        $alteracoes[] =
            "e-mail de \"{$antigo['email']}\" para \"$email\"";
    }


    if ($antigo["telefone"] !== $telefone) {

        $alteracoes[] =
            "telefone do interessado de \"{$antigo['telefone']}\" para \"$telefone\"";
    }


    if ($antigo["observacoes"] !== $observacoes) {

        $alteracoes[] =
            "observações do interessado de \"{$antigo['observacoes']}\" para \"$observacoes\"";
    }


    /*
    |--------------------------------------------------------------------------
    | Registrar arquivos adicionados no log
    |--------------------------------------------------------------------------
    */

    if (!empty($arquivos_salvos)) {

        $quantidade_arquivos = count($arquivos_salvos);

        if ($quantidade_arquivos == 1) {

            $alteracoes[] = "adicionou 1 arquivo ao processo";

        } else {

            $alteracoes[] =
                "adicionou $quantidade_arquivos arquivos ao processo";
        }
    }


    /*
    |--------------------------------------------------------------------------
    | 5. Registrar atividade
    |--------------------------------------------------------------------------
    */

    if (!empty($alteracoes)) {

        $alteracoesTexto = implode("; ", $alteracoes);

        $data_atual = date("d/m/Y H:i:s");

        $nome_usuario = $_SESSION["nome"];
        $id_usuario = $_SESSION["usuario_id"];

        $tipo = "editar";
        $objeto = "processo";

        $ano = date("Y", strtotime($data_processo));

        $detalhes =
            "$nome_usuario alterou o $objeto $n_protocolo/$ano: "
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
    | 6. Confirmar transação
    |--------------------------------------------------------------------------
    */

    $conexao->commit();

    ob_clean();

    echo json_encode([
        "sucesso" => true,
        "mensagem" => "Processo alterado com sucesso."
    ]);

} catch (Exception $e) {

    /*
    |--------------------------------------------------------------------------
    | Desfazer banco
    |--------------------------------------------------------------------------
    */

    $conexao->rollback();


    /*
    |--------------------------------------------------------------------------
    | Remover arquivos físicos que foram salvos
    |--------------------------------------------------------------------------
    */

    foreach ($arquivos_salvos as $arquivo_fisico) {

        if (
            file_exists($arquivo_fisico) &&
            is_file($arquivo_fisico)
        ) {
            unlink($arquivo_fisico);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Retornar erro
    |--------------------------------------------------------------------------
    */

    ob_clean();

    echo json_encode([
        "sucesso" => false,
        "mensagem" => "Erro ao atualizar processo: " . $e->getMessage()
    ]);
}
?>