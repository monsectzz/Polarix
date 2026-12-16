import { api, usarToken } from './api.js';

const $ = (id) => document.getElementById(id);
const pesos = (n) => new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' }).format(n);
const centavos = (texto) => (/^\d{1,8}(\.\d{1,2})?$/.test(texto) ? Math.round(Number(texto) * 100) : null);
// Fecha local del dispositivo; toISOString() daría la fecha UTC y adelantaría el día por la tarde.
const hoy = () => new Date().toLocaleDateString('sv-SE');

const MODULOS = [
  { id: 'resumen', nombre: 'Resumen', roles: ['gerente'], cargar: cargarResumen },
  { id: 'vender', nombre: 'Vender', roles: ['gerente', 'empleado'], cargar: cargarVenta },
  { id: 'inventario', nombre: 'Inventario', roles: ['gerente'], cargar: cargarInventario },
  { id: 'abasto', nombre: 'Reabastecer', roles: ['gerente'], cargar: cargarAbasto },
  { id: 'caja', nombre: 'Caja', roles: ['gerente'], cargar: cargarCaja },
  { id: 'clientes', nombre: 'Clientes', roles: ['gerente', 'empleado'], cargar: cargarClientes },
  { id: 'usuarios', nombre: 'Usuarios', roles: ['gerente'], cargar: cargarUsuarios },
  { id: 'bitacora', nombre: 'Bitácora', roles: ['gerente'], cargar: cargarBitacora },
];
let usuario;
let productos = [];
let editando = null;
let folio = null;

// ---------- Utilidades ----------
function avisar(texto, tipo = 'ok') {
  $('mensaje').className = 'mensaje ' + (texto ? tipo : '');
  $('mensaje').textContent = texto;
  if (texto) $('mensaje').scrollIntoView({ block: 'center' });
}

/** Ejecuta una acción, bloquea el botón mientras termina (evita doble envío) y muestra el error si falla. */
async function intentar(accion, boton) {
  if (boton) boton.disabled = true;
  try {
    avisar('');
    await accion();
  } catch (error) {
    if (error.estado === 401) {
      location.href = '/login.html';
      return;
    }
    avisar(error.message, 'error');
  } finally {
    if (boton) boton.disabled = false;
  }
}

/** Crea un elemento. Siempre usa textContent: lo que escriban los usuarios nunca se interpreta como HTML. */
function crear(etiqueta, texto = '', clase = '') {
  const el = document.createElement(etiqueta);
  el.textContent = texto ?? '';
  if (clase) el.className = clase;
  return el;
}

function boton(texto, accion, clase = 'secundario chico') {
  const b = crear('button', texto, clase);
  b.type = 'button';
  b.addEventListener('click', () => intentar(accion, b));
  return b;
}

/** columnas: [[título, fila => texto | elemento, clase?], ...] */
function tabla(id, columnas, filas, vacio) {
  if (filas.length === 0) {
    $(id).replaceChildren(crear('p', vacio, 'vacio'));
    return;
  }
  const t = crear('table');
  const cabeza = t.createTHead().insertRow();
  columnas.forEach(([titulo, , clase]) => {
    const th = crear('th', titulo, clase);
    th.scope = 'col';
    cabeza.append(th);
  });
  const cuerpo = t.createTBody();
  filas.forEach((fila) => {
    const tr = cuerpo.insertRow();
    columnas.forEach(([, valor, clase]) => {
      const v = valor(fila);
      const td = crear('td', v instanceof Node ? '' : v, clase);
      if (v instanceof Node) td.append(v);
      tr.append(td);
    });
  });
  $(id).replaceChildren(t);
}

function alEnviar(id, accion) {
  const form = $(id);
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    intentar(() => accion(Object.fromEntries(new FormData(form)), form), e.submitter);
  });
}

function opciones(select, filas) {
  select.replaceChildren(...filas.map((f) => new Option(f.nombre, f.id)));
}

const grupo = (...hijos) => {
  const d = crear('div', '', 'acciones');
  d.append(...hijos);
  return d;
};

// ---------- Resumen ----------
async function cargarResumen() {
  const p = await api('panel');
  const cifras = [
    ['Vendido', pesos(p.ventas_hoy.total)],
    ['Ventas', p.ventas_hoy.num_ventas],
    ['Clientes atendidos', p.clientes_hoy],
    ['Solicitudes pendientes', p.solicitudes_pendientes],
  ];
  $('cifras').replaceChildren(...cifras.map(([nombre, valor]) => {
    const d = crear('div');
    d.append(crear('dt', nombre), crear('dd', valor));
    return d;
  }));
  tabla('tabla-bajos', [
    ['Producto', (x) => x.nombre],
    ['Existencia', (x) => x.stock, 'num'],
    ['Mínimo', (x) => x.stock_minimo, 'num'],
  ], p.bajo_minimo, 'Todo está por encima de su nivel mínimo.');
}

