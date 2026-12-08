// MeuBolso - frontend
// Fluxo: clique/submit -> fetch() -> rota PHP em /api -> resposta JSON -> atualiza o DOM.
 
const $ = (id) => document.getElementById(id);
 
const URL_AUTH = '/api/auth';
const URL_CATEGORIAS = '/api/categorias/index.php';
const URL_TRANSACOES = '/api/transacoes/index.php';
const URL_RESUMO = '/api/resumo/index.php';
 
const estado = {
  categorias: [],
  transacoes: [],
  pagina: 1,
  totalPaginas: 1,
};
 
const moeda = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
const formatarValor = (v) => moeda.format(Number(v));
const formatarData = (iso) => iso.split('-').reverse().join('/');
 
// ---------- Mensagens ----------
 
let temporizadorMensagem;
 
function mostrarMensagem(texto, tipo = 'erro') {
  const el = $('mensagem');
  el.textContent = texto;
  el.className = tipo;
  el.hidden = false;
  clearTimeout(temporizadorMensagem);
  if (tipo === 'sucesso') {
    temporizadorMensagem = setTimeout(() => { el.hidden = true; }, 4000);
  }
}
 
function limparMensagem() {
  $('mensagem').hidden = true;
}
 
// ---------- Cliente da API ----------
 
class ErroApi extends Error {
  constructor(status, mensagem) {
    super(mensagem);
    this.status = status;
  }
}
 
async function api(url, { metodo = 'GET', corpo } = {}) {
  const opcoes = {
    method: metodo,
    credentials: 'same-origin', // envia o cookie de sessão
    headers: { Accept: 'application/json' },
  };
 
  if (corpo !== undefined) {
    opcoes.headers['Content-Type'] = 'application/json';
    opcoes.body = JSON.stringify(corpo);
  }
 
  let resposta;
  try {
    resposta = await fetch(url, opcoes);
  } catch (e) {
    throw new ErroApi(0, 'Não foi possível conectar ao servidor.');
  }
 
  if (resposta.status === 204) return null; // sem corpo (DELETE e logout)
 
  let dados = null;
  try {
    dados = await resposta.json();
  } catch (e) {
    // resposta sem JSON válido
  }
 
  if (!resposta.ok) {
    throw new ErroApi(resposta.status, (dados && dados.erro) || `Erro ${resposta.status}`);
  }
  return dados;
}
 
// Trata erros de forma central: 401 volta para a tela de login.
function tratarErro(e) {
  if (e instanceof ErroApi && e.status === 401 && !$('tela-app').hidden) {
    mostrarTelaAuth();
    mostrarMensagem('Sua sessão expirou. Entre novamente.');
    return;
  }
  mostrarMensagem(e.message || 'Erro inesperado.');
}
 
// ---------- Telas ----------
 
function mostrarTelaAuth() {
  $('tela-auth').hidden = false;
  $('tela-app').hidden = true;
  $('area-usuario').hidden = true;
}
 
async function mostrarTelaApp(usuario) {
  $('nome-usuario').textContent = usuario.nome;
  $('tela-auth').hidden = true;
  $('tela-app').hidden = false;
  $('area-usuario').hidden = false;
 
  $('resumo-mes').value = new Date().toISOString().slice(0, 7);
  $('t-data').value = new Date().toISOString().slice(0, 10);
 
  await carregarCategorias();
  await Promise.all([carregarTransacoes(), carregarResumo()]);
}
 
// ---------- Autenticação ----------
 
$('form-cadastro').addEventListener('submit', async (ev) => {
  ev.preventDefault();
  limparMensagem();
  try {
    await api(`${URL_AUTH}/cadastro.php`, {
      metodo: 'POST',
      corpo: {
        nome: $('cad-nome').value,
        email: $('cad-email').value,
        senha: $('cad-senha').value,
      },
    });
    mostrarMensagem('Cadastro realizado! Agora faça login.', 'sucesso');
    $('login-email').value = $('cad-email').value;
    ev.target.reset();
    $('login-senha').focus();
  } catch (e) {
    tratarErro(e);
  }
});
 
