const kotak = document.getElementById('qr');
new QRCode(kotak, { text: kotak.dataset.isi, width: 280, height: 280, correctLevel: QRCode.CorrectLevel.M });