// ---------- Ventas ----------
async function cargarVenta() {
  productos = (await api('productos')).productos;
  $('productos').replaceChildren(...productos.map((p) => {
    const li = crear('li');
    const datos = crear('div', p.nombre, 'nombre');
    datos.append(crear('small', `${pesos(p.precio)} · ${p.stock > 0 ? `quedan ${p.stock}` : 'agotado'}`));
    const n = crear('input');
    Object.assign(n, { type: 'number', min: 0, max: p.stock, value: 0, disabled: p.stock <= 0 });
    n.dataset.id = p.id;
    n.setAttribute('aria-label', `Cantidad de ${p.nombre}`);
    const mover = (d) => {
      n.value = Math.min(p.stock, Math.max(0, (parseInt(n.value, 10) || 0) + d));
      recalcular();
    };
    const menos = crear('button', '−', 'paso');
    const mas = crear('button', '+', 'paso');
    [[menos, -1, 'Quitar'], [mas, 1, 'Agregar']].forEach(([b, d, verbo]) => {
      b.type = 'button';
      b.disabled = p.stock <= 0;
      b.setAttribute('aria-label', `${verbo} ${p.nombre}`);
      b.addEventListener('click', () => mover(d));
    });
    li.append(datos, menos, n, mas);
    return li;
  }));
  if (productos.length === 0) $('productos').append(crear('li', 'No hay productos a la venta.', 'vacio'));
  recalcular();
}

const renglones = () => [...$('productos').querySelectorAll('input')]
  .map((i) => ({ producto_id: Number(i.dataset.id), cantidad: parseInt(i.value, 10) || 0 }))
  .filter((i) => i.cantidad > 0);

function recalcular() {
  const total = renglones().reduce((suma, r) => {
    const p = productos.find((x) => Number(x.id) === r.producto_id);
    return suma + Math.round(p.precio * 100) * r.cantidad;
  }, 0);
  const pago = centavos($('pago').value);
  $('total').textContent = pesos(total / 100);
  $('cambio').textContent = pago !== null && pago >= total ? pesos((pago - total) / 100) : '—';
}
$('form-venta').addEventListener('input', recalcular);

alEnviar('form-venta', async ({ pago }, form) => {
  const items = renglones();
  if (items.length === 0) throw new Error('Agrega al menos un producto.');
  const v = await api('ventas', 'POST', { items, pago });
  folio = v.venta_id;
  form.reset();
  await cargarVenta();
  $('ticket-texto').textContent = `Venta ${folio}: total ${pesos(v.total)}, pago ${pesos(v.pago)}, cambio ${pesos(v.cambio)}.`;
  $('contar-cliente').hidden = false;
  $('ticket').hidden = false;
  avisar('Venta registrada.');
});

$('contar-cliente').addEventListener('click', (e) => intentar(async () => {
  await api('clientes', 'POST', { venta_id: folio });
  $('contar-cliente').hidden = true;
  avisar('Cliente contado.');
}, e.currentTarget));

// ---------- Inventario ----------
async function cargarInventario() {
  const { productos: lista } = await api('inventario');
  tabla('tabla-inventario', [
    ['Producto', (p) => p.nombre],
    ['Categoría', (p) => p.categoria],
    ['Precio', (p) => pesos(p.precio), 'num'],
    ['Existencia', (p) => p.stock, 'num'],
    ['Mínimo', (p) => p.stock_minimo, 'num'],
    ['Estado', (p) => (Number(p.activo) === 0 ? crear('span', 'Inactivo', 'etiqueta')
      : Number(p.bajo_minimo) ? crear('span', 'Reabastecer', 'etiqueta alerta') : crear('span', 'Bien', 'etiqueta bien'))],
    ['', (p) => boton('Editar', async () => editar(p))],
  ], lista, 'Todavía no hay productos. Agrega el primero aquí abajo.');
}

