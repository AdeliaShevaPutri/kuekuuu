<?php
require 'config.php';
auth();
chk();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $a = $_POST['a'] ?? '';

    if ($a === 'delitem') {

        $id = (int)($_POST['id'] ?? 0);

        $r = q(
            "SELECT tanggal,mitra_id
             FROM titip WHERE id=?",
            [$id]
        )->fetch();

        if ($r) {

            q("DELETE FROM titip WHERE id=?", [$id]);

            $_SESSION['ok'] = 'Kue dihapus dari titipan.';

            $sisa = q(
                "SELECT id FROM titip
                 WHERE tanggal=? AND mitra_id=?
                 ORDER BY id LIMIT 1",
                [$r['tanggal'], $r['mitra_id']]
            )->fetch();

            if ($sisa) {
                header('Location: titip.php?edit=' . $sisa['id']);
                exit;
            }
        }
    }

    elseif ($a === 'add') {

        $mid = (int)($_POST['mitra_id'] ?? 0);
        $items = [];
        $jumlahValid = true;

        foreach (($_POST['produk_id'] ?? []) as $i => $pid) {

            $raw = trim((string)($_POST['jumlah'][$i] ?? ''));

            $j = filter_var(
                $raw,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if (
                !preg_match('/^[0-9]+$/D', $raw) ||
                $j === false ||
                (int)$pid <= 0
            ) {
                $jumlahValid = false;
                break;
            }

            $items[(int)$pid] =
                ($items[(int)$pid] ?? 0) + $j;
        }

        $w = !empty($_POST['waktu_input'])
            && preg_match(
                '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/',
                $_POST['waktu_input']
            )
            ? $_POST['waktu_input']
            : (new DateTime(
                'now',
                new DateTimeZone('Asia/Jakarta')
            ))->format('Y-m-d H:i:s');

        if (!$jumlahValid) {

            $_SESSION['err'] =
                'Jumlah kue wajib berupa angka bulat minimal 1, tanpa huruf atau simbol.';

        } elseif (!$mid || !$items) {

            $_SESSION['err'] =
                'Pilih mitra dan isi minimal satu kue.';

        } else {

            $pdo->beginTransaction();

            try {

                $err = '';
                $n = 0;

                foreach ($items as $pid => $j) {

                    $p = q(
                        "SELECT nama,harga,
                         produksi-COALESCE(
                            (SELECT SUM(jumlah)
                             FROM titip
                             WHERE produk_id=produk.id),0
                         ) sisa
                         FROM produk
                         WHERE id=?
                         FOR UPDATE",
                        [$pid]
                    )->fetch();

                    if (!$p) {
                        $err = 'Kue tidak ditemukan.';
                        break;
                    }

                    if ($j > $p['sisa']) {

                        $err =
                            "Stok {$p['nama']} tidak cukup! " .
                            "Sisa stok hanya {$p['sisa']}, " .
                            "sedangkan yang mau dititipkan $j.";

                        break;
                    }

                    q(
                        "INSERT INTO titip
                         (tanggal,mitra_id,produk_id,jumlah,harga)
                         VALUES(?,?,?,?,?)",
                        [$w, $mid, $pid, $j, $p['harga']]
                    );

                    $n++;
                }

                if ($err) {

                    $pdo->rollBack();
                    $_SESSION['err'] = $err;

                } else {

                    $pdo->commit();

                    $_SESSION['ok'] =
                        "Tercatat! $n jenis kue dititipkan.";
                }

            } catch (Throwable $x) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $_SESSION['err'] =
                    'Gagal mencatat titipan. Pastikan mitra dan kue masih ada.';
            }
        }
    }

    elseif ($a === 'hasil') {

        $rows = [];
        $bad = false;

        foreach (($_POST['terjual'] ?? []) as $tid => $tv) {

            $r = q(
                "SELECT jumlah FROM titip WHERE id=?",
                [(int)$tid]
            )->fetch();

            $raw = trim((string)$tv);

            $t = filter_var(
                $raw,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 0]]
            );

            if (
                !$r ||
                !preg_match('/^[0-9]+$/D', $raw) ||
                $t === false ||
                $t > $r['jumlah']
            ) {
                $bad = true;
                break;
            }

            $rows[] = [
                $t,
                $r['jumlah'] - $t,
                (int)$tid
            ];
        }

        if ($bad || !$rows) {

            $_SESSION['err'] =
                'Jumlah terjual harus berupa angka dan tidak boleh melebihi jumlah titip.';

        } else {

            foreach ($rows as $r) {

                q(
                    "UPDATE titip
                     SET terjual=?,retur=?
                     WHERE id=?",
                    $r
                );
            }

            $_SESSION['ok'] =
                'Hasil penjualan disimpan.';
        }
    }

    header('Location: titip.php');
    exit;
}