$('form-login').addEventListener('submit', async (ev) => {
  ev.preventDefault();
  limparMensagem();
  try {
    const dados = await api(`${URL_AUTH}/login.php`, {
      metodo: 'POST',
      corpo: { email: $('login-email').value, senha: $('login-senha').value },
    });
    ev.target.reset();
    await mostrarTelaApp(dados.usuario);
  } catch (e) {
    tratarErro(e);
  }
});
 
$('btn-logout').addEventListener('click', async () => {
  try {
    await api(`${URL_AUTH}/logout.php`, { metodo: 'POST' });
  } catch (e) {
    // mesmo com erro, volta para o login
  }
  mostrarTelaAuth();
  mostrarMensagem('Você saiu da conta.', 'sucesso');
});
 
// ---------- Categorias ----------
 
async function carregarCategorias() {
  const dados = await api(URL_CATEGORIAS);
  estado.categorias = dados.categorias;
  renderizarCategorias();
  preencherSelectCategoriaTransacao();
  preencherSelectFiltro();
}
 
function renderizarCategorias() {
  const lista = $('lista-categorias');
  lista.replaceChildren();
 
  if (estado.categorias.length === 0) {
    const li = document.createElement('li');
    li.textContent = 'Nenhuma categoria cadastrada. Crie uma para começar.';
    lista.append(li);
    return;
  }
 
  for (const c of estado.categorias) {
    const li = document.createElement('li');
 
    const texto = document.createElement('span');
    texto.textContent = `${c.nome} (${c.tipo})`;
 
    const acoes = document.createElement('span');
    acoes.className = 'acoes';
    acoes.append(
      criarBotao('Editar', 'secundario', () => editarCategoria(c)),
      criarBotao('Excluir', 'perigo', () => excluirCategoria(c)),
    );
 
    li.append(texto, acoes);
    lista.append(li);
  }
}
 
function criarBotao(texto, classe, aoClicar) {
  const b = document.createElement('button');
  b.type = 'button';
  b.textContent = texto;
  b.className = classe;
  b.addEventListener('click', aoClicar);
  return b;
}
 
function editarCategoria(c) {
  $('c-id').value = c.id;
  $('c-nome').value = c.nome;
  $('c-tipo').value = c.tipo;
  $('btn-salvar-categoria').textContent = 'Atualizar categoria';
  $('btn-cancelar-categoria').hidden = false;
  $('c-nome').focus();
}
 
function resetarFormCategoria() {
  $('form-categoria').reset();
  $('c-id').value = '';
  $('btn-salvar-categoria').textContent = 'Salvar categoria';
  $('btn-cancelar-categoria').hidden = true;
}
 
$('btn-cancelar-categoria').addEventListener('click', resetarFormCategoria);
 
$('form-categoria').addEventListener('submit', async (ev) => {
  ev.preventDefault();
  limparMensagem();
  const id = $('c-id').value;
  const corpo = { nome: $('c-nome').value, tipo: $('c-tipo').value };
 
  try {
    if (id) {
      await api(`${URL_CATEGORIAS}?id=${id}`, { metodo: 'PUT', corpo });
      mostrarMensagem('Categoria atualizada.', 'sucesso');
    } else {
      await api(URL_CATEGORIAS, { metodo: 'POST', corpo });
      mostrarMensagem('Categoria criada.', 'sucesso');
    }
    resetarFormCategoria();
    await carregarCategorias();
    await Promise.all([carregarTransacoes(), carregarResumo()]);
  } catch (e) {
    tratarErro(e);
  }
});
 
async function excluirCategoria(c) {
  if (!confirm(`Excluir a categoria "${c.nome}"?`)) return;
  limparMensagem();
  try {
    await api(`${URL_CATEGORIAS}?id=${c.id}`, { metodo: 'DELETE' });
    mostrarMensagem('Categoria excluída.', 'sucesso');
    await carregarCategorias();
  } catch (e) {
    tratarErro(e); // ex.: 409 quando há transações vinculadas
  }
}
 
