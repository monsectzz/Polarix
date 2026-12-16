import { api } from './api.js';

const form = document.getElementById('form-login');
const mensaje = document.getElementById('mensaje');

form.addEventListener('submit', async (e) => {
  e.preventDefault();
  const boton = form.querySelector('button');
  boton.disabled = true;
  mensaje.textContent = '';
  try {
    await api('login', 'POST', Object.fromEntries(new FormData(form)));
    location.href = '/panel.html';
  } catch (error) {
    mensaje.className = 'mensaje error';
    mensaje.textContent = error.message;
    boton.disabled = false;
  }
});
