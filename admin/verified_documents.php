<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/layout.php';
$u = checkRole(['ADMIN']); $db = db(); $arr = pgArr(adminKosanIds());

$s = $db->prepare("SELECT u.id_user,u.nama_lengkap,u.email,r.nomor_kamar,k.nama_kos,
        COUNT(d.id_document) AS doc_count,MAX(d.uploaded_at) AS last_upload
    FROM users u
    JOIN rooms r ON r.id_room=u.id_room
    JOIN kosan k ON k.id_kosan=r.id_kosan
    JOIN user_documents d ON d.id_user=u.id_user AND d.status='APPROVED'
    WHERE r.id_kosan=ANY(CAST(? AS int[]))
    GROUP BY u.id_user,u.nama_lengkap,u.email,r.nomor_kamar,k.nama_kos
    ORDER BY k.nama_kos,r.nomor_kamar");
$s->execute([$arr]); $tenants = $s->fetchAll();
$ds = $db->prepare("SELECT * FROM user_documents WHERE id_user=? AND status='APPROVED' ORDER BY id_document");

app_start('ADMIN', 'docs', 'Berkas Terverifikasi', 'Berkas identitas penghuni yang telah disetujui. Dapat dilihat dan diunduh.');
?>

<style>
  .vd-card { padding: 1.65rem; border-radius: 18px; margin-bottom: 1.25rem; }
  .vd-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; flex-wrap: wrap; padding-bottom: 1rem; border-bottom: 1px solid var(--line); }
  .vd-name { font-size: 1.15rem; font-weight: 800; color: var(--ink); }
  .vd-meta { font-size: .88rem; color: var(--muted); margin-top: .25rem; }

  .vd-docs-lbl { font-size: .84rem; font-weight: 700; color: var(--muted); margin: 1.15rem 0 .65rem; }
  .vd-docs { display: flex; flex-wrap: wrap; gap: 1rem; }
  .vd-doc-item { display: flex; flex-direction: column; width: 200px; background: #faf9f6; border: 1.5px solid var(--line); border-radius: 14px; overflow: hidden; }
  .vd-doc-media { height: 120px; background: #eef2f0; display: flex; align-items: center; justify-content: center; overflow: hidden; }
  .vd-doc-media img { width: 100%; height: 100%; object-fit: cover; display: block; }
  .vd-pdf-badge { display: flex; flex-direction: column; align-items: center; gap: .3rem; color: var(--teal-d); font-weight: 700; font-size: .82rem; }
  .vd-doc-foot { padding: .65rem .8rem; background: var(--card); border-top: 1px solid var(--line); }
  .vd-doc-title { display: block; font-size: .86rem; font-weight: 700; color: var(--ink); }
  .vd-doc-date { display: block; font-size: .74rem; color: var(--muted); margin-top: .1rem; }
  .vd-doc-actions { display: flex; gap: .4rem; margin-top: .55rem; }
  .vd-doc-actions .btn { flex: 1; text-align: center; }

  :root[data-theme=dark] .vd-doc-item { background: var(--surface-2); }
  :root[data-theme=dark] .vd-doc-media { background: var(--surface-3); }

  @media (max-width: 520px) {
    .vd-docs { display: grid; grid-template-columns: 1fr 1fr; }
    .vd-doc-item { width: auto; }
  }
</style>

<div class="vd-tabs">
  <a href="<?= e(url('admin/verify_user.php')) ?>">Menunggu Verifikasi</a>
  <a href="<?= e(url('admin/verified_documents.php')) ?>" class="active">Berkas Terverifikasi</a>
</div>

<?php if (!$tenants): ?>
  <div class="card" style="text-align:center; padding: 2.5rem 1rem; border-radius:18px;">
    <div style="font-weight:700; font-size:1.05rem; margin-bottom:.25rem">Belum ada berkas terverifikasi</div>
    <div class="muted small">Berkas yang telah Anda setujui akan tampil di sini.</div>
  </div>
<?php else: ?>
  <?php foreach ($tenants as $t): $ds->execute([$t['id_user']]); $docs = $ds->fetchAll(); ?>
    <div class="card vd-card">
      <div class="vd-top">
        <div>
          <div class="vd-name"><?= e($t['nama_lengkap']) ?></div>
          <div class="vd-meta"><?= e($t['email']) ?> · <b><?= e($t['nama_kos']) ?></b> · Kamar <b><?= e($t['nomor_kamar']) ?></b></div>
        </div>
        <div style="text-align:right">
          <?= badge($t['doc_count'] . ' berkas disetujui', 'teal') ?>
          <div class="muted small" style="margin-top:.35rem">Terakhir diunggah <?= e(tgl($t['last_upload'])) ?></div>
        </div>
      </div>

      <div class="vd-docs-lbl">Dokumen identitas terverifikasi</div>
      <div class="vd-docs">
        <?php foreach ($docs as $d): $view = url('file.php?t=doc&id=' . $d['id_document']); $dl = $view . '&download=1'; ?>
          <div class="vd-doc-item">
            <a href="<?= e($view) ?>" target="_blank" class="vd-doc-media" title="Buka berkas di tab baru">
              <?php if (isImage($d['file_path'])): ?>
                <img src="<?= e($view) ?>" alt="<?= e(DOC_LABEL[$d['document_type']]) ?>">
              <?php else: ?>
                <div class="vd-pdf-badge">
                  <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                  </svg>
                  <span>Dokumen PDF</span>
                </div>
              <?php endif; ?>
            </a>
            <div class="vd-doc-foot">
              <span class="vd-doc-title"><?= e(DOC_LABEL[$d['document_type']]) ?></span>
              <span class="vd-doc-date">Diunggah <?= e(tgl($d['uploaded_at'])) ?></span>
              <div class="vd-doc-actions">
                <a class="btn btn-outline btn-sm" href="<?= e($view) ?>" target="_blank">Lihat</a>
                <a class="btn btn-outline btn-sm" href="<?= e($dl) ?>">Unduh</a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<?php app_end();
