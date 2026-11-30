<?php
require 'config.php';
auth();
chk();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $a = $_POST['a'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($a === 'del_mitra_only') {

        q("UPDATE mitra SET aktif=0 WHERE id=?", [$id]);

        $_SESSION['ok'] =
            'Mitra berhasil dihapus dari daftar aktif. Riwayat transaksi tetap aman tersimpan.';

    }

    elseif ($a === 'del_all' || $a === 'del') {

        q("DELETE FROM mitra WHERE id=?", [$id]);

        $_SESSION['ok'] =
            'Mitra beserta seluruh data transaksinya telah dihapus permanen.';

    }

    elseif ($a === 'restore') {

        q("UPDATE mitra SET aktif=1 WHERE id=?", [$id]);

        $_SESSION['ok'] =
            'Mitra berhasil diaktifkan kembali.';

    }

    else {

        $nama = trim($_POST['nama'] ?? '');
        $lokasi = trim($_POST['lokasi'] ?? '');
        $kontak = trim($_POST['kontak'] ?? '');

        if ($nama === '' || $lokasi === '' || $kontak === '') {

            $_SESSION['err'] =
                'Gagal menyimpan! Nama pedagang, lokasi, dan kontak wajib diisi semuanya.';

        }

        elseif (!preg_match('/^[0-9]+$/D', $kontak)) {

            $_SESSION['err'] =
                'Gagal menyimpan! Nomor kontak hanya boleh berisi angka 0–9.';

        }

        else {

            $d = [
                $nama,
                $lokasi,
                $kontak
            ];

            if ($id > 0) {

                q(
                    "UPDATE mitra
                     SET nama=?, lokasi=?, kontak=?
                     WHERE id=?",
                    [...$d, $id]
                );

                $_SESSION['ok'] =
                    'Data mitra berhasil diperbarui.';

            }

            else {

                q(
                    "INSERT INTO mitra
                     (nama,lokasi,kontak,aktif)
                     VALUES(?,?,?,1)",
                    $d
                );

                $_SESSION['ok'] =
                    'Mitra baru berhasil ditambahkan.';
            }
        }
    }

    header('Location: mitra.php');
    exit;
}

$ed = isset($_GET['edit'])
    ? q(
        "SELECT * FROM mitra WHERE id=?",
        [(int)$_GET['edit']]
      )->fetch()
    : null;

$aktif = q(
    "SELECT m.*,
    (SELECT COUNT(*)
     FROM titip
     WHERE mitra_id=m.id) jml_titip
     FROM mitra m
     WHERE COALESCE(m.aktif,1)=1
     ORDER BY m.nama"
)->fetchAll();

$nonaktif = q(
    "SELECT m.*,
    (SELECT COUNT(*)
     FROM titip
     WHERE mitra_id=m.id) jml_titip
     FROM mitra m
     WHERE m.aktif=0
     ORDER BY m.nama"
)->fetchAll();


head('Mitra', 'mitra');

foreach (['err', 'ok'] as $k) {

    if (!empty($_SESSION[$k])) {

        echo '<p class="' . $k . '">' .
             e($_SESSION[$k]) .
             '</p>';

        unset($_SESSION[$k]);
    }
}
?>

<style>
.label-kontak {
    position: relative;
}

.pesan-kontak {
    display: none;
    position: absolute;

    top: 100%;
    left: 0;

    width: max-content;
    max-width: 100%;

    margin-top: 5px;
    padding: 7px 12px;

    background: #fff0f5;
    color: #e53965;

    border: 1px solid #ff9fbd;
    border-radius: 10px;

    font-size: 12px;
    font-weight: 700;
    line-height: 1.5;

    box-sizing: border-box;
    z-index: 100;

    box-shadow:
        0 3px 8px rgba(255,105,160,.12);
}

.pesan-kontak.muncul {
    display: block;
}
</style>

<form
    method="post"
    class="card row"
    id="formMitra"
>

    <?= tok() ?>

    <input
        type="hidden"
        name="id"
        value="<?= (int)($ed['id'] ?? 0) ?>"
    >

    <label>

        Nama pedagang/warung

        <input
            type="text"
            name="nama"
            id="nama"
            required
            value="<?= e($ed['nama'] ?? '') ?>"
        >

    </label>

    <label>

        Lokasi

        <input
            type="text"
            name="lokasi"
            id="lokasi"
            required
            value="<?= e($ed['lokasi'] ?? '') ?>"
        >

    </label>

    <label class="label-kontak">

        Kontak

        <input
            type="text"
            name="kontak"
            id="kontak"
            required
            inputmode="numeric"
            pattern="[0-9]+"
            maxlength="20"
            autocomplete="off"
            title="Kontak hanya boleh angka"
            oninput="validasiKontak(this)"
            value="<?= e($ed['kontak'] ?? '') ?>"
        >

        <span class="pesan-kontak">
            ⚠️ Hanya boleh angka 0–9!
        </span>

    </label>

    <div class="form-actions">

        <button type="submit">

            <?= $ed
                ? 'Simpan perubahan'
                : 'Tambah mitra' ?>

        </button>

        <?php if ($ed): ?>

            <a
                class="btn ghost"
                href="mitra.php"
            >
                Batal
            </a>

        <?php endif; ?>

    </div>

