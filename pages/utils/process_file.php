<style>
  .arquivos-lista {
      display: flex;
      flex-direction: column;
      gap: 10px;
      margin-top: 10px;
  }

  .arquivo-item {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 15px;
      padding: 12px;
      border: 1px solid #ddd;
      border-radius: 6px;
      background: #f8f8f8;
  }

  .arquivo-info {
      display: flex;
      align-items: center;
      gap: 10px;
      min-width: 0;
  }

  .arquivo-info strong {
      display: block;
      word-break: break-word;
  }

  .arquivo-info small {
      display: block;
      color: #777;
      margin-top: 3px;
  }

  .arquivo-acoes {
      display: flex;
      gap: 8px;
      flex-shrink: 0;
  }

  .sem-arquivos {
      color: #777;
      margin: 10px 0;
  }

  @media (max-width: 600px) {

      .arquivo-item {
          flex-direction: column;
          align-items: stretch;
      }

      .arquivo-acoes {
          width: 100%;
      }

      .arquivo-acoes .form-btn {
          flex: 1;
      }
  }
  </style>


<?php 
    include('../api/conexao.php');

    if (!isset($_SESSION['usuario_id'])) {
        header("Location: ./index.php");
        exit;
    }

        // Arquivos
        $arquivos_processo = [];

        $id_processo = (int) $_POST['id'];

        $stmtArquivos = $conexao->prepare("
            SELECT
                id,
                nome_original,
                nome_arquivo,
                caminho,
                created_at
            FROM processos_arquivos
            WHERE processo_id = ?
            ORDER BY id DESC
        ");

        $stmtArquivos->bind_param("i", $id_processo);
        $stmtArquivos->execute();

        $resultArquivos = $stmtArquivos->get_result();

        while ($arquivo = $resultArquivos->fetch_assoc()) {
            $arquivos_processo[] = $arquivo;
        }

        $stmtArquivos->close();

?>

<!-- Arquivos -->
<div class="form-group">

    <span style="margin: .625rem;"><b>Arquivos do Processo</b></span>

    <?php if (!empty($arquivos_processo)): ?>

        <div class="arquivos-lista">

            <?php foreach ($arquivos_processo as $arquivo): ?>

                <div class="arquivo-item" id="arquivo-<?php echo $arquivo['id']; ?>">

                    <div class="arquivo-info">

                        <span class="material-icons">
                            description
                        </span>

                        <div>
                            <strong>
                                <?php
                                echo htmlspecialchars(
                                    $arquivo['nome_original'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                                ?>
                            </strong>

                            <small>
                                <?php
                                echo date(
                                    'd/m/Y H:i',
                                    strtotime($arquivo['created_at'])
                                );
                                ?>
                            </small>
                        </div>

                    </div>


                    <div class="arquivo-acoes">

                        <a
                            href="../api/baixar_arquivo_processo.php?id=<?php echo $arquivo['id']; ?>"
                            target="_blank"
                            class="form-btn green-btn"
                        >
                            Visualizar
                        </a>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    <?php else: ?>
        <div style="margin: 0 1rem;">
        <p class="sem-arquivos">
            Nenhum arquivo anexado a este processo.
        </p>
        </div>

    <?php endif; ?>

</div>
<!-- Fim arquivos -->