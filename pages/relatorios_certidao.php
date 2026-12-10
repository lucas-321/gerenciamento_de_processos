<?php
session_start();

include('../api/conexao.php');

if (!isset($_SESSION['usuario_id'])) {
    header('Location: ./index.php');
    exit;
}

// Filtros
$dataInicial = $_GET['data_inicial'] ?? '';
$dataFinal = $_GET['data_final'] ?? '';

function validarData($data) {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
        return '';
    }

    [$ano, $mes, $dia] = array_map('intval', explode('-', $data));

    return checkdate($mes, $dia, $ano) ? $data : '';
}

$dataInicial = validarData($dataInicial);
$dataFinal = validarData($dataFinal);

$condicoes = "
    WHERE certidoes.ativo = 1
    AND certidoes.deleted_at IS NULL
";

if ($dataInicial !== '') {
    $dataSegura = mysqli_real_escape_string($conexao, $dataInicial);
    $condicoes .= " AND certidoes.data_certidao >= '$dataSegura'";
}

if ($dataFinal !== '') {
    $dataSegura = mysqli_real_escape_string($conexao, $dataFinal);
    $condicoes .= " AND certidoes.data_certidao <= '$dataSegura'";
}

// Consulta
$sql = "
    SELECT
        certidoes.tipo,
        COUNT(*) AS quantidade
    FROM certidoes
    $condicoes
    GROUP BY certidoes.tipo
    ORDER BY quantidade DESC, certidoes.tipo ASC
";

$resultado = mysqli_query($conexao, $sql);

if (!$resultado) {
    die('Erro ao consultar certidões: ' . mysqli_error($conexao));
}

$totalGeral = 0;
$certidoesRelatorio = [];

while ($linha = mysqli_fetch_assoc($resultado)) {
    $certidoesRelatorio[] = $linha;
    $totalGeral += (int) $linha['quantidade'];
}

// Descrição do período
if ($dataInicial && $dataFinal) {
    $periodo = date('d/m/Y', strtotime($dataInicial)) .
        ' até ' . date('d/m/Y', strtotime($dataFinal));
} elseif ($dataInicial) {
    $periodo = 'A partir de ' . date('d/m/Y', strtotime($dataInicial));
} elseif ($dataFinal) {
    $periodo = 'Até ' . date('d/m/Y', strtotime($dataFinal));
} else {
    $periodo = 'Todos os períodos';
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <title>Relatório de Certidões</title>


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
        
        @media print {
            .filtros,
            .botoes {
                display: none !important;
            }

            body {
                background: white;
            }
        }
    </style>
</head>

<body>

    <div class="container">

        <h2>Relatório de Certidões Elaboradas</h2>

        <div class="filtros">

            <form method="GET">

                <label>Data inicial:</label>
                <input
                    type="date"
                    name="data_inicial"
                    value="<?= htmlspecialchars($dataInicial) ?>"
                >

                <label>Data final:</label>
                <input
                    type="date"
                    name="data_final"
                    value="<?= htmlspecialchars($dataFinal) ?>"
                >

                <button type="submit">Filtrar</button>

                <a href="certidoes_relatorio.php">
                    Limpar filtros
                </a>

            </form>

        </div>

        <div class="cabecalho-relatorio">

            <h3>Quantidade de Certidões por Tipo</h3>

            <p>
                <strong>Período:</strong>
                <?= htmlspecialchars($periodo) ?>
            </p>

        </div>

        <table class="table">

            <thead>
                <tr>
                    <th>Tipo de certidão</th>
                    <th>Quantidade</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($certidoesRelatorio) > 0): ?>

                    <?php foreach ($certidoesRelatorio as $certidao): ?>

                        <tr>
                            <td>
                                <?= htmlspecialchars($certidao['tipo']) ?>
                            </td>

                            <td>
                                <?= (int) $certidao['quantidade'] ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="2">
                            Nenhuma certidão encontrada no período.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

            <tfoot>
                <tr>
                    <th>Total geral</th>
                    <th><?= $totalGeral ?></th>
                </tr>
            </tfoot>

        </table>

        <div class="botoes">
            <button onclick="window.print()">Imprimir relatório</button>
        </div>

    </div>

</body>
</html>