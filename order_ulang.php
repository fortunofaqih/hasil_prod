<?php
declare(strict_types=1);
require_once __DIR__ . '/config/functions.php';
$user = require_login(['admin', 'marketing']);

$pdo = db();
$act = $_GET['act'] ?? 'list';
$id = (int) ($_GET['id'] ?? 0);

// ---------------- Simpan Order Ulang ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'save') {
    if (!csrf_check()) {
        set_flash('Token keamanan tidak valid.', 'danger');
        redirect('order_ulang.php');
    }

    $editId = (int) post('id');
    $data = [
        'tanggal_order' => post('tanggal_order'),
        'customer'      => post('customer'),
        'item_ukuran'   => post('item_ukuran'),
        'alasan'        => post('alasan'),
        'no_mcp_so'     => strtoupper(post('no_mcp_so')),
        'no_spk_sop'    => strtoupper(post('no_spk_sop')),
        'hasil_roll'    => parse_desimal(post('hasil_roll')),
        'hasil_potong'  => parse_desimal(post('hasil_potong')),
        'afalan'        => parse_desimal(post('afalan')),
        'afalan_bahan'  => parse_desimal(post('afalan_bahan')),
        'selisih'       => parse_desimal(post('hasil_roll')) - (parse_desimal(post('hasil_potong')) + parse_desimal(post('afalan')) + parse_desimal(post('afalan_bahan'))),
        'remarks'       => post('remarks'),
    ];

    if ($data['tanggal_order'] === '' || $data['customer'] === '' || $data['item_ukuran'] === ''
        || $data['alasan'] === '' || $data['no_mcp_so'] === '' || $data['no_spk_sop'] === '') {
        set_flash('Lengkapi semua field wajib.', 'danger');
        redirect('order_ulang.php?act=form' . ($editId ? '&id=' . $editId : ''));
    }

    try {
        $pdo->beginTransaction();

        if ($editId > 0) {
            $stmt = $pdo->prepare('SELECT id FROM order_ulang WHERE id=?');
            $stmt->execute([$editId]);
            if (!$stmt->fetch()) {
                set_flash('Data Order Ulang tidak ditemukan.', 'danger');
                redirect('order_ulang.php');
            }
            $sql = 'UPDATE order_ulang SET tanggal_order=?, customer=?, item_ukuran=?, alasan=?,
                    no_mcp_so=?, no_spk_sop=?, hasil_roll=?, hasil_potong=?, afalan=?, afalan_bahan=?,
                    selisih=?, remarks=?, user_modified=?, date_modified=?
                    WHERE id=?';
            $pdo->prepare($sql)->execute([
                $data['tanggal_order'], $data['customer'], $data['item_ukuran'], $data['alasan'],
                $data['no_mcp_so'], $data['no_spk_sop'], $data['hasil_roll'], $data['hasil_potong'],
                $data['afalan'], $data['afalan_bahan'], $data['selisih'], $data['remarks'],
                user_id(), date('Y-m-d H:i:s'), $editId
            ]);
            $note = 'Edit Order Ulang: ' . $data['no_mcp_so'];
        } else {
            $stmt = $pdo->prepare('INSERT INTO order_ulang
                (tanggal_order, customer, item_ukuran, alasan, no_mcp_so, no_spk_sop,
                 hasil_roll, hasil_potong, afalan, afalan_bahan, selisih, remarks,
                 user_created, user_modified, date_created, date_modified)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())');
            $stmt->execute([
                $data['tanggal_order'], $data['customer'], $data['item_ukuran'], $data['alasan'],
                $data['no_mcp_so'], $data['no_spk_sop'], $data['hasil_roll'], $data['hasil_potong'],
                $data['afalan'], $data['afalan_bahan'], $data['selisih'], $data['remarks'],
                user_id(), user_id()
            ]);
            $editId = (int) $pdo->lastInsertId();
            $note = 'Input Order Ulang baru: ' . $data['no_mcp_so'];
        }

        $pdo->commit();
        set_flash($editId > 0 ? 'Order Ulang berhasil disimpan.' : 'Order Ulang berhasil disimpan.');
        redirect('order_ulang.php');
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        set_flash('Gagal menyimpan: ' . $ex->getMessage(), 'danger');
        redirect('order_ulang.php?act=form' . ($editId ? '&id=' . $editId : ''));
    }
}