$ed = null;

if (isset($_GET['edit'])) {

    $r = q(
        "SELECT t.tanggal,t.mitra_id,m.nama mn
         FROM titip t
         JOIN mitra m ON m.id=t.mitra_id
         WHERE t.id=?",
        [(int)$_GET['edit']]
    )->fetch();

    if ($r) {

        $r['items'] = q(
            "SELECT t.*,p.nama pn
             FROM titip t
             JOIN produk p ON p.id=t.produk_id
             WHERE t.tanggal=? AND t.mitra_id=?
             ORDER BY t.id",
            [$r['tanggal'], $r['mitra_id']]
        )->fetchAll();

        $ed = $r;
    }
}

head('Titip Jual', 'titip');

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
.label-jumlah {
    position: relative;
}

.pesan-angka {
    display: none;
    position: absolute;
    top: 100%;
    left: 0;

    width: max-content;
    max-width: 100%;

    box-sizing: border-box;
    margin-top: 4px;
    padding: 6px 10px;

    background: #fff0f5;
    border: 1px solid #ff9fbd;
    border-radius: 9px;

    color: #e53965;
    font-size: 12px;
    font-weight: 700;
    line-height: 1.4;

    z-index: 100;

    box-shadow:
        0 3px 8px rgba(255,105,160,.12);
}

.pesan-angka.muncul {
    display: block;
}
</style>


<?php if ($ed): ?>

<section class="card">

    <h2>
        ✏️ Edit titipan ·
        <?= e($ed['mn']) ?> ·
        <?= date('d/m/Y H:i', strtotime($ed['tanggal'])) ?>
    </h2>

    <p class="sub">
        Isi jumlah <b>terjual</b> saja.
        Retur dan pendapatan dihitung otomatis.
    </p>

    <form method="post" id="fedit">

        <?= tok() ?>

        <input
            type="hidden"
            name="a"
            value="hasil"
        >

        <table class="tbl-resp tbl-edit-titip">

            <thead>
                <tr>
                    <th class="col-kue">Kue</th>
                    <th class="col-harga">Harga</th>
                    <th class="col-titip text-center">Titip</th>
                    <th class="col-terjual text-center">Terjual</th>
                    <th class="col-retur text-center">Retur</th>
                    <th class="col-pend text-right">Pendapatan</th>
                    <th class="col-aksi text-center">Aksi</th>
                </tr>
            </thead>

            <tbody>

            <?php foreach ($ed['items'] as $it):

                $isi = ($it['terjual'] + $it['retur']) > 0;

            ?>

                <tr
                    data-jml="<?= (int)$it['jumlah'] ?>"
                    data-harga="<?= (int)$it['harga'] ?>"
                >

                    <td class="td-head col-kue">
                        <b><?= e($it['pn']) ?></b>
                    </td>

                    <td class="col-harga" data-label="🏷️ Harga">
                        <span><?= rp($it['harga']) ?></span>
                    </td>

                    <td
                        class="col-titip text-center"
                        data-label="📦 Titip"
                    >
                        <span>
                            <?= (int)$it['jumlah'] ?> biji
                        </span>
                    </td>

                    <td
                        class="col-terjual text-center"
                        data-label="🛍️ Terjual"
                    >

                        <div class="label-jumlah">

                            <input
                                class="sm tj"
                                type="text"
                                inputmode="numeric"
                                pattern="[0-9]+"
                                name="terjual[<?= (int)$it['id'] ?>]"
                                required
                                autocomplete="off"
                                oninput="validasiAngka(this)"
                                value="<?= $isi ? (int)$it['terjual'] : '' ?>"
                            >

                            <span class="pesan-angka">
                                ⚠️ Hanya boleh angka 0–9!
                            </span>

                        </div>

                    </td>

                    <td
                        class="col-retur text-center"
                        data-label="↩️ Retur"
                    >
                        <span class="rt">
                            <?= $isi ? (int)$it['retur'] : '–' ?>
                        </span>
                    </td>

                    <td
                        class="col-pend text-right"
                        data-label="💰 Pendapatan"
                    >
                        <b class="pd">
                            <?= $isi
                                ? rp($it['terjual'] * $it['harga'])
                                : '–' ?>
                        </b>
                    </td>

                    <td class="col-aksi td-actions text-center">

                        <div class="act-btns">

                            <button
                                type="submit"
                                form="fdel"
                                name="id"
                                value="<?= (int)$it['id'] ?>"
                                class="btn mini btn-del-danger"
                                data-confirm="Hapus <?= e($it['pn']) ?> dari titipan ini?"
                            >
                                🗑️ Hapus Kue
                            </button>

                        </div>

                    </td>

                </tr>

            <?php endforeach; ?>

                <tr class="tot">

                    <td class="td-head" colspan="5">
                        <b>Total Pendapatan</b>
                    </td>

                    <td
                        class="col-pend text-right"
                        data-label="Estimasi Total"
                        id="tot"
                        colspan="2"
                    >
                        <b>–</b>
                    </td>

                </tr>

            </tbody>

        </table>

        <div class="row" style="margin-top:16px">

            <button type="submit">Simpan</button>

            <a class="btn ghost" href="titip.php">
                Batal
            </a>

        </div>

    </form>

    <form method="post" id="fdel">

        <?= tok() ?>

        <input type="hidden" name="a" value="delitem">

    </form>

