const nav = document.querySelector('.nav');
const menu = nav.querySelector('.menu');
function setMenu(open) { nav.classList.toggle('open', open); menu.setAttribute('aria-expanded', open); }
menu.addEventListener('click', () => setMenu(!nav.classList.contains('open')));
nav.querySelector('nav').addEventListener('click', () => setMenu(false));
addEventListener('keydown', e => { if (e.key === 'Escape') setMenu(false); });

const boxes = [...document.querySelectorAll('[data-w]')];
boxes.forEach(box => box.addEventListener('change', () => {
  const n = boxes.reduce((total, b) => total + (b.checked ? +b.dataset.w : 0), 0);
  document.getElementById('score').textContent = n;
  document.getElementById('verdict').textContent = n >= 80 ? 'Strong Match' : n >= 50 ? 'Moderate Match' : 'Low Match';
}));

const amount = document.getElementById('amt');
amount.addEventListener('input', () => {
  const fee = Math.max(0, +amount.value) * 0.02;
  document.getElementById('fee').textContent = 'LKR ' + fee.toLocaleString('en-LK', { maximumFractionDigits: 2 });
});
