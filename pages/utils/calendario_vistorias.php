<style>
.visitas-hoje {
    width: 70%;
    margin-bottom: 25px;
    border: 1px solid #ddd;
    border-radius: 6px;
    background: #fff;
    overflow: hidden;
}

.visitas-hoje-titulo {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 15px;
    background: #f5f5f5;
    border-bottom: 1px solid #ddd;
    font-size: 16px;
}

.visitas-hoje-titulo span {
    font-weight: bold;
}

.visitas-hoje-titulo strong {
    font-size: 14px;
}

.visitas-hoje-vazio {
    padding: 20px;
    text-align: center;
    color: #666;
}

.visita-hoje-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    padding: 15px;
    border-bottom: 1px solid #eee;
}

.visita-hoje-item:last-child {
    border-bottom: none;
}

.visita-hoje-info {
    flex: 1;
    line-height: 1.7;
}

.visita-hoje-processo {
    font-size: 16px;
    margin-bottom: 3px;
}

.visita-hoje-observacao {
    margin-top: 5px;
    color: #555;
}

.visita-hoje-acoes {
    flex-shrink: 0;
}

@media (max-width: 700px) {

    .visita-hoje-item {
        flex-direction: column;
        align-items: stretch;
    }

    .visita-hoje-acoes {
        width: 100%;
    }

    .visita-hoje-acoes button {
        width: 100%;
    }

    .visitas-hoje-titulo {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
    }
}
</style>
<?php

/*
|--------------------------------------------------------------------------
| Visitas agendadas para hoje
|--------------------------------------------------------------------------
*/

$data_hoje = date('Y-m-d');

$sqlHoje = "
    SELECT
        vistorias.id AS id_vistoria,
        vistorias.processo,
        vistorias.data_visita,
        vistorias.informacoes_adicionais,
        vistorias.endereco,

        processos.n_protocolo,
        processos.data_processo,
        processos.nome_interessado,

        GROUP_CONCAT(
            agentes.nome
            ORDER BY agentes.nome
            SEPARATOR ', '
        ) AS fiscais

    FROM vistorias

    INNER JOIN processos
        ON processos.id = vistorias.processo

    LEFT JOIN vistoria_fiscais
        ON vistoria_fiscais.vistoria_id = vistorias.id

    LEFT JOIN usuarios
        ON usuarios.id = vistoria_fiscais.usuario_id

    LEFT JOIN agentes
        ON agentes.id = usuarios.agente_id

    WHERE vistorias.ativo = 1
      AND processos.ativo = 1
      AND DATE(vistorias.data_visita) = ?

    GROUP BY
        vistorias.id,
        vistorias.processo,
        vistorias.data_visita,
        vistorias.informacoes_adicionais,
        processos.n_protocolo,
        processos.data_processo,
        processos.nome_interessado

    ORDER BY vistorias.data_visita ASC
";

$stmtHoje = $conexao->prepare($sqlHoje);

if (!$stmtHoje) {
    echo '<div class="list-items">
            <span>Erro ao consultar as visitas de hoje.</span>
          </div>';
} else {

    $stmtHoje->bind_param("s", $data_hoje);
    $stmtHoje->execute();

    $resultadoHoje = $stmtHoje->get_result();

    /*
    |--------------------------------------------------------------------------
    | Cabeçalho
    |--------------------------------------------------------------------------
    */

    echo "
    <div class='visitas-hoje'>

        <div class='visitas-hoje-titulo'>
            <span>📅 Visitas de Hoje</span>
            <strong>" . date('d/m/Y') . "</strong>
        </div>
    ";

    /*
    |--------------------------------------------------------------------------
    | Nenhuma visita
    |--------------------------------------------------------------------------
    */

    if ($resultadoHoje->num_rows === 0) {

        echo "
            <div class='visitas-hoje-vazio'>
                Nenhuma visita agendada para hoje.
            </div>
        ";

    } else {

        /*
        |--------------------------------------------------------------------------
        | Lista de visitas
        |--------------------------------------------------------------------------
        */

        while ($visita = $resultadoHoje->fetch_assoc()) {

            $id_vistoria = (int) $visita['id_vistoria'];
            $id_processo = (int) $visita['processo'];

            $protocolo = htmlspecialchars(
                $visita['n_protocolo']
            );

            $ano = date(
                'Y',
                strtotime($visita['data_processo'])
            );

            $interessado = htmlspecialchars(
                $visita['nome_interessado']
            );

            $fiscais = !empty($visita['fiscais'])
                ? htmlspecialchars($visita['fiscais'])
                : 'Nenhum fiscal informado';

            $informacoes = trim(
                strip_tags(
                    $visita['informacoes_adicionais'] ?? ''
                )
            );

            $endereco = trim(
                strip_tags(
                    $visita['endereco'] ?? ''
                )
            );

            $dataVisita = date(
                'd/m/Y',
                strtotime($visita['data_visita'])
            );

            echo "
            <div class='visita-hoje-item'>

                <div class='visita-hoje-info'>

                    <div class='visita-hoje-processo'>
                        <strong>Processo:</strong>
                        {$protocolo}/{$ano}
                    </div>

                    <div>
                        <strong>Interessado:</strong>
                        {$interessado}
                    </div>

                    <div>
                        <strong>Fiscal(is):</strong>
                        {$fiscais}
                    </div>

                    <div>
                        <strong>Endereço:</strong>
                        {$endereco}
                    </div>
            ";

            if ($informacoes !== '') {

                $informacoes = htmlspecialchars(
                    $informacoes
                );

                echo "
                    <div class='visita-hoje-observacao'>
                        <strong>Informações:</strong>
                        {$informacoes}
                    </div>
                ";
            }

            echo "
                </div>

                <div class='visita-hoje-acoes'>

                    <form
                        method='POST'
                        action='editar_vistoria.php'
                    >

                        <input
                            type='hidden'
                            name='id'
                            value='{$id_processo}'
                        >

                        <button
                            class='list-btn blue-btn'
                            type='submit'
                        >
                            Editar
                        </button>

                    </form>

                </div>

            </div>
            ";
        }
    }

    echo "
    </div>
    ";

    $stmtHoje->close();
}
?>