</section>


<?php else:

$mt = q(
    "SELECT id,nama FROM mitra
     WHERE COALESCE(aktif,1)=1
     ORDER BY nama"
)->fetchAll();

$pr = q(
    "SELECT p.id,p.nama,p.harga,
     p.produksi-COALESCE(
        (SELECT SUM(jumlah)
         FROM titip
         WHERE produk_id=p.id),0
     ) sisa
     FROM produk p
     ORDER BY p.nama"
)->fetchAll();

$opt = '';

foreach ($pr as $p) {

    $opt .=
        '<option value="' . (int)$p['id'] . '"' .
        ' data-sisa="' . max(0, $p['sisa']) . '"' .
        ' data-nama="' . e($p['nama']) . '"' .
        ($p['sisa'] <= 0 ? ' disabled' : '') .
        '>' .
        e($p['nama']) .
        ' (' . rp($p['harga']) . ') – ' .
        ($p['sisa'] <= 0 ? 'habis' : 'sisa ' . $p['sisa']) .
        '</option>';
}
?>

<form method="post" class="card" id="fadd">

    <?= tok() ?>

    <input type="hidden" name="a" value="add">

    <input
        type="hidden"
        name="waktu_input"
        id="waktuInput"
    >

    <div class="row">

        <label>
            Mitra

            <select name="mitra_id" required>

                <?php foreach ($mt as $m): ?>

                    <option value="<?= (int)$m['id'] ?>">
                        <?= e($m['nama']) ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </label>

    </div>

    <div id="lines">

        <div class="line row">

            <label>
                Kue

                <select name="produk_id[]" required>
                    <?= $opt ?>
                </select>
            </label>

            <label class="label-jumlah">

                Jumlah

                <input
                    type="text"
                    name="jumlah[]"
                    inputmode="numeric"
                    pattern="[0-9]+"
                    required
                    autocomplete="off"
                    title="Jumlah hanya boleh angka"
                    oninput="validasiAngka(this)"
                >

                <span class="pesan-angka">
                    ⚠️ Hanya boleh angka 0–9!
                </span>

            </label>


            <button
                type="button"
                class="link x"
                title="Hapus baris ini"
                aria-label="Hapus baris ini"
            >
                ✕
            </button>

        </div>

    </div>

    <p id="hint" class="hint"></p>

    <div class="row">

        <button
            type="button"
            class="ghost"
            id="addline"
        >
            ➕ Tambah kue lain
        </button>

        <button type="submit">
            Catat titipan
        </button>

    </div>

</form>

<?php endif; ?>

