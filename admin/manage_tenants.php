<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/layout.php';
$u = checkRole(['ADMIN']); $db = db(); $arr = pgArr(adminKosanIds());

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $id = (int)($_POST['id_user'] ?? 0); $act = $_POST['action'] ?? '';
    $s = $db->prepare("SELECT u.*,r.id_room AS rid FROM users u JOIN rooms r ON r.id_room=u.id_room WHERE u.id_user=? AND u.user_status='TENANT' AND r.id_kosan=ANY(CAST(? AS int[]))");
    $s->execute([$id, $arr]); $t = $s->fetch();
    if (!$t) flash('error', 'Penghuni tidak ditemukan.');
    elseif ($act === 'reset') {
        $new = (string)($_POST['new_password'] ?? '');
        if (strlen($new) < 6) flash('error', 'Password minimal 6 karakter.');
        else {
            $db->prepare('UPDATE users SET password_hash=? WHERE id_user=?')->execute([password_hash($new, PASSWORD_BCRYPT), $id]);
            flash('success', 'Password ' . $t['nama_lengkap'] . ' berhasil diperbarui.');
        }
    } elseif ($act === 'checkout') {                // lepas kamar dan kembalikan akun ke calon penghuni
        $db->beginTransaction();
        $db->prepare("UPDATE users SET user_status='GUEST',id_room=NULL WHERE id_user=?")->execute([$id]);
        $db->prepare("UPDATE rooms SET status_kamar='AVAILABLE', hold_expires_at=NULL, hold_reminder_sent_at=NULL WHERE id_room=?")->execute([$t['rid']]);
        $db->commit();
        flash('success', $t['nama_lengkap'] . ' telah checkout. Akun dapat memesan kamar kembali dan riwayat tetap tersimpan.');
    }
    redirect('admin/manage_tenants.php');
}
$s = $db->prepare("SELECT u.id_user,u.nama_lengkap,u.email,r.nomor_kamar,k.nama_kos,
    (SELECT MAX(due_date) FROM payments p WHERE p.id_user=u.id_user AND p.payment_status='PAID') AS last_paid
    FROM users u JOIN rooms r ON r.id_room=u.id_room JOIN kosan k ON k.id_kosan=r.id_kosan
    WHERE u.user_status='TENANT' AND r.id_kosan=ANY(CAST(? AS int[])) ORDER BY k.nama_kos,r.nomor_kamar");
$s->execute([$arr]); $rows = $s->fetchAll();

app_start('ADMIN', 'tenants', 'Data Penghuni', 'Penghuni aktif pada kosan yang Anda kelola.'); ?>
<div class="card"><div class="table-wrap"><table class="table"><thead><tr><th>Nama</th><th>Email</th><th>Kosan / Kamar</th><th>Periode lunas terakhir</th><th>Aksi</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><b><?= e($r['nama_lengkap']) ?></b></td><td><?= e($r['email']) ?></td><td><?= e($r['nama_kos']) ?> · <?= e($r['nomor_kamar']) ?></td><td><?= $r['last_paid'] ? e(bulanTahun($r['last_paid'])) : '-' ?></td>
  <td class="actions">
   <button type="button" class="btn btn-outline btn-sm" data-pw-reset data-id="<?= $r['id_user'] ?>" data-name="<?= e($r['nama_lengkap']) ?>">Reset password</button>
   <form method="post" class="inline" data-confirm="Checkout <?= e($r['nama_lengkap']) ?>? Kamar dikosongkan dan akun kembali menjadi calon penghuni agar dapat memesan kamar lagi."><?= csrf_field() ?><input type="hidden" name="action" value="checkout"><input type="hidden" name="id_user" value="<?= $r['id_user'] ?>"><button class="btn btn-red btn-sm">Checkout</button></form></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="5" class="muted">Belum ada penghuni aktif.</td></tr><?php endif; ?></tbody></table></div></div>

<div class="modal" id="pwModal" style="display:none">
  <div class="modal-box" style="text-align:left">
    <h3 style="margin:0 0 .35rem;text-align:center">Reset password</h3>
    <p class="muted" style="margin:0 0 1rem;text-align:center;font-size:.92rem">Masukkan password baru untuk <b id="pwName"></b>.</p>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="reset">
      <input type="hidden" name="id_user" id="pwId" value="">
      <label class="field">Password baru
        <input type="password" name="new_password" id="pwInput" placeholder="Minimal 6 karakter" minlength="6" required autocomplete="new-password">
      </label>
      <div class="actions" style="justify-content:center;margin-top:1rem">
        <button class="btn" type="submit">Update password</button>
        <button class="btn btn-outline" type="button" data-pw-close>Batal</button>
      </div>
    </form>
  </div>
</div>
<script>
(function () {
  var modal = document.getElementById('pwModal');
  var idInput = document.getElementById('pwId');
  var nameEl = document.getElementById('pwName');
  var pwInput = document.getElementById('pwInput');
  function close() { modal.style.display = 'none'; pwInput.value = ''; }
  document.querySelectorAll('[data-pw-reset]').forEach(function (b) {
    b.addEventListener('click', function () {
      idInput.value = b.getAttribute('data-id');
      nameEl.textContent = b.getAttribute('data-name');
      pwInput.value = '';
      modal.style.display = 'flex';
      pwInput.focus();
    });
  });
  modal.querySelector('[data-pw-close]').addEventListener('click', close);
  modal.addEventListener('click', function (e) { if (e.target === modal) close(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
})();
</script>
<?php app_end();