function editar(p) {
  editando = p?.id ?? null;
  const f = $('form-producto');
  $('titulo-producto').textContent = p ? `Editar ${p.nombre}` : 'Nuevo producto';
  $('campo-stock').hidden = !!p;
  $('campo-activo').hidden = !p;
  $('cancelar-edicion').hidden = !p;
  if (!p) return;
  ['nombre', 'categoria', 'precio', 'stock_minimo'].forEach((c) => { f.elements[c].value = p[c]; });
  f.elements.activo.checked = Number(p.activo) === 1;
  f.elements.nombre.focus();
}
$('form-producto').addEventListener('reset', () => editar(null));

alEnviar('form-producto', async (d, form) => {
  const datos = { nombre: d.nombre, categoria: d.categoria, precio: d.precio, stock_minimo: Number(d.stock_minimo) };
  if (editando) await api(`productos/${editando}`, 'PUT', { ...datos, activo: form.elements.activo.checked });
  else await api('productos', 'POST', { ...datos, stock: Number(d.stock) });
  form.reset();
  await cargarInventario();
  avisar('Producto guardado.');
});

// ---------- Reabastecimiento ----------
async function cargarAbasto() {
  const [s, p, i] = await Promise.all([api('solicitudes'), api('proveedores'), api('inventario')]);
  opciones($('form-solicitud').elements.proveedor_id, p.proveedores);
  opciones($('form-solicitud').elements.producto_id, i.productos.filter((x) => Number(x.activo)));
  const mover = (x, accion, texto) => async () => {
    await api(`solicitudes/${x.id}/${accion}`, 'POST');
    await cargarAbasto();
    avisar(texto);
  };
  tabla('tabla-solicitudes', [
    ['Folio', (x) => x.id, 'num'],
    ['Proveedor', (x) => x.proveedor],
    ['Producto', (x) => x.producto],
    ['Cantidad', (x) => x.cantidad, 'num'],
    ['Estado', (x) => crear('span', x.estado[0].toUpperCase() + x.estado.slice(1),
      'etiqueta ' + ({ pendiente: 'alerta', recibida: 'bien' }[x.estado] ?? ''))],
    ['', (x) => (x.estado !== 'pendiente' ? '' : grupo(
      boton('Recibir', mover(x, 'recibir', `Entraron ${x.cantidad} piezas de ${x.producto}.`)),
      boton('Cancelar', mover(x, 'cancelar', `Solicitud ${x.id} cancelada.`)),
    ))],
  ], s.solicitudes, 'No hay solicitudes todavía.');
}

alEnviar('form-solicitud', async (d, form) => {
  await api('solicitudes', 'POST', { proveedor_id: Number(d.proveedor_id), producto_id: Number(d.producto_id),
    cantidad: Number(d.cantidad), observaciones: d.observaciones });
  form.reset();
  await cargarAbasto();
  avisar('Solicitud creada.');
});

alEnviar('form-proveedor', async (d, form) => {
  await api('proveedores', 'POST', d);
  form.reset();
  await cargarAbasto();
  avisar('Proveedor guardado.');
});

// ---------- Caja ----------
async function cargarCaja() {
  const f = $('form-corte').elements.fecha;
  f.max = hoy();
  if (!f.value) f.value = hoy();
  await Promise.all([verPendiente(), verVentas(), verCortes()]);
}

async function verPendiente() {
  const p = await api('cortes/pendiente?fecha=' + encodeURIComponent($('form-corte').elements.fecha.value));
  $('pendiente').textContent = `Ventas sin corte hasta esa fecha: ${p.num_ventas}. Debe haber ${pesos(p.total)} en caja.`;
}
$('form-corte').elements.fecha.addEventListener('change', () => intentar(verPendiente));

async function verCortes() {
  tabla('tabla-cortes', [
    ['Fecha', (c) => c.fecha],
    ['Responsable', (c) => c.responsable],
    ['Ventas', (c) => c.num_ventas, 'num'],
    ['Esperado', (c) => pesos(c.total_ventas), 'num'],
    ['Contado', (c) => pesos(c.efectivo_contado), 'num'],
    ['Resultado', (c) => {
      const d = Number(c.diferencia);
      return crear('span', d === 0 ? 'Cuadra' : `${d < 0 ? 'Faltan' : 'Sobran'} ${pesos(Math.abs(d))}`,
        'etiqueta ' + (d === 0 ? 'bien' : 'alerta'));
    }],
    ['Observaciones', (c) => c.observaciones],
  ], (await api('cortes')).cortes, 'Todavía no hay cortes.');
}