</form>

<script>

function validasiKontak(input) {

    const pesan = input.parentElement
        .querySelector('.pesan-kontak');

    if (/[^0-9]/.test(input.value)) {

        input.value = input.value.replace(/[^0-9]/g, '');

        if (pesan) {

            pesan.classList.add('muncul');

            clearTimeout(input.timerPesan);

            input.timerPesan = setTimeout(function() {

                pesan.classList.remove('muncul');

            }, 3000);
        }
    }
}

document.getElementById('formMitra')
.addEventListener('submit', function(event) {

    const nama = document.getElementById('nama');
    const lokasi = document.getElementById('lokasi');
    const kontak = document.getElementById('kontak');

    nama.value = nama.value.trim();
    lokasi.value = lokasi.value.trim();
    kontak.value = kontak.value.trim();

    if (nama.value === '') {

        event.preventDefault();

        alert('Nama pedagang/warung wajib diisi!');

        nama.focus();
        return;
    }

    if (lokasi.value === '') {

        event.preventDefault();

        alert('Lokasi wajib diisi!');

        lokasi.focus();
        return;
    }

    if (kontak.value === '') {

        event.preventDefault();

        alert('Kontak wajib diisi!');

        kontak.focus();
        return;
    }

    if (!/^[0-9]+$/.test(kontak.value)) {

        event.preventDefault();

        alert('Kontak hanya boleh berisi angka 0–9!');

        kontak.focus();
        return;
    }

});
</script>

<section class="card">

    <h2>Daftar Mitra Aktif</h2>

    <table class="tbl-resp tbl-mitra">

        <thead>

            <tr>
                <th class="col-nama">
                    Mitra / Warung
                </th>

                <th class="col-lokasi">
                    Lokasi
                </th>

                <th class="col-kontak">
                    Kontak
                </th>

                <th class="col-transaksi text-center desktop-only">
                    Transaksi
                </th>

                <th class="col-aksi text-center">
                    Aksi
                </th>
            </tr>

        </thead>

        <tbody>

        <?php foreach ($aktif as $m): ?>

            <tr>

                <td class="td-head col-nama">

                    <b>
                        <?= e($m['nama']) ?>
                    </b>

                    <span class="pill mobile-only">
                        <?= (int)$m['jml_titip'] ?>
                        transaksi
                    </span>

                </td>

                <td
                    class="col-lokasi"
                    data-label="📍 Lokasi"
                >

                    <span>
                        <?= e($m['lokasi']) ?: '–' ?>
                    </span>

                </td>

                <td
                    class="col-kontak"
                    data-label="📞 Kontak"
                >

                    <span>
                        <?= e($m['kontak']) ?: '–' ?>
                    </span>

                </td>

                <td
                    class="col-transaksi text-center desktop-only"
                    data-label="📦 Transaksi"
                >

                    <span class="pill pill-transaksi">
                        <?= (int)$m['jml_titip'] ?>
                        transaksi
                    </span>

                </td>

                <td class="col-aksi td-actions text-center">

                    <div class="act-btns">

                        <a
                            class="btn mini ghost"
                            href="?edit=<?= (int)$m['id'] ?>"
                        >
                            ✏️ Ubah
                        </a>

                        <button
                            type="button"
                            class="btn mini btn-del-danger btn-del-mitra"
                            data-id="<?= (int)$m['id'] ?>"
                            data-nama="<?= e($m['nama']) ?>"
                            data-transaksi="<?= (int)$m['jml_titip'] ?>"
                        >
                            🗑️ Hapus
                        </button>

                    </div>

                </td>

            </tr>

        <?php endforeach; ?>


        <?php if (!$aktif): ?>

            <tr>
                <td colspan="5" class="empty">
                    Belum ada mitra aktif.
                    Tambahkan mitra di atas.
                </td>
            </tr>

        <?php endif; ?>

        </tbody>

    </table>

</section>

<?php if ($nonaktif): ?>

