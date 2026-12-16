/* Biblioteca Virtual — mensagens de validação e navegação dos formulários de login e cadastro.
   Funciona por cima do HTML: sem JavaScript, os formulários continuam valendo pelos
   atributos required/type do navegador e pela validação feita no servidor (PHP). */
(function () {
  'use strict';

  var form = document.querySelector('form[data-form]');
  if (!form) { return; }

  /* Máscaras brasileiras de telefone e CPF no cadastro. */
  if (form.getAttribute('data-form') === 'cadastro') {
    var campoTelefone = form.elements.telefone;
    var campoCpf = form.elements.CPF;
    function aplicarMascaraTelefone(valor) {
      var d = valor.replace(/\D/g, '').slice(0, 11);
      if (!d) { return ''; }
      if (d.length <= 2) { return '(' + d; }
      var ddd = '(' + d.slice(0, 2) + ') ';
      var numero = d.slice(2);
      var tamanhoInicial = d.length > 10 ? 5 : 4;
      return ddd + (numero.length > tamanhoInicial ? numero.slice(0, tamanhoInicial) + '-' + numero.slice(tamanhoInicial) : numero);
    }
    function aplicarMascaraCpf(valor) {
      var d = valor.replace(/\D/g, '').slice(0, 11);
      d = d.replace(/^(\d{3})(\d)/, '$1.$2').replace(/^(\d{3}\.\d{3})(\d)/, '$1.$2').replace(/^(\d{3}\.\d{3}\.\d{3})(\d{1,2})$/, '$1-$2');
      return d;
    }
    if (campoTelefone) {
      campoTelefone.addEventListener('input', function () { campoTelefone.value = aplicarMascaraTelefone(campoTelefone.value); });
      campoTelefone.value = aplicarMascaraTelefone(campoTelefone.value);
    }
    if (campoCpf) {
      campoCpf.addEventListener('input', function () { campoCpf.value = aplicarMascaraCpf(campoCpf.value); });
      campoCpf.value = aplicarMascaraCpf(campoCpf.value);
    }
  }
  var tipoForm = form.getAttribute('data-form'); // "login" ou "cadastro"
  var params = new URLSearchParams(window.location.search);
  var estado = window.BV_ESTADO_FORM || null;   // enviado pelo servidor quando o cadastro volta com erros

  /* ---------- Retorno: página que a pessoa tentou abrir antes de entrar ---------- */
  function retornoSeguro(valor) {
    // Só caminhos internos (começam com uma única "/"). O servidor valida de novo.
    return typeof valor === 'string' && /^\/(?![\/\\])/.test(valor) ? valor : '';
  }
  var retorno = retornoSeguro(estado && estado.retorno) || retornoSeguro(params.get('retorno'));

  if (form.elements.retorno) { form.elements.retorno.value = retorno; }
  if (retorno) {
    Array.prototype.forEach.call(document.querySelectorAll('a[data-link-retorno]'), function (link) {
      link.setAttribute('href', link.getAttribute('href') + '?retorno=' + encodeURIComponent(retorno));
    });
  }

  var DESTINOS = {
    'estante.php': 'a Minha Estante',
    'perfil.php': 'o seu perfil',
    'editar_perfil.php': 'a edição do perfil',
    'detalhes.php': 'a página da obra',
    'catalogo.php': 'o catálogo',
    'logado.php': 'a página inicial'
  };
  function nomeDestino() {
    var arquivo = retorno.split('?')[0].split('/').pop().toLowerCase();
    return DESTINOS[arquivo] || 'a página que você tentou abrir';
  }

  /* ---------- Avisos no topo do formulário ---------- */
  var alerta = document.getElementById('alerta-form');
  var aviso = document.getElementById('aviso-form');

  function mostrar(elemento, tipo, texto) {
    if (!elemento) { return; }
    elemento.className = 'alerta alerta-' + tipo;
    elemento.textContent = texto;
    elemento.hidden = false;
  }

  /* ---------- Erros por campo ---------- */
  function mostrarErroCampo(campo, mensagem) {
    var id = 'erro-' + campo.id;
    var el = document.getElementById(id);
    if (!el) {
      el = document.createElement('p');
      el.id = id;
      el.className = 'erro-campo';
      campo.insertAdjacentElement('afterend', el);
    }
    el.textContent = mensagem;
    campo.classList.add('campo-invalido');
    campo.setAttribute('aria-invalid', 'true');
    campo.setAttribute('aria-describedby', id);
  }

  function limparErroCampo(campo) {
    var el = document.getElementById('erro-' + campo.id);
    if (el) { el.parentNode.removeChild(el); }
    campo.classList.remove('campo-invalido');
    campo.removeAttribute('aria-invalid');
    campo.removeAttribute('aria-describedby');
  }

  /* ---------- Regras (cada uma devolve a mensagem de erro, ou '' se estiver certo) ---------- */
  var REGEX_EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

  function digitos(texto) { return texto.replace(/\D+/g, '').length; }

  function hojeISO() {
    var d = new Date();
    var mes = ('0' + (d.getMonth() + 1)).slice(-2);
    var dia = ('0' + d.getDate()).slice(-2);
    return d.getFullYear() + '-' + mes + '-' + dia;
  }

  function regraEmail(v) {
    if (!v) { return 'Informe seu e-mail.'; }
    if (v.length > 40) { return 'O e-mail pode ter no máximo 40 caracteres.'; }
    if (!REGEX_EMAIL.test(v)) { return 'Digite um e-mail válido, como nome@exemplo.com.'; }
    return '';
  }

  var REGRAS = {
    login: {
      email: regraEmail,
      senha: function (v) { return v ? '' : 'Informe sua senha.'; }
    },
    cadastro: {
      nome_cliente: function (v) {
        if (!v) { return 'Informe seu nome.'; }
        if (v.length < 2) { return 'O nome precisa ter pelo menos 2 letras.'; }
        if (v.length > 60) { return 'O nome pode ter no máximo 60 caracteres.'; }
        return '';
      },
      Dt_nascimento: function (v, campo) {
        if (!v) {
          return campo.validity && campo.validity.badInput ? 'Data de nascimento inválida.' : 'Informe sua data de nascimento.';
        }
        if (v < '1900-01-01') { return 'Data de nascimento inválida.'; }
        if (v > hojeISO()) { return 'A data de nascimento não pode estar no futuro.'; }
        return '';
      },
      email: regraEmail,
      senha: function (v) {
        if (!v) { return 'Crie uma senha.'; }
        if (v.length < 6) { return 'A senha precisa ter pelo menos 6 caracteres.'; }
        return '';
      },
      telefone: function (v) {
        if (!v) { return ''; }
        var n = digitos(v);
        if (/[^0-9 ()+\-.]/.test(v) || n < 8 || n > 15) {
          return 'Digite um telefone válido com DDD, por exemplo (19) 91234-5678.';
        }
        return '';
      },
      CPF: function (v) {
        if (!v) { return ''; }
        if (/[^0-9.\-]/.test(v) || digitos(v) !== 11) { return 'O CPF precisa ter 11 números.'; }
        return '';
      }
    }
  };
  var regras = REGRAS[tipoForm] || {};

  function valorDoCampo(campo) {
    // A senha é comparada exatamente como digitada; os demais campos ignoram espaços nas pontas.
    return campo.type === 'password' ? campo.value : campo.value.trim();
  }

  function validarCampo(campo) {
    var regra = regras[campo.name];
    if (!regra) { return true; }
    var mensagem = regra(valorDoCampo(campo), campo);
    if (mensagem) { mostrarErroCampo(campo, mensagem); return false; }
    limparErroCampo(campo);
    return true;
  }

  var campos = Array.prototype.filter.call(form.elements, function (c) { return !!regras[c.name]; });

  // Sem JavaScript, o navegador valida sozinho; com ele, as mensagens ficam junto de cada campo.
  form.noValidate = true;

  form.addEventListener('submit', function (evento) {
    var primeiroInvalido = null;
    campos.forEach(function (campo) {
      if (!validarCampo(campo) && !primeiroInvalido) { primeiroInvalido = campo; }
    });
    if (primeiroInvalido) {
      evento.preventDefault();
      mostrar(alerta, 'erro', 'Há campos que precisam de correção. Veja as mensagens em vermelho abaixo.');
      primeiroInvalido.focus();
    }
  });

  campos.forEach(function (campo) {
    campo.addEventListener('blur', function () {
      if (valorDoCampo(campo) !== '' || campo.hasAttribute('required')) { validarCampo(campo); }
    });
    campo.addEventListener('input', function () {
      if (campo.classList.contains('campo-invalido')) { validarCampo(campo); }
    });
  });

  /* ---------- Mensagens vindas do servidor ---------- */
  if (tipoForm === 'login') {
    var MENSAGENS_LOGIN = {
      campos: 'Preencha o e-mail e a senha para entrar.',
      email: 'Digite um e-mail válido, como nome@exemplo.com.',
      credenciais: 'E-mail ou senha incorretos. Confira os dados e tente de novo. Se ainda não tem conta, use o botão Cadastre-se.',
      sistema: 'Não foi possível entrar agora por um problema no sistema. Tente novamente em instantes.'
    };
    var codigo = params.get('erro');
    if (codigo && MENSAGENS_LOGIN[codigo]) {
      mostrar(alerta, 'erro', MENSAGENS_LOGIN[codigo]);
    } else if (params.get('cadastro') === 'ok') {
      mostrar(alerta, 'sucesso', 'Cadastro realizado com sucesso! Entre com o e-mail e a senha que você criou.');
    }
    if (retorno) {
      mostrar(aviso, 'info', 'Entre na sua conta para acessar ' + nomeDestino() + '. Depois do login, você volta direto para lá.');
    }
  }

  if (tipoForm === 'cadastro') {
    if (retorno) {
      mostrar(aviso, 'info', 'Crie sua conta para acessar ' + nomeDestino() + '. Depois do cadastro e do login, você volta direto para lá.');
    }
    if (estado) {
      var valores = estado.valores || {};
      Object.keys(valores).forEach(function (nome) {
        if (form.elements[nome] && form.elements[nome].type !== 'password') { form.elements[nome].value = valores[nome]; }
      });
      var erros = estado.erros || {};
      var primeiro = null;
      Object.keys(erros).forEach(function (nome) {
        var campo = form.elements[nome];
        if (campo) {
          mostrarErroCampo(campo, erros[nome]);
          if (!primeiro) { primeiro = campo; }
        } else {
          mostrar(alerta, 'erro', erros[nome]);
        }
      });
      if (primeiro) {
        mostrar(alerta, 'erro', 'Não foi possível concluir o cadastro. Corrija os campos em vermelho e envie de novo.');
        primeiro.focus();
      }
    }
  }
})();
