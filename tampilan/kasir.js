const kartu = document.querySelectorAll('.kartu');

function hitungTotal() {
  const daftar = document.getElementById('daftar');
  let total = 0;
  daftar.replaceChildren();
  kartu.forEach((k) => {
    const n = Number(k.querySelector('input').value);
    k.classList.toggle('dipilih', n > 0);
    if (n > 0) {
      total += n * k.dataset.harga;
      const baris = document.createElement('li');
      baris.textContent = n + ' x ' + k.dataset.nama; // textContent aman dari XSS
      daftar.append(baris);
    }
  });
  if (total === 0) daftar.textContent = 'Belum ada menu dipilih.';
  document.getElementById('total').textContent = 'Rp' + total.toLocaleString('id-ID');
}

kartu.forEach((k) => {
  const isian = k.querySelector('input');
  isian.addEventListener('input', hitungTotal);
  k.querySelectorAll('[data-ubah]').forEach((tombol) => {
    tombol.addEventListener('click', () => {
      isian.value = Math.min(99, Math.max(0, Number(isian.value) + Number(tombol.dataset.ubah)));
      hitungTotal();
    });
  });
});

document.querySelectorAll('[data-saring]').forEach((tombol) => {
  tombol.addEventListener('click', () => {
    const pilih = tombol.dataset.saring;
    document.querySelectorAll('[data-saring]').forEach((t) => t.setAttribute('aria-pressed', t === tombol));
    kartu.forEach((k) => { k.hidden = pilih !== 'semua' && k.dataset.kategori !== pilih; });
  });
});
hitungTotal();