<details class="card" style="margin-top:20px">

    <summary style="
        cursor:pointer;
        font-weight:700;
        color:var(--pink);
    ">

        📁 Mitra Nonaktif / Terhapus dari Daftar

        (<?= count($nonaktif) ?>)

    </summary>

    <p class="sub" style="margin-top:10px">

        Mitra berikut sudah dihapus dari daftar aktif,
        namun data transaksinya masih tersimpan
        di laporan dan dashboard.

    </p>


    <table class="tbl-resp tbl-mitra">

        <thead>

            <tr>
                <th class="col-nama">Mitra / Warung</th>
                <th class="col-lokasi">Lokasi</th>
                <th class="col-kontak">Kontak</th>

                <th class="col-transaksi text-center desktop-only">
                    Transaksi
                </th>

                <th class="col-aksi text-center">
                    Aksi
                </th>
            </tr>

        </thead>

        <tbody>

        <?php foreach ($nonaktif as $m): ?>

            <tr>

                <td class="td-head col-nama">

                    <b>
                        <?= e($m['nama']) ?>
                    </b>

                    <span class="pill mobile-only">
                        <?= (int)$m['jml_titip'] ?>
                        transaksi
                    </span>

                </td>


                <td
                    class="col-lokasi"
                    data-label="📍 Lokasi"
                >
                    <span>
                        <?= e($m['lokasi']) ?: '–' ?>
                    </span>
                </td>


                <td
                    class="col-kontak"
                    data-label="📞 Kontak"
                >
                    <span>
                        <?= e($m['kontak']) ?: '–' ?>
                    </span>
                </td>


                <td
                    class="col-transaksi text-center desktop-only"
                    data-label="📦 Transaksi"
                >
                    <span class="pill pill-transaksi">
                        <?= (int)$m['jml_titip'] ?>
                        transaksi
                    </span>
                </td>


                <td class="col-aksi td-actions text-center">

                    <div class="act-btns">

                        <form
                            method="post"
                            style="display:inline-flex;margin:0"
                        >

                            <?= tok() ?>

                            <input
                                type="hidden"
                                name="a"
                                value="restore"
                            >

                            <input
                                type="hidden"
                                name="id"
                                value="<?= (int)$m['id'] ?>"
                            >

                            <button class="btn mini ghost">
                                🔄 Pulihkan
                            </button>

                        </form>


                        <button
                            type="button"
                            class="btn mini btn-del-danger btn-del-mitra"
                            data-id="<?= (int)$m['id'] ?>"
                            data-nama="<?= e($m['nama']) ?>"
                            data-transaksi="<?= (int)$m['jml_titip'] ?>"
                        >
                            🗑️ Hapus Permanen
                        </button>

                    </div>

                </td>

            </tr>

        <?php endforeach; ?>

        </tbody>

    </table>

</details>

<?php endif; ?>

<dialog id="modalHapus" class="del-modal">

    <form method="post" id="formHapus">

        <?= tok() ?>

        <input
            type="hidden"
            name="id"
            id="delId"
            value=""
        >

        <input
            type="hidden"
            name="a"
            id="delAction"
            value=""
        >


        <div class="modal-head">

            <span
                class="mascot"
                style="font-size:28px"
            >
                🧁
            </span>

            <h2>Hapus Mitra</h2>

        </div>


        <p class="del-desc">

            Mitra:
            <b id="delNama"></b>

            <br>

            <span id="delInfoTransaksi"></span>

        </p>


        <div class="del-options">

            <button
                type="submit"
                class="opt-btn opt-safe"
                id="optSafe"
                onclick="document.getElementById('delAction').value='del_mitra_only'"
            >

                <div class="opt-title">

                    <span>
                        🏪 Hapus Mitranya Saja
                    </span>

                    <span class="badge">
                        Aman
                    </span>

                </div>

                <div class="opt-sub">

                    Mitra dihapus dari daftar aktif.

                    <b>
                        Semua data riwayat transaksi
                        dan laporan penjualan
                        tetap tersimpan aman.
                    </b>

                </div>

            </button>

            <button
                type="submit"
                class="opt-btn opt-danger"
                id="optDanger"
                onclick="document.getElementById('delAction').value='del_all'"
            >

                <div class="opt-title">

                    <span>
                        🗑️ Hapus Bersama Semua Datanya
                    </span>

                </div>

                <div
                    class="opt-sub"
                    id="optDangerSub"
                >

                    Mitra dan

                    <b>
                        seluruh data transaksi titip-jual
                        miliknya akan dihapus permanen
                    </b>

                    dari database.

                </div>

            </button>

        </div>


        <div class="modal-foot">

            <button
                type="button"
                class="btn ghost"
                onclick="document.getElementById('modalHapus').close()"
            >
                Batal
            </button>

        </div>

    </form>

</dialog>

<?php foot(); ?>