// ---------------- Hapus Order Ulang ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'delete') {
    if (!csrf_check()) {
        set_flash('Token keamanan tidak valid.', 'danger');
        redirect('order_ulang.php');
    }
    $hapusId = (int) post('id');
    $stmt = $pdo->prepare('SELECT no_mcp_so FROM order_ulang WHERE id=?');
    $stmt->execute([$hapusId]);
    $target = $stmt->fetch();
    if (!$target) {
        set_flash('Data Order Ulang tidak ditemukan.', 'danger');
        redirect('order_ulang.php');
    }
    $pdo->prepare('DELETE FROM order_ulang WHERE id=?')->execute([$hapusId]);
    set_flash('Order Ulang ' . e($target['no_mcp_so']) . ' berhasil dihapus.');
    redirect('order_ulang.php');
}

// ---------------- Data ----------------
$rows = $pdo->prepare('SELECT o.*, u.nama AS input_by FROM order_ulang o LEFT JOIN users u ON u.id=o.user_created ORDER BY o.id DESC');
$rows->execute();
$list = $rows->fetchAll();

$edit = null;
if ($act === 'form' && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM order_ulang WHERE id=?');
    $stmt->execute([$id]);
    $edit = $stmt->fetch();
    if (!$edit) { set_flash('Data tidak ditemukan.', 'danger'); redirect('order_ulang.php'); }
}

$pageTitle = 'Input Order Ulang';
require __DIR__ . '/header.php';
?>

<?php if ($act === 'form'): ?>
<section>
  <div class="page-heading">
    <div><h1><?= $edit ? 'Koreksi Order Ulang' : 'Input Order Ulang Baru' ?></h1><div class="page-subtitle">Form Order Ulang &mdash; Marketing</div></div>
    <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>order_ulang.php">&larr; Kembali</a>
  </div>
  <?= audit_card($edit ?: null, 'Audit Data Order Ulang') ?>
  <form method="post" action=""<?= form_readonly_attr('', 'order_ulang', (int) ($edit['id'] ?? 0)) ?>>
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="action" value="save">
  <input type="hidden" name="id" value="<?= $edit ? (int)$edit['id'] : 0 ?>">

  <div class="card card-mcp">
    <div class="card-header">Data Order Ulang</div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-12 col-md-6">
          <label for="tanggal_order" class="form-label">Tanggal Order Ulang <span class="text-danger">*</span></label>
          <input type="date" class="form-control" id="tanggal_order" name="tanggal_order" required value="<?= e($edit['tanggal_order'] ?? '') ?>">
        </div>
        <div class="col-12 col-md-6">
          <label for="customer" class="form-label">Nama Customer <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="customer" name="customer" required value="<?= e($edit['customer'] ?? '') ?>">
        </div>
        <div class="col-12 col-md-6">
          <label for="item_ukuran" class="form-label">Item / Ukuran <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="item_ukuran" name="item_ukuran" required placeholder="Contoh: 0,6 mm x 1000 mm" value="<?= e($edit['item_ukuran'] ?? '') ?>">
        </div>
        <div class="col-12 col-md-6">
          <label for="alasan" class="form-label">Alasan Order Ulang <span class="text-danger">*</span></label>
          <textarea class="form-control" id="alasan" name="alasan" rows="3" required><?= e($edit['alasan'] ?? '') ?></textarea>
        </div>
        <div class="col-12 col-md-6">
          <label for="no_mcp_so" class="form-label">No. MCP / SO <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="no_mcp_so" name="no_mcp_so" required value="<?= e($edit['no_mcp_so'] ?? '') ?>">
        </div>
        <div class="col-12 col-md-6">
          <label for="no_spk_sop" class="form-label">No. SPK / SOP <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="no_spk_sop" name="no_spk_sop" required value="<?= e($edit['no_spk_sop'] ?? '') ?>">
        </div>
        <div class="col-6 col-md-3">
          <label for="hasil_roll" class="form-label">Hasil Roll (KG) <span class="text-danger">*</span></label>
          <input type="number" step="0.01" min="0" class="form-control" id="hasil_roll" name="hasil_roll" required value="<?= e(format_desimal($edit['hasil_roll'] ?? '')) ?>" onchange="hitungSelisih()">
        </div>
        <div class="col-6 col-md-3">
          <label for="hasil_potong" class="form-label">Hasil Potong (KG) <span class="text-danger">*</span></label>
          <input type="number" step="0.01" min="0" class="form-control" id="hasil_potong" name="hasil_potong" required value="<?= e(format_desimal($edit['hasil_potong'] ?? '')) ?>" onchange="hitungSelisih()">
        </div>
        <div class="col-6 col-md-3">
          <label for="afalan" class="form-label">Afalan (KG) <span class="text-danger">*</span></label>
          <input type="number" step="0.01" min="0" class="form-control" id="afalan" name="afalan" required value="<?= e(format_desimal($edit['afalan'] ?? '')) ?>" onchange="hitungSelisih()">
        </div>
        <div class="col-6 col-md-3">
          <label for="afalan_bahan" class="form-label">Afalan Bahan (KG) <span class="text-danger">*</span></label>
          <input type="number" step="0.01" min="0" class="form-control" id="afalan_bahan" name="afalan_bahan" required value="<?= e(format_desimal($edit['afalan_bahan'] ?? '')) ?>" onchange="hitungSelisih()">
        </div>
        <div class="col-6 col-md-3">
          <label for="selisih" class="form-label">Selisih (KG)</label>
          <input type="number" step="0.01" class="form-control" id="selisih" name="selisih" readonly value="<?= e(format_desimal($edit['selisih'] ?? '')) ?>">
        </div>
        <div class="col-12 col-md-6">
          <label for="remarks" class="form-label">Remarks</label>
          <textarea class="form-control" id="remarks" name="remarks" rows="2"><?= e($edit['remarks'] ?? '') ?></textarea>
        </div>
      </div>
    </div>
  </div>
  <button type="submit" class="btn btn-primary"><?= $edit ? 'Update Data' : 'Simpan Order Ulang' ?></button>
  </form>
