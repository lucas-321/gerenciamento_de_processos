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
      ?>

      <form id="certidaoForm">

        <span style="width: 100%; text-align: center; margin: 1rem; border-bottom: 1px solid #000;"><h3>Agendar Visita</h3></span>

        <input type="hidden" name="processo" value="<?php echo $_POST['id']; ?>">

        <div class="form-group">
          <label for="data_visita">Informe a Data:</label>
          <input type="date" name="data_visita" id="data_visita"></input>
        </div>

        <div class="form-group">
          <label for="endereco">Endereço</label>
          <div class="editor"><textarea name="endereco" id="endereco" rows="3"></textarea></div>
        </div>

        <div id="select-usuario" class="form-group">

          <label for="buscaUsuario">
              <b>Escolha os Fiscais Responsáveis:</b>
          </label>

          <input 
              type="text" 
              id="buscaUsuario"
              placeholder="Digite para buscar usuários..."
              autocomplete="off"
          >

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
          ></ul>

          <div 
              id="usuariosSelecionados"
              style="margin-top:10px;"
          ></div>

      </div>

        <!-- Fim do Teste -->

        <div class="form-group">
          <label for="informacoes_adicionais">Informações Adicionais</label>
          <div class="editor"><textarea name="informacoes_adicionais" id="informacoes_adicionais" rows="3"></textarea></div>
        </div>

        <div class="form-group">
          <label for="status">Status</label>
          <select name="status" id="status">
            <option value="Agendada">Agendada</option>
            <option value="Remarcada">Remarcada</option>
            <option value="Cancelada">Cancelada</option>
            <option value="Concluída">Concluída</option>
          </select>
        </div>
            
        <!-- Fim -->

        <div class="form-group button">
            <button class="form-btn blue-btn" type="submit">Salvar</button>
        </div>

      </form>

    </div>

  </div>

  <script>

    document.getElementById("certidaoForm").addEventListener("submit", function(e) {
    e.preventDefault();

    // const usuario = document.getElementById('usuario').value;

    // if (!usuario) {
    //     alert("Selecione um fiscal responsável antes de salvar.");
    //     return;
    // }

    const fiscais = document.querySelectorAll('input[name="usuario[]"]');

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

    fetch("../api/agendar_vistoria.php", {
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
    // document.addEventListener('DOMContentLoaded', () => {
    // const input = document.getElementById('buscaUsuario');
    // const usuario = document.getElementById('usuario');
    // const resultados = document.getElementById('resultados');
    // let timeout;

    // input.addEventListener('input', () => {
    //     clearTimeout(timeout);
    //     const termo = input.value.trim();
    //     if (termo.length < 1) {
    //     resultados.innerHTML = '';
    //     return;
    //     }

    //     timeout = setTimeout(() => {
    //     fetch(`utils/buscar_usuario.php?q=${encodeURIComponent(termo)}`)
    //         .then(resp => resp.json())
    //         .then(data => {
    //         resultados.innerHTML = '';
    //         if (!data.length) {
    //             resultados.innerHTML = '<li style="padding:4px">Nenhum usuário encontrada</li>';
    //             return;
    //         }

    //         data.forEach(item => {
    //             const li = document.createElement('li');
    //             li.textContent = item.nome;  // usa o campo "nome" retornado
    //             li.style.padding = '4px';
    //             li.style.cursor = 'pointer';
    //             li.addEventListener('click', () => {
    //             input.value = item.nome;
    //             resultados.innerHTML = '';
    //             // Se precisar guardar o ID, você pode criar um input hidden:
    //             document.getElementById('usuario').value = item.id;
    //             });
    //             resultados.appendChild(li);
    //         });
    //         })
    //         .catch(err => {
    //         console.error('Erro ao buscar usuários:', err);
    //         resultados.innerHTML = '<li style="padding:4px">Erro na busca</li>';
    //         });
    //     }, 300); // delay para evitar muitas requisições
    // });
    // });
    // =====================================================
    // Busca e seleção de múltiplos fiscais
    // =====================================================
    document.addEventListener('DOMContentLoaded', () => {

        const input = document.getElementById('buscaUsuario');
        const resultados = document.getElementById('resultados');
        const usuariosSelecionados = document.getElementById('usuariosSelecionados');

        let timeout;

        // Guarda os IDs dos usuários já selecionados
        const selecionados = new Set();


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

                fetch(`utils/buscar_usuario.php?q=${encodeURIComponent(termo)}`)

                    .then(resp => resp.json())

                    .then(data => {

                        resultados.innerHTML = '';

                        if (!data.length) {

                            resultados.innerHTML =
                                '<li style="padding:8px">Nenhum usuário encontrado</li>';

                            return;
                        }


                        data.forEach(item => {

                            // Se já estiver selecionado,
                            // não precisamos mostrar novamente
                            if (selecionados.has(String(item.id))) {
                                return;
                            }


                            const li = document.createElement('li');
                            const botao = document.createElement('button');

                            li.textContent = item.nome;

                            li.style.padding = '8px';
                            li.style.cursor = 'pointer';
                            li.style.borderBottom = '1px solid #eee';
                            


                            // =========================================
                            // Selecionar usuário
                            // =========================================
                            li.addEventListener('click', () => {

                                adicionarFiscal(item);

                            });


                            resultados.appendChild(li);

                        });

                    })

                    .catch(err => {

                        console.error('Erro ao buscar usuários:', err);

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


            // Evita duplicidade
            if (selecionados.has(id)) {
                return;
            }


            selecionados.add(id);


            // =============================================
            // Cria o input hidden
            // =============================================
            const hidden = document.createElement('input');

            hidden.type = 'hidden';
            hidden.name = 'usuario[]';
            hidden.value = item.id;

            hidden.dataset.usuarioId = id;


            // =============================================
            // Cria visual do fiscal selecionado
            // =============================================
            const div = document.createElement('div');

            div.style.display = 'flex';
            div.style.alignItems = 'center';
            div.style.justifyContent = 'space-between';
            div.style.border = '1px solid #ccc';
            div.style.padding = '6px 10px';
            div.style.marginBottom = '5px';
            div.style.borderRadius = '4px';
            div.style.backgroundColor = '#f5f5f5';

            div.dataset.usuarioId = id;


            // Nome
            const span = document.createElement('span');

            span.textContent = item.nome;


            // Botão remover
            const botao = document.createElement('button');

            botao.type = 'button';
            botao.textContent = '×';

            botao.style.marginLeft = '10px';
            botao.style.border = 'none';
            botao.style.background = 'transparent';
            botao.style.cursor = 'pointer';
            botao.style.fontSize = '18px';
            botao.style.fontWeight = 'bold';
            botao.style.color = '#000';


            botao.addEventListener('click', () => {

                selecionados.delete(id);

                hidden.remove();
                div.remove();

            });


            div.appendChild(span);
            div.appendChild(botao);


            usuariosSelecionados.appendChild(hidden);
            usuariosSelecionados.appendChild(div);


            // Limpa a busca
            input.value = '';

            resultados.innerHTML = '';

            input.focus();

        }

    });
    //Fim
    
  </script>
  <script src="../js/masks.js"></script>

</body>
</html>



  