// ---------- Selects de categoria ----------
 
function opcao(valor, texto) {
  const o = document.createElement('option');
  o.value = valor;
  o.textContent = texto;
  return o;
}
 
function preencherSelectCategoriaTransacao() {
  const select = $('t-categoria');
  const atual = select.value;
  const tipo = $('t-tipo').value;
  select.replaceChildren();
 
  const compativeis = estado.categorias.filter((c) => c.tipo === tipo);
  if (compativeis.length === 0) {
    select.append(opcao('', `Crie uma categoria de ${tipo} primeiro`));
  }
  for (const c of compativeis) select.append(opcao(c.id, c.nome));
 
  if ([...select.options].some((o) => o.value === atual)) select.value = atual;
}
 
function preencherSelectFiltro() {
  const select = $('f-categoria');
  const atual = select.value;
  select.replaceChildren(opcao('', 'Todas'));
  for (const c of estado.categorias) select.append(opcao(c.id, `${c.nome} (${c.tipo})`));
  select.value = atual;
}
 
$('t-tipo').addEventListener('change', preencherSelectCategoriaTransacao);
 
// ---------- Transações ----------
 
function montarQueryFiltros() {
  const params = new URLSearchParams();
  const campos = { tipo: 'f-tipo', categoria_id: 'f-categoria', data_inicio: 'f-inicio', data_fim: 'f-fim' };
  for (const [nome, id] of Object.entries(campos)) {
    if ($(id).value) params.set(nome, $(id).value);
  }
  params.set('pagina', estado.pagina);
  params.set('limite', 10);
  return params.toString();
}
 
async function carregarTransacoes() {
  try {
    const dados = await api(`${URL_TRANSACOES}?${montarQueryFiltros()}`);
    estado.transacoes = dados.transacoes;
    estado.totalPaginas = Math.max(dados.paginacao.total_paginas, 1);
    renderizarTransacoes(dados.paginacao);
  } catch (e) {
    tratarErro(e);
  }
}
 
function renderizarTransacoes(paginacao) {
  const corpo = $('corpo-transacoes');
  corpo.replaceChildren();
  $('sem-transacoes').hidden = estado.transacoes.length > 0;
 
  for (const t of estado.transacoes) {
    const tr = document.createElement('tr');
 
    const celulas = [
      formatarData(t.data),
      t.descricao,
      t.categoria,
      t.tipo,
    ];
    for (const texto of celulas) {
      const td = document.createElement('td');
      td.textContent = texto;
      tr.append(td);
    }
 
    const tdValor = document.createElement('td');
    tdValor.className = `num valor-${t.tipo}`;
    tdValor.textContent = formatarValor(t.valor);
    tr.append(tdValor);
 
    const tdAcoes = document.createElement('td');
    const acoes = document.createElement('div');
    acoes.className = 'acoes';
    acoes.append(
      criarBotao('Editar', 'secundario', () => editarTransacao(t)),
      criarBotao('Excluir', 'perigo', () => excluirTransacao(t)),
    );
    tdAcoes.append(acoes);
    tr.append(tdAcoes);
 
    corpo.append(tr);
  }
 
  $('info-pagina').textContent =
    `Página ${paginacao.pagina} de ${estado.totalPaginas} (${paginacao.total} registros)`;
  $('btn-anterior').disabled = estado.pagina <= 1;
  $('btn-proxima').disabled = estado.pagina >= estado.totalPaginas;
}
 
$('form-filtros').addEventListener('submit', (ev) => {
  ev.preventDefault();
  limparMensagem();
  estado.pagina = 1;
  carregarTransacoes();
});
 
$('btn-limpar-filtros').addEventListener('click', () => {
  $('form-filtros').reset();
  estado.pagina = 1;
  carregarTransacoes();
});
 
$('btn-anterior').addEventListener('click', () => { estado.pagina--; carregarTransacoes(); });
$('btn-proxima').addEventListener('click', () => { estado.pagina++; carregarTransacoes(); });
 
