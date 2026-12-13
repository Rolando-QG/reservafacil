/* =========================================================================
   ReservaFácil · Interfaz de usuario
   ========================================================================= */
(function () {
  'use strict';

  var BASE = (window.BASE_PATH || '').replace(/\/$/, '');
  var $  = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

  /* ------------------------------------------------------------ Toasts */
  $$('.toast-x').forEach(function (btn) {
    btn.addEventListener('click', function () { btn.closest('.toast').remove(); });
  });
  setTimeout(function () {
    $$('.toast').forEach(function (t) { t.style.opacity = '0'; setTimeout(function () { t.remove(); }, 300); });
  }, 6000);

  /* ------------------------------------------------- Mostrar contraseña */
  $$('[data-toggle-password]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.dataset.togglePassword);
      if (!input) return;
      var ver = input.type === 'password';
      input.type = ver ? 'text' : 'password';
      btn.textContent = ver ? 'Ocultar' : 'Mostrar';
    });
  });

  /* ------------------------------------------- Confirmaciones de borrado */
  $$('form[data-confirmar]').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      if (!window.confirm(form.dataset.confirmar)) ev.preventDefault();
    });
  });

  /* -------------------------------------------------- Modal de servicios */
  var modal = $('#modal-servicio');
  if (modal) {
    var formServicio = $('#form-servicio');

    function abrirModal(datos) {
      $$('.field-error', formServicio).forEach(function (s) { s.textContent = ''; });
      $$('.input', formServicio).forEach(function (i) { i.classList.remove('is-invalid'); });

      $('#modal-titulo').textContent = datos && datos.id ? 'Editar servicio' : 'Nuevo servicio';
      formServicio.action = datos && datos.id
        ? BASE + '/admin/servicios/' + datos.id + '/editar'
        : BASE + '/admin/servicios';

      $('#f-nombre').value      = datos ? datos.nombre || '' : '';
      $('#f-duracion').value    = datos ? datos.duracion || 30 : 30;
      $('#f-precio').value      = datos ? datos.precio || '' : '';
      $('#f-descripcion').value = datos ? datos.descripcion || '' : '';
      $('#f-activo').value      = datos ? String(datos.activo || 0) : '1';

      modal.hidden = false;
      document.body.style.overflow = 'hidden';
      setTimeout(function () { $('#f-nombre').focus(); }, 30);
    }

    function cerrarModal() {
      modal.hidden = true;
      document.body.style.overflow = '';
    }

    $('#btn-nuevo-servicio').addEventListener('click', function () { abrirModal(null); });

    $$('[data-editar]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        abrirModal({
          id: btn.dataset.id,
          nombre: btn.dataset.nombre,
          duracion: btn.dataset.duracion,
          precio: btn.dataset.precio,
          descripcion: btn.dataset.descripcion,
          activo: btn.dataset.activo
        });
      });
    });

    $$('[data-cerrar-modal]').forEach(function (b) { b.addEventListener('click', cerrarModal); });
    modal.addEventListener('click', function (ev) { if (ev.target === modal) cerrarModal(); });
    document.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape' && !modal.hidden) cerrarModal();
    });

    /* Validación en el cliente (espejo de la matriz de validación) */
    function validarServicio() {
      var errores = {};
      var nombre = $('#f-nombre').value.trim();
      var dur = $('#f-duracion').value.trim();
      var precio = $('#f-precio').value.trim().replace(',', '.');
      var desc = $('#f-descripcion').value.trim();

      if (!nombre) errores.nombre = 'El nombre del servicio es obligatorio.';
      else if (nombre.length < 3 || nombre.length > 80) errores.nombre = 'Debe tener entre 3 y 80 caracteres.';

      if (!dur) errores.duracion_min = 'Indica la duración en minutos.';
      else if (!/^\d+$/.test(dur) || +dur < 10 || +dur > 480) errores.duracion_min = 'Debe estar entre 10 y 480 minutos.';

      if (!precio) errores.precio = 'El precio es obligatorio.';
      else if (!/^\d{1,4}(\.\d{1,2})?$/.test(precio)) errores.precio = 'Ingresa un precio válido, máximo S/ 9,999.99.';

      if (desc.length > 250) errores.descripcion = 'Máximo 250 caracteres.';

      return errores;
    }

    function pintarErrores(errores) {
      $$('.field-error', formServicio).forEach(function (s) { s.textContent = ''; });
      $$('.input', formServicio).forEach(function (i) { i.classList.remove('is-invalid'); });
      Object.keys(errores).forEach(function (campo) {
        var small = $('[data-error="' + campo + '"]', formServicio);
        if (small) small.textContent = errores[campo];
        var input = $('#f-' + (campo === 'duracion_min' ? 'duracion' : campo));
        if (input) input.classList.add('is-invalid');
      });
    }

    formServicio.addEventListener('submit', function (ev) {
      var errores = validarServicio();
      if (Object.keys(errores).length) {
        ev.preventDefault();
        pintarErrores(errores);
        return;
      }

      /* Manda el formulario por fetch para mostrar los errores del servidor sin recargar */
      ev.preventDefault();
      var datos = new FormData(formServicio);
      fetch(formServicio.action, { method: 'POST', body: datos, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { return r.json().then(function (j) { return { status: r.status, body: j }; }); })
        .then(function (res) {
          if (res.body.ok) {
            toastSuccess(res.body.mensaje || 'Guardado correctamente.');
            cerrarModal();
            setTimeout(function () { location.reload(); }, 700);
          } else {
            pintarErrores(res.body.errores || {});
            if (!res.body.errores) toastError('Revisa los datos del formulario.');
          }
        })
        .catch(function () { toastError('No se pudo guardar. Intenta nuevamente.'); });
    });
  }

  /* ------------------------------------------------- Búsqueda de servicios */
  var buscador = $('#buscar-servicio');
  if (buscador) {
    buscador.addEventListener('input', function () {
      var q = buscador.value.trim().toLowerCase();
      var visibles = 0;
      $$('#tabla-servicios tbody tr').forEach(function (tr) {
        var nombre = tr.dataset.nombre || '';
        var mostrar = !q || nombre.indexOf(q) !== -1;
        tr.style.display = mostrar ? '' : 'none';
        if (mostrar) visibles++;
      });
      $('#contador-servicios').textContent = visibles;
    });
  }

  /* --------------------------------------------------------- Toasts AJAX */
  function toastSuccess(msg) { mostrarToast(msg, 'success'); }
  function toastError(msg)   { mostrarToast(msg, 'error'); }

  function mostrarToast(msg, tipo) {
    var stack = $('.toast-stack');
    if (!stack) {
      stack = document.createElement('div');
      stack.className = 'toast-stack';
      document.body.appendChild(stack);
    }
    var el = document.createElement('div');
    el.className = 'toast toast-' + tipo;
    el.setAttribute('role', 'status');
    el.innerHTML = '<span class="toast-dot"></span><span></span>' +
                   '<button class="toast-x" type="button" aria-label="Cerrar">×</button>';
    el.children[1].textContent = msg;
    el.querySelector('.toast-x').addEventListener('click', function () { el.remove(); });
    stack.appendChild(el);
    setTimeout(function () { el.remove(); }, 6000);
  }

  /* =======================================================================
     PORTAL DE RESERVAS
     ======================================================================= */
  var formReserva = $('#form-reserva');
  if (formReserva) {
    var cfg = JSON.parse($('#cfg-portal').textContent);
    var seleccion = {
      servicio: +$('#in-servicio').value || null,
      fecha: null,
      hora: null
    };

    /* --- Paso 1: servicio --- */
    var tarjetas = $$('.card-servicio');
    function pintarServicio() {
      tarjetas.forEach(function (t) {
        var activo = +t.dataset.id === seleccion.servicio;
        t.classList.toggle('is-selected', activo);
        t.setAttribute('aria-pressed', activo ? 'true' : 'false');
      });
      var elegido = tarjetas.find(function (t) { return +t.dataset.id === seleccion.servicio; });
      $('#sum-servicio').textContent = elegido ? elegido.dataset.nombre : '—';

      /* Sincroniza el campo oculto que viaja en el POST: sin esto el servidor
         siempre recibía el servicio por defecto (Corte de caballero). */
      if (elegido) $('#in-servicio').value = elegido.dataset.id;

      actualizarResumen();
      cargarHoras();
    }

    tarjetas.forEach(function (t) {
      t.addEventListener('click', function () { seleccion.servicio = +t.dataset.id; pintarServicio(); });
      t.addEventListener('keydown', function (ev) {
        if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); seleccion.servicio = +t.dataset.id; pintarServicio(); }
      });
    });

    /* --- Paso 2: fecha --- */
    var celdas = $$('.cal-celda:not(.is-off)');
    celdas.forEach(function (c) {
      c.addEventListener('click', function () {
        $$('.cal-celda.is-selected').forEach(function (o) { o.classList.remove('is-selected'); });
        c.classList.add('is-selected');
        seleccion.fecha = c.dataset.fecha;
        seleccion.hora = null;
        $('#in-fecha').value = seleccion.fecha;
        $('#in-hora').value = '';
        cargarHoras();
        actualizarResumen();
      });
    });

    /* --- Horas libres vía API --- */
    var contHoras = $('#horas');
    function cargarHoras() {
      if (!seleccion.fecha || !seleccion.servicio) return;

      contHoras.innerHTML = '<div class="horas-cargando">Cargando horas libres…</div>';
      $('#horas-meta').textContent = 'Consultando…';

      var qs = '?negocio=' + encodeURIComponent(cfg.slug) +
               '&servicio=' + seleccion.servicio +
               '&fecha=' + encodeURIComponent(seleccion.fecha);

      fetch(BASE + '/api/disponibilidad' + qs, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (!data.ok) {
            contHoras.innerHTML = '<div class="horas-vacio"></div>';
            contHoras.firstChild.textContent = data.message || data.mensaje || 'No se pudo consultar la disponibilidad.';
            $('#horas-meta').textContent = 'Sin datos';
            return;
          }

          $('#horas-meta').textContent = data.total + ' hora' + (data.total === 1 ? '' : 's') + ' libre' + (data.total === 1 ? '' : 's');

          if (!data.horas.length) {
            contHoras.innerHTML = '<div class="horas-vacio">No hay horas libres para ese día. Prueba con otra fecha.</div>';
            return;
          }

          contHoras.innerHTML = '';
          data.horas.forEach(function (hh) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'hora-btn';
            b.textContent = hh;
            b.dataset.hora = hh;
            b.addEventListener('click', function () {
              $$('.hora-btn.is-selected').forEach(function (o) { o.classList.remove('is-selected'); });
              b.classList.add('is-selected');
              seleccion.hora = hh;
              $('#in-hora').value = hh;
              actualizarResumen();
            });
            contHoras.appendChild(b);
          });

          var res = $('#resumen-fecha');
          res.hidden = false;
          res.textContent = data.dia + ' ' + data.fecha.split('-').reverse().join('/') +
            ' · atención ' + (data.bloques.length
              ? data.bloques.map(function (b) { return b.ini + '–' + b.fin; }).join(' y ')
              : 'sin horario');
        })
        .catch(function () {
          contHoras.innerHTML = '<div class="horas-vacio">No se pudo cargar la disponibilidad. Recarga la página.</div>';
        });
    }

    /* --- Resumen y pasos --- */
    function fechaBonita(iso) {
      if (!iso) return '';
      var d = new Date(iso + 'T12:00:00');
      var dias = ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb'];
      var meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
      return dias[d.getDay()] + ' ' + d.getDate() + ' ' + meses[d.getMonth()];
    }

    function actualizarResumen() {
      var partes = [];
      if (seleccion.fecha) partes.push(fechaBonita(seleccion.fecha));
      if (seleccion.hora) partes.push(seleccion.hora);
      var elegido = tarjetas.find(function (t) { return +t.dataset.id === seleccion.servicio; });
      if (elegido) partes.push(elegido.dataset.duracion + ' min');

      $('#sum-detalle').textContent = partes.length
        ? partes.join('  ·  ')
        : 'Selecciona fecha y hora para continuar';

      if (elegido) {
        $('#sum-precio').textContent = 'S/ ' + (+elegido.dataset.precio).toFixed(2);
      }

      var pasos = $$('.step');
      pasos[0].classList.add('is-done');
      pasos[1].classList.toggle('is-done', !!seleccion.fecha && !!seleccion.hora);
      pasos[1].classList.toggle('is-current', !(seleccion.fecha && seleccion.hora));
      var datosOK = $('#in-nombre').value.trim() && $('#in-email').value.trim() && $('#in-telefono').value.trim();
      pasos[2].classList.toggle('is-done', !!datosOK);
      pasos[3].classList.toggle('is-current', !!datosOK && !!seleccion.hora);
    }

    ['in-nombre', 'in-email', 'in-telefono'].forEach(function (id) {
      var el = document.getElementById(id);
      if (el) el.addEventListener('input', actualizarResumen);
    });

    /* --- Envío con validación --- */
    formReserva.addEventListener('submit', function (ev) {
      /* Redoble de seguridad: el campo oculto siempre refleja la última elección. */
      if (seleccion.servicio) $('#in-servicio').value = seleccion.servicio;

      var errores = [];

      if (!seleccion.servicio) errores.push('Elige un servicio.');
      if (!seleccion.fecha) errores.push('Selecciona una fecha del calendario.');
      if (!seleccion.hora) errores.push('Selecciona una hora disponible.');

      var nombre = $('#in-nombre').value.trim();
      var email = $('#in-email').value.trim();
      var tel = $('#in-telefono').value.replace(/\D+/g, '');

      if (!nombre) errores.push('Escribe tu nombre completo.');
      else if (!/^[A-Za-zÁÉÍÓÚÑáéíóúñ ]{3,60}$/.test(nombre)) errores.push('Tu nombre debe contener solo letras.');

      if (!email) errores.push('Escribe tu correo electrónico.');
      else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) errores.push('El correo electrónico no es válido.');

      if (!tel) errores.push('Escribe tu celular.');
      else if (!/^9\d{8}$/.test(tel)) errores.push('El celular debe tener 9 dígitos y empezar con 9.');
      else $('#in-telefono').value = tel;

      if (!$('#in-acepta').checked) errores.push('Debes aceptar los términos.');

      if (errores.length) {
        ev.preventDefault();
        mostrarToast(errores[0], 'error');
        var foco = !seleccion.fecha ? '.calendario' : (!seleccion.hora ? '#horas' : '#in-nombre');
        var alvo = $(foco);
        if (alvo) alvo.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
      }

      var btn = $('#btn-confirmar');
      btn.disabled = true;
      btn.textContent = 'Confirmando…';
    });

    pintarServicio();
    actualizarResumen();
  }

  /* =======================================================================
     DISPONIBILIDAD (matriz)
     ======================================================================= */
  var matriz = $('#matriz');
  if (matriz) {
    var celdasMatriz = $$('.celda', matriz);

    function refrescar() {
      celdasMatriz.forEach(function (c) {
        var input = c.querySelector('input');
        c.classList.toggle('is-on', !!(input && input.checked));
      });
      resumir();
    }

    celdasMatriz.forEach(function (c) {
      c.addEventListener('change', refrescar);
    });

    function setear(dia, hora, valor) {
      var input = matriz.querySelector('input[name="slots[' + dia + '][' + hora + ']"]');
      if (input) { input.checked = valor; }
    }

    function horasDeLaMatriz() {
      return $$('.matiz-hora', matriz).slice(1).map(function (th) { return th.textContent.trim(); });
    }

    function diasConMarca() {
      var dias = [];
      for (var d = 0; d < 7; d++) {
        var alguno = horasDeLaMatriz().some(function (h) {
          var i = matriz.querySelector('input[name="slots[' + d + '][' + h + ']"]');
          return i && i.checked;
        });
        if (alguno) dias.push(d);
      }
      return dias;
    }

    function resumir() {
      var cont = $('#resumen-disp');
      if (!cont) return;
      var nombres = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
      var dias = diasConMarca();
      if (!dias.length) {
        cont.innerHTML = '<b>Sin atención configurada.</b> Marca al menos un día y una hora.';
        return;
      }
      var lista = horasDeLaMatriz();
      var bloques = [];
      dias.forEach(function (d) {
        var libres = lista.filter(function (h) {
          var i = matriz.querySelector('input[name="slots[' + d + '][' + h + ']"]');
          return i && i.checked;
        });
        if (!libres.length) return;

        /* Agrupa horas consecutivas para mostrar los bloques reales (con su pausa) */
        var grupos = [];
        libres.forEach(function (h) {
          var ultimo = grupos[grupos.length - 1];
          if (ultimo && finDe(ultimo[ultimo.length - 1]) === h) {
            ultimo.push(h);
          } else {
            grupos.push([h]);
          }
        });
        var partes = grupos.map(function (g) { return g[0] + ' – ' + finDe(g[g.length - 1]); });
        bloques.push('<li><b>' + nombres[d] + '</b>: ' + partes.join(' y ') + '</li>');
      });
      cont.innerHTML = '<b>Resumen de atención:</b><ul>' + bloques.join('') + '</ul>';
    }

    function finDe(hora) {
      var p = hora.split(':');
      var h = parseInt(p[0], 10) + 1;
      return (h < 10 ? '0' : '') + h + ':00';
    }

    /* Acciones rápidas */
    $$('[data-accion]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var accion = btn.dataset.accion;
        var horas = horasDeLaMatriz();

        if (accion === 'dia-activo') {
          var tarde = horas.filter(function (h) { return parseInt(h.split(':')[0], 10) >= 14; });
          for (var d = 0; d < 5; d++) tarde.forEach(function (h) { setear(d, h, true); });
          toastSuccess('Tarde marcada de lunes a viernes.');
        }

        if (accion === 'copiar-lunes') {
          horas.forEach(function (h) {
            var valor = !!(matriz.querySelector('input[name="slots[0][' + h + ']"]') || {}).checked;
            for (var d = 1; d < 7; d++) setear(d, h, valor);
          });
          toastSuccess('Lunes copiado a todos los días.');
        }

        if (accion === 'limpiar') {
          celdasMatriz.forEach(function (c) { c.querySelector('input').checked = false; });
          toastSuccess('Matriz limpiada.');
        }

        if (accion === 'aplicar') {
          var desde = $('#f-desde').value;
          var hasta = $('#f-hasta').value;
          var pi = $('#f-pausa-ini').value;
          var pf = $('#f-pausa-fin').value;

          if (!desde || !hasta || hasta <= desde) {
            toastError('La hora de cierre debe ser posterior a la de inicio.');
            return;
          }

          var rango = horas.filter(function (h) {
            return h >= desde && h < hasta && !(pi && pf && h >= pi && h < pf);
          });

          celdasMatriz.forEach(function (c) { c.querySelector('input').checked = false; });
          for (var dd = 0; dd < 7; dd++) rango.forEach(function (h) { setear(dd, h, true); });

          /* Los domingos quedan sin atención por defecto */
          horas.forEach(function (h) { setear(6, h, false); });

          toastSuccess('Horario aplicado a la matriz (domingo sin atención).');
        }

        refrescar();
      });
    });

    refrescar();
  }

  /* =======================================================================
     USUARIOS DEL NEGOCIO (alta / edición / contraseña)
     ======================================================================= */
  var modalUsuario = $('#modal-usuario');
  if (modalUsuario) {
    var formUsuario = $('#form-usuario');

    function pintarErroresUsuario(errores) {
      $$('.field-error', formUsuario).forEach(function (s) { s.textContent = ''; });
      $$('.input', formUsuario).forEach(function (i) { i.classList.remove('is-invalid'); });
      Object.keys(errores).forEach(function (campo) {
        var small = $('[data-error="' + campo + '"]', formUsuario);
        if (small) small.textContent = errores[campo];
        var input = document.getElementById('u-' + campo);
        if (input) input.classList.add('is-invalid');
      });
    }

    function abrirUsuario(datos) {
      pintarErroresUsuario({});

      $('#modal-usuario-titulo').textContent = datos && datos.id ? 'Editar usuario' : 'Nuevo usuario';
      formUsuario.action = datos && datos.id
        ? BASE + '/admin/usuarios/' + datos.id + '/editar'
        : BASE + '/admin/usuarios';

      $('#u-nombre').value = datos ? datos.nombre || '' : '';
      $('#u-email').value  = datos ? datos.email || '' : '';
      $('#u-password').value = '';
      $('#u-password2').value = '';
      $('#u-password').placeholder  = datos && datos.id ? 'Sin cambios' : '••••••••';
      $('#u-password2').placeholder = datos && datos.id ? 'Sin cambios' : '••••••••';
      $('#u-activo').checked = datos ? String(datos.activo) === '1' : true;

      modalUsuario.hidden = false;
      document.body.style.overflow = 'hidden';
      setTimeout(function () { $('#u-nombre').focus(); }, 30);
    }

    function cerrarUsuario() {
      modalUsuario.hidden = true;
      document.body.style.overflow = '';
    }

    var btnNuevoUsuario = $('#btn-nuevo-usuario');
    if (btnNuevoUsuario) {
      btnNuevoUsuario.addEventListener('click', function () { abrirUsuario(null); });
    }

    $$('[data-editar-usuario]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        abrirUsuario({
          id: btn.dataset.id,
          nombre: btn.dataset.nombre,
          email: btn.dataset.email,
          activo: btn.dataset.activo
        });
      });
    });

    $$('[data-cerrar-usuario]').forEach(function (b) { b.addEventListener('click', cerrarUsuario); });
    modalUsuario.addEventListener('click', function (ev) { if (ev.target === modalUsuario) cerrarUsuario(); });

    formUsuario.addEventListener('submit', function (ev) {
      var errores = {};
      var nombre = $('#u-nombre').value.trim();
      var email  = $('#u-email').value.trim();
      var pass   = $('#u-password').value;
      var pass2  = $('#u-password2').value;
      var esEdicion = formUsuario.action.indexOf('/editar') !== -1;

      if (!nombre) errores.nombre = 'El nombre es obligatorio.';
      else if (!/^[A-Za-zÁÉÍÓÚÑáéíóúñ .'-]{3,80}$/.test(nombre)) errores.nombre = 'Ingresa un nombre válido (letras, 3 a 80 caracteres).';

      if (!email) errores.email = 'El correo electrónico es obligatorio.';
      else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) errores.email = 'El correo electrónico no es válido.';

      if (!esEdicion || pass || pass2) {
        if (!pass) errores.password = 'La contraseña es obligatoria.';
        else if (pass.length < 8 || !/[A-Z]/.test(pass) || !/\d/.test(pass)) errores.password = 'Mínimo 8 caracteres, una mayúscula y un número.';
        else if (pass !== pass2) errores.password = 'Las contraseñas no coinciden.';
      }

      if (Object.keys(errores).length) {
        ev.preventDefault();
        pintarErroresUsuario(errores);
      }
    });
  }

  /* ------------------------------------------- Modal de contraseña (usuarios) */
  var modalPassword = $('#modal-password');
  if (modalPassword) {
    var formPassword = $('#form-password');

    function cerrarPassword() {
      modalPassword.hidden = true;
      document.body.style.overflow = '';
    }

    $$('[data-password-usuario]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        $$('.field-error', formPassword).forEach(function (s) { s.textContent = ''; });
        $$('.input', formPassword).forEach(function (i) { i.classList.remove('is-invalid'); });

        formPassword.action = BASE + '/admin/usuarios/' + btn.dataset.id + '/password';
        $('#p-nombre').textContent = btn.dataset.nombre;
        $('#p-password').value = '';
        $('#p-password2').value = '';

        modalPassword.hidden = false;
        document.body.style.overflow = 'hidden';
        setTimeout(function () { $('#p-password').focus(); }, 30);
      });
    });

    $$('[data-cerrar-password]').forEach(function (b) { b.addEventListener('click', cerrarPassword); });
    modalPassword.addEventListener('click', function (ev) { if (ev.target === modalPassword) cerrarPassword(); });

    formPassword.addEventListener('submit', function (ev) {
      var pass  = $('#p-password').value;
      var pass2 = $('#p-password2').value;
      var small = $('[data-error="password"]', formPassword);
      var input = $('#p-password');

      if (small) small.textContent = '';
      input.classList.remove('is-invalid');

      if (pass.length < 8 || !/[A-Z]/.test(pass) || !/\d/.test(pass)) {
        ev.preventDefault();
        if (small) small.textContent = 'Mínimo 8 caracteres, una mayúscula y un número.';
        input.classList.add('is-invalid');
        return;
      }
      if (pass !== pass2) {
        ev.preventDefault();
        if (small) small.textContent = 'Las contraseñas no coinciden.';
        $('#p-password2').classList.add('is-invalid');
      }
    });
  }

  /* =======================================================================
     Agregar al calendario (.ics)
     ======================================================================= */
  var btnCal = $('#btn-calendario');
  if (btnCal) {
    btnCal.addEventListener('click', function () {
      var cfg = JSON.parse($('#cfg-calendario').textContent);
      var ics = [
        'BEGIN:VCALENDAR',
        'VERSION:2.0',
        'PRODID:-//Reservafacil//ES',
        'BEGIN:VEVENT',
        'UID:' + Date.now() + '@reservafacil',
        'DTSTAMP:' + new Date().toISOString().replace(/[-:]/g, '').split('.')[0] + 'Z',
        'DTSTART:' + cfg.inicio,
        'DTEND:' + cfg.fin,
        'SUMMARY:' + cfg.titulo,
        'LOCATION:' + cfg.lugar,
        'END:VEVENT',
        'END:VCALENDAR'
      ].join('\r\n');

      var blob = new Blob([ics], { type: 'text/calendar;charset=utf-8' });
      var a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = cfg.titulo.replace(/[^\w\-]+/g, '_') + '.ics';
      document.body.appendChild(a);
      a.click();
      a.remove();
      toastSuccess('Archivo de calendario descargado.');
    });
  }
})();