<section class="card">

    <h2>Riwayat Titip Jual</h2>

    <?php

    $grp = [];

    foreach (
        q(
            "SELECT t.*,m.nama mn,p.nama pn
             FROM titip t
             JOIN mitra m ON m.id=t.mitra_id
             JOIN produk p ON p.id=t.produk_id
             ORDER BY t.tanggal DESC,t.mitra_id,t.id"
        ) as $t
    ) {

        $grp[
            $t['tanggal'] . '|' . $t['mitra_id']
        ][] = $t;
    }
    ?>

    <div class="desktop-only">

        <table>

            <tr>
                <th>Tanggal &amp; jam</th>
                <th>Mitra</th>
                <th>Kue</th>
                <th>Titip</th>
                <th>Terjual</th>
                <th>Retur</th>
                <th>Pendapatan</th>
                <th></th>
            </tr>

            <?php foreach ($grp as $g):

                $n = count($g);

                foreach ($g as $i => $t):

                    $isi = ($t['terjual'] + $t['retur']) > 0;

            ?>

                <tr>

                    <?php if ($i === 0): ?>

                        <td rowspan="<?= $n ?>">
                            <?= date(
                                'd/m/Y H:i',
                                strtotime($t['tanggal'])
                            ) ?>
                        </td>

                        <td rowspan="<?= $n ?>">
                            <?= e($t['mn']) ?>
                        </td>

                    <?php endif; ?>

                    <td><?= e($t['pn']) ?></td>

                    <td><?= (int)$t['jumlah'] ?></td>

                    <?php if ($isi): ?>

                        <td><?= (int)$t['terjual'] ?></td>

                        <td><?= (int)$t['retur'] ?></td>

                        <td>
                            <b>
                                <?= rp(
                                    $t['terjual'] * $t['harga']
                                ) ?>
                            </b>
                        </td>

                    <?php else: ?>

                        <td colspan="3">
                            <span class="pill">
                                belum diisi
                            </span>
                        </td>

                    <?php endif; ?>

                    <?php if ($i === 0): ?>

                        <td rowspan="<?= $n ?>">

                            <a
                                class="btn mini"
                                href="?edit=<?= (int)$t['id'] ?>"
                            >
                                ✏️ Edit
                            </a>

                        </td>

                    <?php endif; ?>

                </tr>

            <?php endforeach; endforeach; ?>

            <?php if (!$grp): ?>

                <tr>
                    <td colspan="8" class="empty">
                        Belum ada titipan.
                        Catat titipan pertama di atas.
                    </td>
                </tr>

            <?php endif; ?>

        </table>

    </div>

    <div class="mobile-only titip-list">

        <?php foreach ($grp as $g):

            $first = $g[0];
            $totSesi = 0;
            $adaIsi = false;

        ?>

            <div class="titip-card">

                <div class="tc-head">

                    <div>

                        <b class="tc-mitra">
                            🏪 <?= e($first['mn']) ?>
                        </b>

                        <span class="tc-date">
                            🗓️ <?= date(
                                'd/m/Y H:i',
                                strtotime($first['tanggal'])
                            ) ?>
                        </span>

                    </div>

                    <a
                        class="btn mini"
                        href="?edit=<?= (int)$first['id'] ?>"
                    >
                        ✏️ Edit
                    </a>

                </div>

                <div class="tc-items">

                    <?php foreach ($g as $t):

                        $isi = ($t['terjual'] + $t['retur']) > 0;

                        if ($isi) {

                            $totSesi +=
                                $t['terjual'] * $t['harga'];

                            $adaIsi = true;
                        }

                    ?>

                        <div class="tc-item">

                            <div style="
                                display:flex;
                                justify-content:space-between;
                                align-items:center;
                            ">

                                <span class="tc-kue">
                                    🧁 <?= e($t['pn']) ?>
                                </span>

                                <small>
                                    <?= rp($t['harga']) ?>
                                </small>

                            </div>

                            <div class="tc-detail">

                                Titip:
                                <b>
                                    <?= (int)$t['jumlah'] ?>
                                </b>

                                <?php if ($isi): ?>

                                    · Terjual:
                                    <b style="color:#1f7a55">
                                        <?= (int)$t['terjual'] ?>
                                    </b>

                                    · Retur:
                                    <b style="color:#a12a3d">
                                        <?= (int)$t['retur'] ?>
                                    </b>

                                <?php else: ?>

                                    ·
                                    <span
                                        class="pill"
                                        style="font-size:11px;padding:1px 8px"
                                    >
                                        belum diisi
                                    </span>

                                <?php endif; ?>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

                <div class="tc-foot">

                    <span>Total Pendapatan:</span>

                    <b>
                        <?= $adaIsi
                            ? rp($totSesi)
                            : '–' ?>
                    </b>

                </div>

            </div>

        <?php endforeach; ?>

        <?php if (!$grp): ?>

            <p class="empty">
                Belum ada titipan.
                Catat titipan pertama di atas.
            </p>

        <?php endif; ?>

    </div>

</section>

<script>
function validasiAngka(input) {

    const pesan = input.parentElement
        .querySelector('.pesan-angka');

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
</script>

<?php foot(); ?>