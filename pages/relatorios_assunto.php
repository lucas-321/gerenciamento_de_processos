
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

// Validar formato das datas
if ($data_inicial && !DateTime::createFromFormat('Y-m-d', $data_inicial)) {
    $data_inicial = '';
}

if ($data_final && !DateTime::createFromFormat('Y-m-d', $data_final)) {
    $data_final = '';
}

// Condições da consulta
$condicoes = "WHERE processos.ativo = 1 AND processos.deleted_at IS NULL";

if ($status === 'finalizados') {
    $condicoes .= " AND status LIKE '%Finalizado%'";
} elseif ($status === 'nao_finalizados') {
    $condicoes .= " AND (status IS NULL OR status NOT LIKE '%Finalizado%')";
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

// Consulta agrupada por assunto
$sql = "SELECT
            assunto,
            assuntos.nome AS nome_assunto,
            COUNT(*) AS quantidade
        FROM processos
        INNER JOIN assuntos ON assuntos.id = processos.assunto
        $condicoes
        GROUP BY assunto
        ORDER BY quantidade DESC, assunto ASC";

$resultado = mysqli_query($conexao, $sql);

if (!$resultado) {
    die("Erro ao gerar relatório: " . mysqli_error($conexao));
}

$relatorios = [];
$total = 0;

while ($dados = mysqli_fetch_assoc($resultado)) {
    $relatorios[] = $dados;
    $total += (int) $dados['quantidade'];
}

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
    <title>Relatório por Assunto</title>

    <link rel="stylesheet" href="../../css/style.css">

    <style>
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
        }

        .filtros select {
            padding: 10px;
            min-width: 220px;
        }

        .cabecalho-relatorio {
            text-align: center;
            margin-bottom: 30px;
        }

        .cabecalho-relatorio h2 {
            margin-bottom: 5px;
        }

        .tabela-relatorio {
            width: 100%;
            border-collapse: collapse;
        }

        .tabela-relatorio th,
        .tabela-relatorio td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        .tabela-relatorio th:last-child,
        .tabela-relatorio td:last-child {
            text-align: center;
            width: 150px;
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
            gap: 10px;
            margin-bottom: 25px;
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

        @media print {
            .filtros,
            .botoes {
                display: none !important;
            }

            .relatorio {
                margin: 0;
                padding: 0;
                max-width: 100%;
            }

            body {
                background: white;
            }
        }
    </style>
</head>

<body>

<div class="relatorio">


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


    <div class="botoes">
        <button onclick="window.print()">Imprimir relatório</button>
    </div>

    <div class="cabecalho-relatorio">

        <h2>RELATÓRIO DE PROCESSOS</h2>

        <h3>Quantidade por Assunto</h3>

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

    <table class="tabela-relatorio">

        <thead>
            <tr>
                <th>Assunto</th>
                <th>Quantidade</th>
            </tr>
        </thead>

        <tbody>

            <?php if (count($relatorios) > 0): ?>

                <?php foreach ($relatorios as $item): ?>

                    <tr>
                        <td>
                            <?= htmlspecialchars($item['nome_assunto'] ?? '') ?>
                        </td>

                        <td>
                            <?= (int) $item['quantidade'] ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="2">
                        Nenhum processo encontrado.
                    </td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

    <div class="total">
        Total de processos: <?= $total ?>
    </div>

</div>

</body>
</html>