alEnviar('form-corte', async (d, form) => {
  const c = await api('cortes', 'POST', d);
  form.reset();
  await cargarCaja();
  avisar(`Corte registrado: ${c.num_ventas} ventas por ${pesos(c.total_ventas)}, diferencia ${pesos(c.diferencia)}.`);
});

function periodo(form) {
  ['desde', 'hasta'].forEach((c) => { if (!form.elements[c].value) form.elements[c].value = hoy(); });
  return new URLSearchParams(new FormData(form));
}

async function verVentas() {
  const v = await api('ventas?' + periodo($('filtro-ventas')));
  $('resumen-ventas').textContent = `${v.resumen.num_ventas} ventas por ${pesos(v.resumen.total)}.`;
  tabla('tabla-ventas', [
    ['Folio', (x) => x.id, 'num'],
    ['Fecha', (x) => x.creado_en.slice(0, 16)],
    ['Empleado', (x) => x.empleado],
    ['Total', (x) => pesos(x.total), 'num'],
    ['Pago', (x) => pesos(x.pago), 'num'],
    ['Cambio', (x) => pesos(x.cambio), 'num'],
    ['Corte', (x) => x.corte_id ?? 'Pendiente'],
  ], v.ventas, 'No hay ventas en ese periodo.');
}
alEnviar('filtro-ventas', verVentas);

// ---------- Clientes, usuarios y bitácora ----------
async function cargarClientes() {
  const c = await api('clientes?' + periodo($('filtro-clientes')));
  $('resumen-clientes').textContent = `${c.total} clientes atendidos en el periodo.`;
  tabla('tabla-clientes', [
    ['Fecha', (x) => x.creado_en.slice(0, 16)],
    ['Venta', (x) => x.venta_id, 'num'],
    ['Total', (x) => pesos(x.total), 'num'],
    ['Atendió', (x) => x.empleado],
  ], c.clientes, 'No hay clientes contados en ese periodo.');
}
alEnviar('filtro-clientes', cargarClientes);

async function cargarUsuarios() {
  tabla('tabla-usuarios', [
    ['Nombre', (u) => u.nombre],
    ['Correo', (u) => u.email],
    ['Rol', (u) => u.rol[0].toUpperCase() + u.rol.slice(1)],
    ['Estado', (u) => crear('span', Number(u.activo) ? 'Activo' : 'Inactivo', 'etiqueta ' + (Number(u.activo) ? 'bien' : ''))],
    ['', (u) => (Number(u.id) === usuario.id ? '' : boton(Number(u.activo) ? 'Desactivar' : 'Activar', async () => {
      await api(`usuarios/${u.id}/estado`, 'PUT', { activo: !Number(u.activo) });
      await cargarUsuarios();
      avisar('Usuario actualizado.');
    }))],
  ], (await api('usuarios')).usuarios, 'No hay usuarios.');
}

alEnviar('form-usuario', async (d, form) => {
  await api('usuarios', 'POST', d);
  form.reset();
  await cargarUsuarios();
  avisar('Usuario creado.');
});

async function cargarBitacora() {
  tabla('tabla-bitacora', [
    ['Fecha', (b) => b.creado_en],
    ['Usuario', (b) => b.usuario ?? 'Desconocido'],
    ['Acción', (b) => b.accion.replaceAll('_', ' ')],
    ['Detalle', (b) => b.detalle],
    ['IP', (b) => b.ip],
  ], (await api('bitacora')).bitacora, 'Sin movimientos.');
}

// ---------- Arranque ----------
async function abrir(id) {
  document.querySelectorAll('main > section').forEach((s) => { s.hidden = s.id !== id; });
  document.querySelectorAll('#menu button').forEach((b) => b.toggleAttribute('aria-current', b.dataset.id === id));
  $('ticket').hidden = true;
  const modulo = MODULOS.find((m) => m.id === id);
  if (modulo) await modulo.cargar();
}

$('salir').addEventListener('click', (e) => intentar(async () => {
  await api('logout', 'POST');
  location.href = '/login.html';
}, e.currentTarget));

intentar(async () => {
  const s = await api('sesion');
  usarToken(s.csrf);
  usuario = s.usuario;
  $('saludo').textContent = `${usuario.nombre} · ${usuario.rol}`;
  const propios = MODULOS.filter((m) => m.roles.includes(usuario.rol));
  $('menu').replaceChildren(...propios.map((m) => {
    const b = boton(m.nombre, () => abrir(m.id), '');
    b.dataset.id = m.id;
    return b;
  }));
  await abrir(propios[0]?.id ?? 'sin-modulos');
});
