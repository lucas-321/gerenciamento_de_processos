<?php
// session_start();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <title>Agendamento de Vistoria</title>

  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/forms.css">
  <link rel="stylesheet" href="../css/modal.css">
  <link rel="stylesheet" href="../css/documentos.css">
  <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
  <style>
    .order-info {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin: .625rem;
      padding-bottom: .125rem;
      border-bottom: 1px solid #ccc;
    }

    .order-info span {
      width: 50%;
    }

    #despachoForm {
      margin-top: 2rem;
    }

    .campo_oculto {
      display: none;
    }

    .campo_exposto {
      display: flex;
    }

    fieldset {
      margin: .625rem;
      border-radius: 5px;

      flex-direction: column;
    }

    /* Container do NicEdit */
    .editor {
      display: flex;
      flex-direction: column;
      padding: .775rem;
    }

    .form-row{
      display: flex;
      justify-content: space-between;
    }
  </style>

  <script type="text/javascript" src="https://js.nicedit.com/nicEdit-latest.js"></script>

</head>
<body>

  <?php 
    include('header.php');
  ?>


<div class="content">

    <div class="form-model">

        <?php 
            include('utils/process_data.php');
            include('utils/survey_data.php');
        ?>

        <form id="certidaoForm">

            <span style="
                width: 100%;
                text-align: center;
                margin: 1rem;
                border-bottom: 1px solid #000;
            ">
                <h3>Editar Visita</h3>
            </span>


            <!-- Processo -->
            <input 
                type="hidden" 
                name="processo" 
                value="<?php echo $_POST['id']; ?>"
            >


            <!-- ID da vistoria -->
            <input 
                type="hidden" 
                name="id" 
                value="<?php echo $id_vistoria; ?>"
            >


            <!-- =============================
                 Data da visita
            ============================== -->

            <div class="form-group">

                <label for="data_visita">
                    Informe a Data:
                </label>

                <input 
                    type="date" 
                    name="data_visita" 
                    id="data_visita"
                    value="<?php echo $data_vistoria; ?>"
                >

            </div>

            <!-- =============================
                Endereço
            ============================== -->

            <div class="form-group">

                <label for="endereco">
                    Endereço
                </label>

                <div class="editor">

                    <textarea
                        name="endereco"
                        id="endereco"
                        rows="3"
                    ><?php echo $endereco; ?></textarea>

                </div>

            </div>


            <!-- =============================
                 Fiscais responsáveis
            ============================== -->

            <div id="select-usuario" class="form-group">

                <label for="buscaUsuario">
                    <b>Escolha os Fiscais Responsáveis:</b>
                </label>


                <!-- Busca -->
                <input 
                    type="text" 
                    id="buscaUsuario"
                    placeholder="Digite para buscar usuários..."
                    autocomplete="off"
                >


                <!-- Resultados da busca -->
                <ul 
                    id="resultados"
                    style="
                        border:1px solid #ccc;
                        max-height:150px;
                        overflow-y:auto;
                        list-style:none;
                        padding:0;
                        margin:0;
                    "
                >
                </ul>


                <!-- Fiscais já selecionados -->
                <div 
                    id="usuariosSelecionados"
                    style="margin-top:10px;"
                >

                    <?php if (!empty($fiscais_vistoria)): ?>

                        <?php foreach ($fiscais_vistoria as $fiscal): ?>

                            <!-- Input que será enviado para o PHP -->
                            <input
                                type="hidden"
                                name="usuario[]"
                                value="<?php echo $fiscal['id']; ?>"
                            >


                            <!-- Visual do fiscal -->
                            <div
                                class="fiscal-selecionado"
                                data-usuario-id="<?php echo $fiscal['id']; ?>"
                                style="
                                    display:flex;
                                    align-items:center;
                                    justify-content:space-between;
                                    border:1px solid #ccc;
                                    padding:6px 10px;
                                    margin-bottom:5px;
                                    border-radius:4px;
                                    background-color:#f5f5f5;
                                "
                            >

                                <span>
                                    <?php echo htmlspecialchars($fiscal['nome']); ?>
                                </span>


                                <button
                                    type="button"
                                    class="remover-fiscal"
                                    data-id="<?php echo $fiscal['id']; ?>"
                                    style="
                                        margin-left:10px;
                                        border:1px solid #dc3545;
                                        background:#fff;
                                        color:#dc3545;
                                        cursor:pointer;
                                        font-size:18px;
                                        font-weight:bold;
                                        width:28px;
                                        height:28px;
                                        border-radius:4px;
                                        padding:0;
                                        line-height:24px;
                                    "
                                >
                                    ×
                                </button>

                            </div>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </div>

            </div>


            <!-- =============================
                 Informações adicionais
            ============================== -->

            <div class="form-group">

                <label for="informacoes_adicionais">
                    Informações Adicionais
                </label>

                <div class="editor">

                    <textarea
                        name="informacoes_adicionais"
                        id="informacoes_adicionais"
                        rows="3"
                    ><?php echo $informacoes_adicionais; ?></textarea>

                </div>

            </div>

            <div class="form-group">
                <label for="status">Status</label>
                <select name="status" id="status">
                    <option value='<?php echo "$status_vistoria"; ?>'><?php echo "$status_vistoria"; ?></option>
                    <option value="Agendada">Agendada</option>
                    <option value="Remarcada">Remarcada</option>
                    <option value="Cancelada">Cancelada</option>
                    <option value="Concluída">Concluída</option>
                </select>
            </div>


            <!-- Dados do processo -->

            <input
                type="hidden"
                name="data_processo"
                value="<?php echo $data_processo; ?>"
            >

            <input
                type="hidden"
                name="n_protocolo"
                value="<?php echo $n_protocolo; ?>"
            >


            <!-- =============================
                 Botão
            ============================== -->

            <div class="form-group button">

                <button
                    class="form-btn blue-btn"
                    type="submit"
                >
                    Salvar
                </button>

            </div>

        </form>

    </div>