</section>
<script>
function hitungSelisih() {
  const toFloat = (id) => {
    const v = document.getElementById(id).value.replace(',', '.');
    return parseFloat(v) || 0;
  };
  const roll = toFloat('hasil_roll');
  const potong = toFloat('hasil_potong');
  const afalan = toFloat('afalan');
  const afalanBahan = toFloat('afalan_bahan');
  const selisih = roll - (potong + afalan + afalanBahan);
  document.getElementById('selisih').value = selisih.toFixed(2).replace('.', ',');
}
</script>
<?php else: ?>
<section>
  <div class="page-heading">
    <div><h1>Data Order Ulang</h1><div class="page-subtitle">Daftar Order Ulang yang sudah dibuat</div></div>
    <a class="btn btn-primary" href="<?= BASE_URL ?>order_ulang.php?act=form">+ Input Order Ulang</a>
  </div>
  <div class="card card-mcp">
    <div class="card-body p-0">
      <?php if (!$list): ?>
        <div class="empty-state">Belum ada data Order Ulang.</div>
      <?php else: ?>
        <div class="table-responsive-mcp">
          <table class="table table-mcp mb-0">
            <thead>
              <tr>
                <th>Tgl Order</th><th>Customer</th><th>Item / Ukuran</th><th>No. MCP/SO</th><th>No. SPK/SOP</th>
                <th>Roll (KG)</th><th>Potong (KG)</th><th>Afalan (KG)</th><th>Afalan Bahan (KG)</th>
                <th>Selisih (KG)</th><th>Remarks</th><th>User</th><th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($list as $row): ?>
                <tr>
                  <td><?= e(format_tanggal($row['tanggal_order'])) ?></td>
                  <td><?= e($row['customer']) ?></td>
                  <td><?= e($row['item_ukuran']) ?></td>
                  <td><?= e($row['no_mcp_so']) ?></td>
                  <td><?= e($row['no_spk_sop']) ?></td>
                  <td><?= e(format_desimal($row['hasil_roll'])) ?></td>
                  <td><?= e(format_desimal($row['hasil_potong'])) ?></td>
                  <td><?= e(format_desimal($row['afalan'])) ?></td>
                  <td><?= e(format_desimal($row['afalan_bahan'])) ?></td>
                  <td><?= e(format_desimal($row['selisih'])) ?></td>
                  <td><?= e($row['remarks'] ?? '-') ?></td>
                  <td><?= e(user_nama($row['user_created'])) ?></td>
                  <td class="action-col">
                    <a class="btn btn-sm btn-outline-secondary" href="<?= BASE_URL ?>order_ulang.php?act=form&id=<?= (int)$row['id'] ?>">Edit</a>
                    <form method="post" action="" class="d-inline">
                      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger"
                              data-confirm="Hapus Order Ulang <?= e($row['no_mcp_so']) ?>?">Delete</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/footer.php'; ?>
