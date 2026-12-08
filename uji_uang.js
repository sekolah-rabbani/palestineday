/* Skrip sementara — dihapus setelah dijalankan. */

const fs = require('fs');

// Ambil fungsi apa adanya dari partial, buang komentar Blade-nya.
const blade = fs.readFileSync('resources/views/pld2026/_uang.blade.php', 'utf8');
const js = blade.replace(/\{\{--[\s\S]*?--\}\}/g, '');

const dibuat = new Function(js + `
  return { angkaUang, rapikanUang, digitSebelumKursor, posisiSetelahDigit, pasangUang, kupasUang };
`);
const U = dibuat();

let gagal = 0;
function cek(nama, dapat, harap) {
  const ok = dapat === harap;
  if (!ok) gagal++;
  console.log(
    `${ok ? 'ok  ' : 'GAGAL'} ${nama.padEnd(46)} dapat=${JSON.stringify(dapat)}` +
    (ok ? '' : `  harap=${JSON.stringify(harap)}`)
  );
}

console.log('--- Membaca nilai ---');
cek("angkaUang('100.000')", U.angkaUang('100.000'), 100000);
cek("angkaUang('1.000.000')", U.angkaUang('1.000.000'), 1000000);
cek("angkaUang('100000')", U.angkaUang('100000'), 100000);
cek("angkaUang('')", U.angkaUang(''), 0);
cek("angkaUang(null)", U.angkaUang(null), 0);
cek("angkaUang(undefined)", U.angkaUang(undefined), 0);
cek("angkaUang('abc')", U.angkaUang('abc'), 0);
cek("angkaUang('  250 ')  (spasi)", U.angkaUang('  250 '), 250);
cek("angkaUang('100.000.000')", U.angkaUang('100.000.000'), 100000000);

console.log('\n--- Membentuk tampilan ---');
cek('rapikanUang(100000)', U.rapikanUang(100000), '100.000');
cek('rapikanUang(1000000)', U.rapikanUang(1000000), '1.000.000');
cek('rapikanUang(250)', U.rapikanUang(250), '250');
cek('rapikanUang(0) kosong, bukan "0"', U.rapikanUang(0), '');
cek('rapikanUang("")', U.rapikanUang(''), '');
cek('rapikanUang(null)', U.rapikanUang(null), '');
cek('rapikanUang("100.000") dari string', U.rapikanUang('100.000'), '100.000');

console.log('\n--- Pembanding: jalur lama yang bermasalah ---');
cek('Number("100.000") — INI masalahnya', Number('100.000'), 100);
cek('Number("1.000.000") NaN', Number.isNaN(Number('1.000.000')), true);
cek('angkaUang membaik di kasus yang sama', U.angkaUang('1.000.000'), 1000000);

console.log('\n--- Kursor ---');
// "100.000", kursor sesudah digit ke-3 (yaitu sesudah "100")
cek('posisiSetelahDigit("100.000", 3)', U.posisiSetelahDigit('100.000', 3), 3);
cek('posisiSetelahDigit("100.000", 4)', U.posisiSetelahDigit('100.000', 4), 5);
cek('posisiSetelahDigit("100.000", 6)', U.posisiSetelahDigit('100.000', 6), 7);
cek('posisiSetelahDigit("100.000", 0)', U.posisiSetelahDigit('100.000', 0), 0);
cek('posisiSetelahDigit("", 3) aman', U.posisiSetelahDigit('', 3), 0);

console.log('\n--- Simulasi mengetik pada medan ---');
// Medan tiruan seadanya: cukup untuk pasangUang.
function medan(nilaiAwal) {
  const inp = {
    value: nilaiAwal,
    selectionStart: String(nilaiAwal).length,
    pendengar: {},
    addEventListener(nama, fn) { this.pendengar[nama] = fn; },
    setSelectionRange(a) { this.selectionStart = a; },
  };
  U.pasangUang(inp);
  return inp;
}

// Saat dipasang, nilai lama dirapikan sekali.
cek('nilai old() 100000 -> "100.000"', medan('100000').value, '100.000');
cek('nilai old() kosong tetap kosong', medan('').value, '');
cek('nilai old() "100.000" tidak jadi "100.000.000"', medan('100.000').value, '100.000');

// Ketik digit satu per satu di ujung: 1 -> 10 -> 100 -> 1000 ...
let inp = medan('');
for (const digit of '100000') {
  inp.value = inp.value + digit;                 // peramban menyisipkan
  inp.selectionStart = inp.value.length;
  inp.pendengar.input();
}
cek('mengetik "100000" menghasilkan "100.000"', inp.value, '100.000');
cek('kursor berakhir di ujung', inp.selectionStart, 7);

// Tempel nilai berformat: tidak boleh menambah titik kedua.
inp = medan('');
inp.value = '100.000';
inp.selectionStart = 7;
inp.pendengar.input();
cek('tempel "100.000" tetap "100.000"', inp.value, '100.000');

// Sisipkan digit di tengah: "1|00.000" -> ketik 5 -> "15|0.000"
inp = medan('100000');
inp.value = '150.000';
inp.selectionStart = 2;                          // sesudah "15"
cek('  (prasyarat) digitSebelumKursor = 2', U.digitSebelumKursor(inp), 2);
inp.pendengar.input();
cek('sisip di tengah: nilai "150.000"', inp.value, '150.000');
cek('sisip di tengah: kursor tetap sesudah "15"', inp.selectionStart, 2);

// Hapus semua isi.
inp = medan('100000');
inp.value = '';
inp.selectionStart = 0;
inp.pendengar.input();
cek('dikosongkan -> kosong, bukan "0"', inp.value, '');

console.log('\n--- Yang dikirim ke server ---');
inp = medan('100000');
cek('  (prasyarat) tampil "100.000"', inp.value, '100.000');
U.kupasUang(inp);
cek('kupasUang -> "100000"', inp.value, '100000');
cek('  dan angkanya sama, bukan 100', Number(inp.value), 100000);

inp = medan('');
U.kupasUang(inp);
cek('kupasUang pada medan kosong tetap kosong', inp.value, '');

// Bolak-balik: format -> kupas -> format harus kembali ke nilai semula.
for (const n of [1, 250, 100000, 1000000, 999999999]) {
  const teks = U.rapikanUang(n);
  const kembali = U.angkaUang(teks);
  cek(`bolak-balik ${n}`, kembali, n);
}

console.log('\n' + (gagal === 0 ? 'SEMUA COCOK' : gagal + ' GAGAL'));
process.exit(gagal === 0 ? 0 : 1);