</div>

  <script>

    document.getElementById("certidaoForm").addEventListener("submit", function(e) {
    e.preventDefault();

    const fiscais = document.querySelectorAll(
      'input[name="usuario[]"]'
    );

    if (fiscais.length === 0) {
        alert("Selecione pelo menos um fiscal responsável antes de salvar.");
        return;
    }

    // === SINCRONIZA TODAS AS INSTÂNCIAS nicEdit COM OS TEXTAREAS ===
    nicEditors.findEditor('informacoes_adicionais').saveContent();
    nicEditors.findEditor('endereco').saveContent();
    // Adicione aqui outras instâncias se criar mais

    limparEditorVazio('informacoes_adicionais');
    limparEditorVazio('endereco');

    const formData = new FormData(this);

    fetch("../api/editar_vistoria.php", {
        method: "POST",
        body: formData
    })
    .then(async res => {
        const text = await res.text();
        try {
        return JSON.parse(text);
        } catch {
        console.error("Resposta não é JSON:", text);
        throw new Error("Resposta do servidor inválida");
        }
    })
    .then(data => {
        alert(data.mensagem);
        window.location.href = "lista_visitas.php";
    })
    .catch(err => alert("Erro: " + err.message));
    });

    function filtrarNumeros(campo) {
      campo.value = campo.value
        .replace(/[^0-9.,]/g, '')   // mantém apenas números, ponto e vírgula
        .replace(/(,.*),/g, '$1');  // impede mais de uma vírgula
    }

    let nicTrechoInit = false;

    bkLib.onDomLoaded(function () {
        new nicEditor({fullPanel:true}).panelInstance('informacoes_adicionais');
        new nicEditor({fullPanel:true}).panelInstance('endereco');
    });

    function limparEditorVazio(id) {
        const textarea = document.getElementById(id);
        if (!textarea) return;

        const conteudo = textarea.value
            .replace(/<br\s*\/?>/gi, '')
            .replace(/&nbsp;/gi, '')
            .trim();

        textarea.value = conteudo === '' ? '' : textarea.value;
    }



    //Busca de usuario por termo
    // =====================================================
    // Busca e seleção de múltiplos fiscais - EDIÇÃO
    // =====================================================

    // =====================================================
    // Busca e seleção de múltiplos fiscais - EDIÇÃO
    // =====================================================

    document.addEventListener('DOMContentLoaded', () => {

        const input = document.getElementById('buscaUsuario');
        const resultados = document.getElementById('resultados');
        const usuariosSelecionados = document.getElementById('usuariosSelecionados');

        let timeout;

        // Guarda os IDs dos fiscais já selecionados
        const selecionados = new Set();


        // =================================================
        // Registrar fiscais que já vieram do banco
        // =================================================

        document
            .querySelectorAll('input[name="usuario[]"]')
            .forEach(inputFiscal => {

                selecionados.add(
                    String(inputFiscal.value)
                );

            });


        // =================================================
        // Busca de usuários
        // =================================================

        input.addEventListener('input', () => {

            clearTimeout(timeout);

            const termo = input.value.trim();

            if (termo.length < 1) {

                resultados.innerHTML = '';

                return;
            }


            timeout = setTimeout(() => {

                fetch(
                    `utils/buscar_usuario.php?q=${encodeURIComponent(termo)}`
                )

                .then(resp => resp.json())

                .then(data => {

                    resultados.innerHTML = '';


                    if (!data.length) {

                        resultados.innerHTML =
                            '<li style="padding:8px">Nenhum usuário encontrado</li>';

                        return;
                    }


                    data.forEach(item => {

                        const id = String(item.id);


                        // Não mostrar novamente
                        // quem já está selecionado
                        if (selecionados.has(id)) {
                            return;
                        }


                        const li = document.createElement('li');

                        li.textContent = item.nome;

                        li.style.padding = '8px';

                        li.style.cursor = 'pointer';

                        li.style.borderBottom =
                            '1px solid #eee';


                        li.addEventListener('click', () => {

                            adicionarFiscal(item);

                        });


                        resultados.appendChild(li);

                    });

                })

                .catch(err => {

                    console.error(
                        'Erro ao buscar usuários:',
                        err
                    );

                    resultados.innerHTML =
                        '<li style="padding:8px">Erro na busca</li>';

                });

            }, 300);

        });


        // =================================================
        // Adicionar fiscal
        // =================================================

        function adicionarFiscal(item) {

            const id = String(item.id);


            // Evitar duplicidade
            if (selecionados.has(id)) {
                return;
            }


            selecionados.add(id);


            // =============================================
            // Input hidden
            // =============================================

            const hidden = document.createElement('input');

            hidden.type = 'hidden';

            hidden.name = 'usuario[]';

            hidden.value = item.id;

            hidden.dataset.usuarioId = id;


            // =============================================
            // Visual do fiscal
            // =============================================

            const div = document.createElement('div');

            div.className = 'fiscal-selecionado';

            div.dataset.usuarioId = id;

            div.style.display = 'flex';

            div.style.alignItems = 'center';

            div.style.justifyContent = 'space-between';

            div.style.border = '1px solid #ccc';

            div.style.padding = '6px 10px';

            div.style.marginBottom = '5px';

            div.style.borderRadius = '4px';

            div.style.backgroundColor = '#f5f5f5';


            // Nome
            const span = document.createElement('span');

            span.textContent = item.nome;


            // =============================================
            // Botão remover
            // =============================================

            const botao = document.createElement('button');

            botao.type = 'button';

            botao.textContent = '×';

            botao.className = 'remover-fiscal';

            botao.style.marginLeft = '10px';

            botao.style.border = '1px solid #dc3545';

            botao.style.background = '#fff';

            botao.style.color = '#dc3545';

            botao.style.cursor = 'pointer';

            botao.style.fontSize = '18px';

            botao.style.fontWeight = 'bold';

            botao.style.width = '28px';

            botao.style.height = '28px';

            botao.style.borderRadius = '4px';

            botao.style.padding = '0';

            botao.style.lineHeight = '24px';


            botao.addEventListener('click', () => {

                selecionados.delete(id);

                hidden.remove();

                div.remove();

            });


            div.appendChild(span);

            div.appendChild(botao);


            usuariosSelecionados.appendChild(hidden);

            usuariosSelecionados.appendChild(div);


            input.value = '';

            resultados.innerHTML = '';

            input.focus();

        }


        // =================================================
        // Remover fiscais que já vieram do banco
        // =================================================

        document
            .querySelectorAll('.remover-fiscal')
            .forEach(botao => {

                botao.addEventListener('click', () => {

                    const id = String(
                        botao.dataset.id
                    );


                    selecionados.delete(id);


                    // Remove o input hidden
                    const hidden =
                        document.querySelector(
                            `input[name="usuario[]"][value="${id}"]`
                        );

                    if (hidden) {
                        hidden.remove();
                    }


                    // Remove a linha visual
                    const fiscal =
                        document.querySelector(
                            `.fiscal-selecionado[data-usuario-id="${id}"]`
                        );

                    if (fiscal) {
                        fiscal.remove();
                    }

                });

            });

    });
    
  </script>
  <script src="../js/masks.js"></script>

</body>
</html>



  
