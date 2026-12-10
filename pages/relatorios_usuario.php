
<?php
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ./index.php");
    exit;
}

include('../api/conexao.php');

// Status selecionado
$status = $_GET['status'] ?? 'todos';

$statusPermitidos = ['todos', 'finalizados', 'nao_finalizados'];

if (!in_array($status, $statusPermitidos, true)) {
    $status = 'todos';
}

// Período selecionado
$data_inicial = $_GET['data_inicial'] ?? '';
$data_final = $_GET['data_final'] ?? '';

// Validar datas
function validarData($data) {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
        return '';
    }

    [$ano, $mes, $dia] = array_map('intval', explode('-', $data));

    return checkdate($mes, $dia, $ano) ? $data : '';
}

$data_inicial = validarData($data_inicial);
$data_final = validarData($data_final);

// Condições da consulta
$condicoes = "
    WHERE localizacoes.destino_tipo = 'usuario'
    AND localizacoes.atual = 1
    AND localizacoes.ativo = 1
    AND processos.ativo = 1
    AND processos.deleted_at IS NULL
";

if ($status === 'finalizados') {
    $condicoes .= "
        AND processos.status LIKE '%Finalizado%'
        AND processos.status NOT LIKE '%Não Finalizado%'
    ";

} elseif ($status === 'nao_finalizados') {
    $condicoes .= "
        AND (
            processos.status IS NULL
            OR processos.status NOT LIKE '%Finalizado%'
            OR processos.status LIKE '%Não Finalizado%'
        )
    ";
}

// Filtro por período
if (!empty($data_inicial)) {
    $dataSegura = mysqli_real_escape_string($conexao, $data_inicial);
    $condicoes .= " AND processos.data_processo >= '$dataSegura'";
}

if (!empty($data_final)) {
    $dataSegura = mysqli_real_escape_string($conexao, $data_final);
    $condicoes .= " AND processos.data_processo <= '$dataSegura'";
}

// Verificar período inválido
$erroPeriodo = (
    !empty($data_inicial) &&
    !empty($data_final) &&
    $data_inicial > $data_final
);

// Consulta
$relatorios = [];
$usuariosRelatorio = [];
$totalGeral = 0;

if (!$erroPeriodo) {

    $sql = "
        SELECT
            usuarios.id AS usuario_id,

            COALESCE(
                NULLIF(agentes.nome, ''),
                usuarios.login
            ) AS nome_usuario,

            assuntos.nome AS nome_assunto,

            COUNT(DISTINCT processos.id) AS quantidade

        FROM localizacoes

        INNER JOIN processos
            ON processos.id = localizacoes.id_processo

        INNER JOIN usuarios
            ON usuarios.id = localizacoes.destino_id

        LEFT JOIN agentes
            ON agentes.id = usuarios.agente_id

        INNER JOIN assuntos
            ON assuntos.id = processos.assunto

        $condicoes

        GROUP BY
            usuarios.id,
            usuarios.login,
            agentes.nome,
            processos.assunto,
            assuntos.nome

        ORDER BY
            nome_usuario ASC,
            assuntos.nome ASC
    ";

    $resultado = mysqli_query($conexao, $sql);

    if (!$resultado) {
        die("Erro ao gerar relatório: " . mysqli_error($conexao));
    }

    while ($dados = mysqli_fetch_assoc($resultado)) {

        $usuarioId = $dados['usuario_id'];

        if (!isset($usuariosRelatorio[$usuarioId])) {

            $usuariosRelatorio[$usuarioId] = [
                'nome' => $dados['nome_usuario'],
                'assuntos' => [],
                'total' => 0
            ];
        }

        $quantidade = (int) $dados['quantidade'];

        $usuariosRelatorio[$usuarioId]['assuntos'][] = [
            'assunto' => $dados['nome_assunto'],
            'quantidade' => $quantidade
        ];

        $usuariosRelatorio[$usuarioId]['total'] += $quantidade;

        $totalGeral += $quantidade;
    }
}

// Descrição do status
$descricaoStatus = [
    'todos' => 'Todos os processos',
    'finalizados' => 'Processos finalizados',
    'nao_finalizados' => 'Processos não finalizados'
];

?>

<!DOCTYPE html>
<html lang="pt-br">