function editarTransacao(t) {
  $('t-id').value = t.id;
  $('t-tipo').value = t.tipo;
  preencherSelectCategoriaTransacao();
  $('t-categoria').value = t.categoria_id;
  $('t-descricao').value = t.descricao;
  $('t-valor').value = t.valor;
  $('t-data').value = t.data;
  $('titulo-form-transacao').textContent = 'Editar transação';
  $('btn-cancelar-edicao').hidden = false;
  $('t-descricao').focus();
}
 
function resetarFormTransacao() {
  $('form-transacao').reset();
  $('t-id').value = '';
  $('t-data').value = new Date().toISOString().slice(0, 10);
  $('titulo-form-transacao').textContent = 'Nova transação';
  $('btn-cancelar-edicao').hidden = true;
  preencherSelectCategoriaTransacao();
}
 
$('btn-cancelar-edicao').addEventListener('click', resetarFormTransacao);
 
$('form-transacao').addEventListener('submit', async (ev) => {
  ev.preventDefault();
  limparMensagem();
  const id = $('t-id').value;
  const corpo = {
    categoria_id: $('t-categoria').value,
    descricao: $('t-descricao').value,
    valor: $('t-valor').value,
    tipo: $('t-tipo').value,
    data: $('t-data').value,
  };
 
  try {
    if (id) {
      await api(`${URL_TRANSACOES}?id=${id}`, { metodo: 'PUT', corpo });
      mostrarMensagem('Transação atualizada.', 'sucesso');
    } else {
      await api(URL_TRANSACOES, { metodo: 'POST', corpo });
      mostrarMensagem('Transação criada.', 'sucesso');
    }
    resetarFormTransacao();
    await Promise.all([carregarTransacoes(), carregarResumo()]);
  } catch (e) {
    tratarErro(e); // exibe a mensagem de validação (400) vinda do servidor
  }
});
 
async function excluirTransacao(t) {
  if (!confirm(`Excluir a transação "${t.descricao}"?`)) return;
  limparMensagem();
  try {
    await api(`${URL_TRANSACOES}?id=${t.id}`, { metodo: 'DELETE' });
    mostrarMensagem('Transação excluída.', 'sucesso');
    if (estado.transacoes.length === 1 && estado.pagina > 1) estado.pagina--;
    await Promise.all([carregarTransacoes(), carregarResumo()]);
  } catch (e) {
    tratarErro(e);
  }
}
 
// ---------- Resumo mensal ----------
 
async function carregarResumo() {
  const valor = $('resumo-mes').value; // formato AAAA-MM
  if (!valor) return;
  const [ano, mes] = valor.split('-').map(Number);
 
  try {
    const dados = await api(`${URL_RESUMO}?mes=${mes}&ano=${ano}`);
    $('res-receitas').textContent = formatarValor(dados.resumo.receitas);
    $('res-despesas').textContent = formatarValor(dados.resumo.despesas);
    $('res-saldo').textContent = formatarValor(dados.resumo.saldo);
 
    const lista = $('lista-resumo-categorias');
    lista.replaceChildren();
    if (dados.categorias.length === 0) {
      const li = document.createElement('li');
      li.textContent = 'Sem movimentações neste mês.';
      lista.append(li);
    }
    for (const c of dados.categorias) {
      const li = document.createElement('li');
      const nome = document.createElement('span');
      nome.textContent = `${c.categoria} (${c.quantidade})`;
      const total = document.createElement('strong');
      total.className = `valor-${c.tipo}`;
      total.textContent = formatarValor(c.total);
      li.append(nome, total);
      lista.append(li);
    }
  } catch (e) {
    tratarErro(e);
  }
}
 
$('resumo-mes').addEventListener('change', carregarResumo);
 
// ---------- Inicialização ----------
// Ao abrir a página, /me.php diz se já existe sessão ativa.
 
(async function iniciar() {
  try {
    const dados = await api(`${URL_AUTH}/me.php`);
    await mostrarTelaApp(dados.usuario);
  } catch (e) {
    mostrarTelaAuth();
    if (!(e instanceof ErroApi && e.status === 401)) tratarErro(e);
  }
})();
 