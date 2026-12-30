// Comportamiento del panel. Todo el JS vive aqui (sin scripts en linea) para
// poder usar una politica CSP estricta.
(function () {
  'use strict';

  const palette = {
    blue: '#1d5fad', sky: '#3a8fd9', gold: '#e8a814', green: '#2e9e6a',
    purple: '#6e4fb8', red: '#c94a4a', ink: '#1b2333', muted: '#c3cad6'
  };
  const serie = [palette.blue, palette.gold, palette.green, palette.purple, palette.sky, palette.red, palette.ink];

  // Menu lateral en pantallas chicas
  document.querySelectorAll('[data-toggle-sidebar]').forEach((btn) => {
    btn.addEventListener('click', () => document.querySelector('.sidebar')?.classList.toggle('abierto'));
  });

  // Confirmacion antes de enviar formularios destructivos
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      if (!window.confirm(form.dataset.confirm)) e.preventDefault();
    });
  });

  // Inventario: los campos de equipo solo aplican a ciertas categorias
  document.querySelectorAll('[data-categoria-select]').forEach((select) => {
    const equipos = JSON.parse(select.dataset.categoriaSelect || '[]');
    const actualizar = () => {
      const esEquipo = equipos.includes(select.value);
      document.querySelectorAll('[data-solo-equipo]').forEach((el) => {
        el.classList.toggle('d-none', !esEquipo);
        el.querySelectorAll('input').forEach((i) => { i.required = esEquipo && i.dataset.requerido === '1'; });
      });
    };
    select.addEventListener('change', actualizar);
    actualizar();
  });

  // Tecnologias: muestra solo los campos del tipo elegido
  document.querySelectorAll('[data-tipo-select]').forEach((select) => {
    const actualizar = () => {
      document.querySelectorAll('[data-campos-tipo]').forEach((grupo) => {
        const visible = grupo.dataset.camposTipo === select.value;
        grupo.classList.toggle('d-none', !visible);
        grupo.querySelectorAll('input, select, textarea').forEach((i) => { i.disabled = !visible; });
      });
    };
    select.addEventListener('change', actualizar);
    actualizar();
  });

  // Seleccionar todas las unidades en el tablero de mantenimiento
  document.querySelectorAll('[data-check-all]').forEach((master) => {
    const selector = master.dataset.checkAll;
    const contador = document.querySelector('[data-check-count]');
    const items = () => document.querySelectorAll(selector);
    const contar = () => {
      const n = Array.from(items()).filter((i) => i.checked).length;
      if (contador) contador.textContent = n;
      document.querySelectorAll('[data-requiere-seleccion]').forEach((b) => { b.disabled = n === 0; });
    };
    master.addEventListener('change', () => { items().forEach((i) => { i.checked = master.checked; }); contar(); });
    items().forEach((i) => i.addEventListener('change', contar));
    contar();
  });

  // Botones que abren un modal y le asignan la accion del formulario
  document.querySelectorAll('[data-modal-action]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const modal = document.querySelector(btn.dataset.bsTarget);
      const form = modal?.querySelector('form');
      if (form) form.action = btn.dataset.modalAction;
      const titulo = modal?.querySelector('[data-modal-titulo]');
      if (titulo && btn.dataset.modalTitulo) titulo.textContent = btn.dataset.modalTitulo;
    });
  });

  // Firmas manuscritas en canvas (mouse, touch y lapiz)
  document.querySelectorAll('[data-firma]').forEach((caja) => {
    const canvas = caja.querySelector('canvas');
    const input = caja.querySelector('input[type="hidden"]');
    const limpiar = caja.querySelector('[data-firma-limpiar]');
    const ctx = canvas.getContext('2d');
    let dibujando = false;
    let trazado = false;

    const ajustar = () => {
      const r = canvas.getBoundingClientRect();
      const escala = window.devicePixelRatio || 1;
      canvas.width = r.width * escala;
      canvas.height = r.height * escala;
      ctx.setTransform(escala, 0, 0, escala, 0, 0);
      ctx.lineWidth = 2.2;
      ctx.lineCap = 'round';
      ctx.lineJoin = 'round';
      ctx.strokeStyle = palette.ink;
    };
    const punto = (e) => {
      const r = canvas.getBoundingClientRect();
      return { x: e.clientX - r.left, y: e.clientY - r.top };
    };
    canvas.addEventListener('pointerdown', (e) => {
      dibujando = true; trazado = true;
      canvas.setPointerCapture(e.pointerId);
      const p = punto(e); ctx.beginPath(); ctx.moveTo(p.x, p.y);
    });
    canvas.addEventListener('pointermove', (e) => {
      if (!dibujando) return;
      const p = punto(e); ctx.lineTo(p.x, p.y); ctx.stroke();
    });
    const terminar = () => {
      if (!dibujando) return;
      dibujando = false;
      if (trazado) input.value = canvas.toDataURL('image/png');
      input.dispatchEvent(new Event('change', { bubbles: true }));
    };
    canvas.addEventListener('pointerup', terminar);
    canvas.addEventListener('pointerleave', terminar);
    limpiar?.addEventListener('click', () => {
      ctx.clearRect(0, 0, canvas.width, canvas.height);
      input.value = ''; trazado = false;
      input.dispatchEvent(new Event('change', { bubbles: true }));
    });
    ajustar();
    window.addEventListener('resize', () => { if (!trazado) ajustar(); });
  });

  // Rondines: "sin bateria" desactiva los equipos; aviso si la unidad ya se reviso; vista previa de la foto
  document.querySelectorAll('[data-rondin-form]').forEach((form) => {
    const sinBateria = form.querySelector('[data-sin-bateria]');
    const equipos = form.querySelector('[data-equipos]');
    const aplicarBateria = () => {
      const activo = sinBateria?.checked;
      equipos?.classList.toggle('deshabilitado', !!activo);
      equipos?.querySelectorAll('input[type="radio"]').forEach((r) => { r.disabled = !!activo; });
    };
    sinBateria?.addEventListener('change', aplicarBateria);
    aplicarBateria();

    const unidad = form.querySelector('select[name="unidad_id"]');
    const aviso = form.querySelector('[data-aviso-revisada]');
    if (unidad && aviso) {
      const revisadas = JSON.parse(unidad.dataset.revisadas || '[]');
      const actual = unidad.dataset.actual || '';
      const revisar = () => aviso.classList.toggle('d-none', !(unidad.value && unidad.value !== actual && revisadas.includes(unidad.value)));
      unidad.addEventListener('change', revisar);
      revisar();
    }

    const input = form.querySelector('[data-foto-input]');
    const preview = form.querySelector('[data-foto-preview]');
    input?.addEventListener('change', () => {
      const archivo = input.files && input.files[0];
      if (!preview) return;
      if (preview.dataset.url) URL.revokeObjectURL(preview.dataset.url);
      if (!archivo) { preview.classList.add('d-none'); return; }
      preview.dataset.url = URL.createObjectURL(archivo);
      preview.src = preview.dataset.url;
      preview.classList.remove('d-none');
    });
  });

  // Documentos: la persona (operador, nuevo ingreso, posturero, prospecto) se elige aparte de la unidad.
  // Al elegir un operador se muestra cuantos ajustes y revisiones de adeudo tiene.
  document.querySelectorAll('[data-persona]').forEach((caja) => {
    const radios = caja.querySelectorAll('[data-persona-tipo]');
    const bloqueOperador = caja.querySelector('[data-persona-operador]');
    const bloqueOtro = caja.querySelector('[data-persona-otro]');
    const notaNuevo = caja.querySelector('[data-persona-nota-nuevo]');
    const select = bloqueOperador?.querySelector('select');
    const panel = caja.querySelector('[data-historial-panel]');
    const urlBase = select?.dataset.historialUrl || '';

    const tipo = () => (Array.from(radios).find((r) => r.checked) || {}).value || 'operador';
    const aplicar = () => {
      const esOperador = tipo() === 'operador';
      bloqueOperador?.classList.toggle('d-none', !esOperador);
      bloqueOtro?.classList.toggle('d-none', esOperador);
      notaNuevo?.classList.toggle('d-none', tipo() !== 'nuevo_ingreso');
      if (select) select.required = esOperador;
      const nombre = bloqueOtro?.querySelector('[name="persona_nombre"]');
      const clave = bloqueOtro?.querySelector('[name="persona_clave"]');
      if (nombre) nombre.required = !esOperador;
      if (clave) clave.required = tipo() === 'nuevo_ingreso';
      cargarHistorial();
    };

    const poner = (campo, texto) => { const el = panel?.querySelector('[data-h="' + campo + '"]'); if (el) el.textContent = texto; };
    let pedido = 0;
    const cargarHistorial = () => {
      if (!panel) return;
      if (tipo() !== 'operador' || !select?.value || !urlBase) { panel.classList.add('d-none'); return; }
      const actual = ++pedido;
      panel.classList.remove('d-none');
      poner('ajustes', '...'); poner('revisiones_adeudo', '...'); poner('detalle', '');
      fetch(urlBase.replace('__ID__', encodeURIComponent(select.value)), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        .then((r) => (r.ok ? r.json() : Promise.reject(r.status)))
        .then((d) => {
          if (actual !== pedido) return;
          poner('ajustes', d.ajustes);
          poner('revisiones_adeudo', d.revisiones_adeudo);
          const partes = [];
          if (d.ajustes) partes.push('Monto en ajustes: $' + Number(d.ajustes_monto).toLocaleString('es-MX', { minimumFractionDigits: 2 }) + ' · ultimo el ' + d.ultimo_ajuste);
          if (d.ajustes_ultimos_90) partes.push(d.ajustes_ultimos_90 + ' en los ultimos 90 dias');
          if (d.ultima_revision_adeudo) partes.push('Ultima revision de adeudo: ' + d.ultima_revision_adeudo);
          poner('detalle', partes.join(' · ') || 'Sin ajustes ni revisiones de adeudo registradas.');
        })
        // Sin conexion o error del servidor el formulario sigue funcionando sin el historial
        .catch(() => { if (actual === pedido) { poner('ajustes', '-'); poner('revisiones_adeudo', '-'); poner('detalle', 'No se pudo consultar el historial.'); } });
    };

    radios.forEach((r) => r.addEventListener('change', aplicar));
    select?.addEventListener('change', cargarHistorial);
    aplicar();
  });

  // Gestor de contraseñas: ver y copiar piden la contraseña al servidor (con confirmacion
  // reciente) y la ocultan despues de unos segundos. Nunca se guarda en el navegador.
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const copiarTexto = (texto) => {
    if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(texto);
    // Sin HTTPS (por ejemplo por IP de Tailscale) el portapapeles moderno no existe
    return new Promise((resolve, reject) => {
      const area = document.createElement('textarea');
      area.value = texto;
      area.setAttribute('readonly', '');
      area.style.position = 'fixed';
      area.style.opacity = '0';
      document.body.appendChild(area);
      area.select();
      const ok = document.execCommand('copy');
      document.body.removeChild(area);
      ok ? resolve() : reject(new Error('copiar'));
    });
  };
  const pedirSecreto = (caja) => fetch(caja.dataset.url + (caja.dataset.notas ? '?notas=1' : ''), {
    method: 'POST',
    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
    credentials: 'same-origin'
  }).then((r) => r.json().then((d) => ({ estado: r.status, datos: d })));

  document.querySelectorAll('[data-secreto]').forEach((caja) => {
    const valor = caja.querySelector('[data-secreto-valor]');
    const notas = document.querySelector('[data-secreto-notas]');
    let temporizador = null;
    const ocultar = () => {
      valor.textContent = '••••••••';
      if (notas && caja.dataset.notas) notas.textContent = 'Se muestran al ver la contraseña.';
    };
    const obtener = () => pedirSecreto(caja).then(({ estado, datos }) => {
      if (estado === 423 && datos.confirmar) { window.location.href = datos.confirmar; return null; }
      if (estado !== 200) { valor.textContent = datos.message || 'No disponible'; return null; }
      return datos;
    }).catch(() => { valor.textContent = 'Sin conexion con el servidor'; return null; });

    caja.querySelector('[data-secreto-ver]')?.addEventListener('click', () => {
      obtener().then((datos) => {
        if (!datos) return;
        valor.textContent = datos.contrasena || '(vacia)';
        if (notas && caja.dataset.notas) notas.textContent = datos.notas || '-';
        clearTimeout(temporizador);
        temporizador = setTimeout(ocultar, (datos.segundos || 30) * 1000);
      });
    });
    caja.querySelector('[data-secreto-copiar]')?.addEventListener('click', (e) => {
      const boton = e.currentTarget;
      obtener().then((datos) => {
        if (!datos || !datos.contrasena) return;
        copiarTexto(datos.contrasena).then(() => {
          boton.classList.add('text-success');
          setTimeout(() => boton.classList.remove('text-success'), 1500);
        }).catch(() => { valor.textContent = 'No se pudo copiar'; });
      });
    });
  });

  // Formulario del gestor: mostrar/ocultar y generar contraseña segura
  document.querySelectorAll('[data-password-input]').forEach((input) => {
    const grupo = input.closest('.input-group');
    grupo?.querySelector('[data-password-toggle]')?.addEventListener('click', () => {
      input.type = input.type === 'password' ? 'text' : 'password';
    });
    grupo?.querySelector('[data-password-generar]')?.addEventListener('click', () => {
      const letras = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789#$%&*+-=?@';
      const bytes = new Uint32Array(16);
      window.crypto.getRandomValues(bytes);
      input.value = Array.from(bytes, (b) => letras[b % letras.length]).join('');
      input.type = 'text';
    });
  });

  // Numero de serie: avisa si ya esta en inventario o si se dara de alta al guardar
  document.querySelectorAll('[data-serie-url]').forEach((input) => {
    const salida = document.querySelector('[data-serie-resultado]');
    let espera = null;
    input.addEventListener('input', () => {
      clearTimeout(espera);
      const serie = input.value.trim();
      if (!salida) return;
      if (!serie) { salida.textContent = ''; return; }
      espera = setTimeout(() => {
        fetch(input.dataset.serieUrl + '?numero=' + encodeURIComponent(serie), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
          .then((r) => r.json())
          .then((d) => {
            salida.textContent = '';
            const linea = document.createElement('span');
            if (d.encontrado) {
              linea.className = 'text-success';
              linea.textContent = 'Encontrado en inventario: ' + d.clave + ' - ' + d.nombre + (d.responsable ? ' (' + d.responsable + ')' : '');
            } else {
              linea.className = 'text-warning';
              linea.textContent = 'No esta en inventario: se dara de alta al guardar.';
            }
            salida.appendChild(linea);
          })
          .catch(() => { salida.textContent = 'No se pudo consultar el inventario.'; });
      }, 400);
    });
  });

  // Codigos QR: <div data-qr="TOKEN"> se dibuja como SVG (libreria qrcode-generator)
  document.querySelectorAll('[data-qr]').forEach((caja) => {
    if (typeof window.qrcode !== 'function') {
      caja.textContent = 'No se pudo cargar el generador de QR (revisa la conexion a internet).';
      caja.classList.add('small', 'text-danger');
      return;
    }
    const qr = window.qrcode(0, 'M');
    qr.addData(caja.dataset.qr);
    qr.make();
    caja.innerHTML = qr.createSvgTag({ cellSize: 6, margin: 2, scalable: true });
  });

  // Boton de impresion (la hoja de QR se guarda como PDF desde el dialogo del navegador)
  // El reporte general tiene su propio boton de imprimir (revisa la firma antes)
  if (!document.querySelector('[data-reporte-firma]')) {
    document.querySelectorAll('[data-imprimir]').forEach((btn) => btn.addEventListener('click', () => window.print()));
  }

  // Graficas declarativas: <canvas data-chart='{"type":"bar","labels":[],"data":[]}'>
  // Opcionales: datasets (varias series, linea + barras, eje y2), keys + link (clic = filtro
  // cruzado, __VALOR__ se reemplaza por la clave), activo (resalta la clave filtrada).
  if (window.Chart) {
    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.color = '#7a8496';
    Chart.defaults.borderColor = '#eef1f5';
    // En el reporte imprimible las graficas se dibujan sin animacion para que salgan completas al imprimir
    const modoReporte = !!document.querySelector('[data-modo-reporte]');
    if (modoReporte) Chart.defaults.animation = false;
    const dinero = (v) => '$' + Number(v || 0).toLocaleString('es-MX', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
    const tenue = (hex) => hex + '55';

    document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
      let cfg;
      try { cfg = JSON.parse(canvas.dataset.chart); } catch (e) { return; }
      const circular = cfg.type === 'doughnut';
      const keys = cfg.keys || [];
      const activo = cfg.activo === null || cfg.activo === undefined ? null : String(cfg.activo);
      const resaltar = (color) => (activo === null ? color : keys.map((k) => (String(k) === activo ? color : tenue(color))));

      const series = cfg.datasets || [{ data: cfg.data, color: cfg.color }];
      const datasets = series.map((d, i) => {
        const tipo = d.type || cfg.type;
        const base = palette[d.color || cfg.color || (i ? 'gold' : 'blue')] || palette.blue;
        const colores = circular ? (cfg.colors || serie) : (tipo === 'bar' ? (d.colors || resaltar(base)) : base);
        return {
          label: d.label || '',
          data: d.data,
          type: d.type || undefined,
          yAxisID: d.axis === 'y2' ? 'y2' : 'y',
          backgroundColor: tipo === 'line' ? 'rgba(232,168,20,.12)' : colores,
          borderColor: circular ? '#fff' : (tipo === 'line' ? base : colores),
          borderWidth: 2,
          borderRadius: tipo === 'bar' ? 6 : 0,
          fill: tipo === 'line' && !cfg.datasets,
          tension: 0.35,
          pointRadius: tipo === 'line' ? 3 : 0,
          maxBarThickness: 36,
          order: tipo === 'line' ? 0 : 1,
          esDinero: !!d.money
        };
      });
      const conY2 = series.some((d) => d.axis === 'y2');

      const opciones = {
        maintainAspectRatio: false,
        indexAxis: cfg.horizontal ? 'y' : 'x',
        cutout: circular ? '64%' : undefined,
        plugins: {
          legend: { display: circular || series.length > 1, position: 'bottom', labels: { boxWidth: 10, usePointStyle: true } },
          tooltip: {
            callbacks: {
              label: (ctx) => {
                const valor = ctx.dataset.esDinero ? dinero(ctx.raw) : Number(ctx.raw).toLocaleString('es-MX');
                return (ctx.dataset.label ? ctx.dataset.label + ': ' : (circular ? ctx.label + ': ' : '')) + valor;
              }
            }
          }
        },
        scales: circular ? {} : {
          x: { grid: { display: false }, ticks: cfg.horizontal ? { precision: 0 } : {} },
          y: { beginAtZero: true, ticks: cfg.horizontal ? { autoSkip: false } : { precision: 0 }, grid: { display: !cfg.horizontal } },
          ...(conY2 ? { y2: { beginAtZero: true, position: 'right', grid: { display: false }, ticks: { callback: (v) => dinero(v) } } } : {})
        }
      };

      // Clic en una barra o rebanada: aplica el filtro cruzado
      if (cfg.link && keys.length) {
        opciones.onClick = (evt, elementos) => {
          if (!elementos.length) return;
          const clave = keys[elementos[0].index];
          if (clave === '' || clave === null || clave === undefined) return;
          window.location.href = cfg.link.replace('__VALOR__', encodeURIComponent(clave));
        };
        opciones.onHover = (evt, elementos) => { evt.native.target.style.cursor = elementos.length ? 'pointer' : 'default'; };
      }

      if (cfg.legend === false) opciones.plugins.legend.display = false;
      if (cfg.max100 && opciones.scales.y) opciones.scales.y.max = 100;
      new Chart(canvas, { type: cfg.type, data: { labels: cfg.labels, datasets }, options: opciones });
    });

    // Al imprimir, las graficas se ajustan al ancho de la hoja
    if (modoReporte) {
      const ajustar = () => Object.values(Chart.instances || {}).forEach((c) => c.resize());
      window.addEventListener('beforeprint', ajustar);
      window.addEventListener('afterprint', ajustar);
    }
  }

  // Reporte general: firma del ingeniero. Con "firmar en pantalla" no deja imprimir sin firma.
  const firmaReporte = document.querySelector('[data-reporte-firma]');
  const ponerFirma = () => {
    if (!firmaReporte) return;
    const modo = (firmaReporte.querySelector('[name="modo_firma"]:checked') || {}).value || 'ninguna';
    const pad = firmaReporte.querySelector('[data-firma-pad]');
    const valor = firmaReporte.querySelector('input[name="firma_reporte"]')?.value || '';
    pad?.classList.toggle('d-none', modo !== 'pantalla');
    // "Sin nombre ni firma" quita el nombre del ingeniero de la portada y el bloque de firma
    document.querySelectorAll('[data-rep-elaboro]').forEach((el) => el.classList.toggle('d-none', modo === 'ninguna'));
    document.querySelectorAll('[data-rep-firma-img]').forEach((img) => {
      if (modo === 'pantalla' && valor) { img.src = valor; img.classList.remove('d-none'); } else { img.removeAttribute('src'); img.classList.add('d-none'); }
    });
  };
  firmaReporte?.addEventListener('change', ponerFirma);
  ponerFirma();
  document.querySelectorAll('[data-autosubmit]').forEach((el) => el.addEventListener('change', () => el.form?.submit()));

  document.querySelectorAll('[data-imprimir]').forEach((boton) => boton.addEventListener('click', () => {
    if (firmaReporte) {
      const modo = (firmaReporte.querySelector('[name="modo_firma"]:checked') || {}).value || 'ninguna';
      const valor = firmaReporte.querySelector('input[name="firma_reporte"]')?.value || '';
      const aviso = firmaReporte.querySelector('[data-firma-aviso]');
      if (modo === 'pantalla' && !valor) {
        aviso?.classList.remove('d-none');
        firmaReporte.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
      }
      aviso?.classList.add('d-none');
    }
    window.print();
  }));
})();
