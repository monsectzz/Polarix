// Comunicación con el servidor. El token CSRF vive solo en memoria.
let csrf = '';

export function usarToken(token) {
  csrf = token;
}

export async function api(ruta, metodo = 'GET', cuerpo) {
  let res;
  try {
    res = await fetch('/api/' + ruta, {
      method: metodo,
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
      body: metodo === 'GET' ? undefined : JSON.stringify(cuerpo ?? {}),
    });
  } catch {
    throw new Error('No hay conexión con el servidor. Revisa tu internet e intenta de nuevo.');
  }
  const datos = await res.json().catch(() => ({}));
  if (!res.ok) {
    const error = new Error(datos.error || 'Ocurrió un error inesperado.');
    error.estado = res.status;
    throw error;
  }
  return datos;
}