<head>

    <meta charset="UTF-8">

    <title>Relatório por Usuário</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
        }

        .relatorio {
            max-width: 900px;
            margin: 30px auto;
            padding: 30px;
            background: white;
        }

        .filtros {
            display: flex;
            align-items: end;
            gap: 15px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }

        .filtros div {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .filtros input,
        .filtros select {
            padding: 10px;
            min-width: 180px;
        }

        .cabecalho-relatorio {
            text-align: center;
            margin-bottom: 30px;
        }

        .cabecalho-relatorio h2 {
            margin-bottom: 5px;
        }

        .usuario-bloco {
            margin-bottom: 30px;
            page-break-inside: avoid;
        }

        .usuario-titulo {
            font-size: 17px;
            font-weight: bold;
            padding: 10px;
            background: #eee;
            border-bottom: 2px solid #ccc;
        }

        .tabela-relatorio {
            width: 100%;
            border-collapse: collapse;
        }

        .tabela-relatorio th,
        .tabela-relatorio td {
            padding: 10px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        .tabela-relatorio th:last-child,
        .tabela-relatorio td:last-child {
            text-align: center;
            width: 150px;
        }

        .subtotal {
            font-weight: bold;
            background: #f5f5f5;
        }

        .total {
            font-weight: bold;
            margin-top: 25px;
            text-align: right;
            font-size: 18px;
        }

        .botoes {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 25px;
        }

        @media print {

            body {
                background: white;
            }

            .filtros,
            .botoes {
                display: none !important;
            }

            .relatorio {
                margin: 0;
                padding: 0;
                max-width: 100%;
            }

            .usuario-titulo {
                background: #eee !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .subtotal {
                background: #f5f5f5 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

        }

    </style>

</head>

<body>

<div class="relatorio">

    <!-- FILTROS -->

    <form method="GET" class="filtros">

        <div>

            <label for="status">Situação dos processos</label>

            <select name="status" id="status">

                <option value="todos"
                    <?= $status === 'todos' ? 'selected' : '' ?>>
                    Todos
                </option>

                <option value="finalizados"
                    <?= $status === 'finalizados' ? 'selected' : '' ?>>
                    Finalizados
                </option>

                <option value="nao_finalizados"
                    <?= $status === 'nao_finalizados' ? 'selected' : '' ?>>
                    Não finalizados
                </option>

            </select>

        </div>

        <div>

            <label for="data_inicial">Data inicial</label>

            <input
                type="date"
                name="data_inicial"
                id="data_inicial"
                value="<?= htmlspecialchars($data_inicial) ?>"
            >

        </div>

        <div>

            <label for="data_final">Data final</label>

            <input
                type="date"
                name="data_final"
                id="data_final"
                value="<?= htmlspecialchars($data_final) ?>"
            >

        </div>

        <button type="submit">Consultar</button>

    </form>

    <!-- IMPRESSÃO -->

    <div class="botoes">

        <button onclick="window.print()">
            Imprimir relatório
        </button>

    </div>

    <!-- CABEÇALHO -->

    <div class="cabecalho-relatorio">

        <h2>RELATÓRIO DE PROCESSOS</h2>

        <h3>Processos por Usuário</h3>

        <p>
            <?= htmlspecialchars($descricaoStatus[$status]) ?>
        </p>

        <p>

            Período:

            <?php

            if ($data_inicial && $data_final) {

                echo date('d/m/Y', strtotime($data_inicial))
                    . ' até ' .
                    date('d/m/Y', strtotime($data_final));

            } elseif ($data_inicial) {

                echo 'A partir de ' .
                    date('d/m/Y', strtotime($data_inicial));

            } elseif ($data_final) {

                echo 'Até ' .
                    date('d/m/Y', strtotime($data_final));

            } else {

                echo 'Todos os períodos';

            }

            ?>

        </p>

        <p>
            Emissão: <?= date('d/m/Y H:i') ?>
        </p>

    </div>

    <!-- RESULTADOS -->

    <?php if ($erroPeriodo): ?>

        <p> A data inicial não pode ser posterior à data final. </p>

    <?php elseif (count($usuariosRelatorio) > 0): ?>

        <?php foreach ($usuariosRelatorio as $usuario): ?>

            <div class="usuario-bloco">

                <div class="usuario-titulo">

                    <?= htmlspecialchars($usuario['nome']) ?>

                </div>

                <table class="tabela-relatorio">

                    <thead>

                        <tr>
                            <th>Assunto</th>
                            <th>Quantidade</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($usuario['assuntos'] as $item): ?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars($item['assunto']) ?>
                                </td>

                                <td>
                                    <?= $item['quantidade'] ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                        <tr class="subtotal">

                            <td>Subtotal</td>

                            <td>
                                <?= $usuario['total'] ?>
                            </td>

                        </tr>

                    </tbody>

                </table>

            </div>

        <?php endforeach; ?>

        <div class="total">

            Total geral: <?= $totalGeral ?> processos

        </div>

    <?php else: ?>

        <p>Nenhum processo encontrado.</p>

    <?php endif; ?>

</div>

</body>
</html>
