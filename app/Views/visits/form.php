<?= $this->setData(['title' => $visit ? 'Ubah Kunjungan' : 'Input Kunjungan'])->extend('layout') ?>
<?= $this->section('content') ?>
<?php $v = static fn (string $k) => esc((string) old($k, $visit[$k] ?? ''), 'attr'); ?>
<div class="row g-3">
  <div class="col-lg-7"><div class="card"><div class="card-header"><?= $visit ? 'Ubah data' : 'Per orang' ?></div><div class="card-body">
    <form method="post" action="<?= site_url($visit ? "visits/{$visit['id']}" : 'visits') ?>">
      <?= csrf_field() ?>
      <div class="row g-3">
        <div class="col-md-5"><label class="form-label" for="member_code">Kode anggota (opsional)</label><input class="form-control" id="member_code" name="member_code" value="<?= $v('member_code') ?>" autofocus data-url="<?= site_url('visits/lookup') ?>"><div class="form-text" id="lookup"></div></div>
        <div class="col-md-7"><label class="form-label" for="name">Nama</label><input class="form-control" id="name" name="name" value="<?= $v('name') ?>"></div>
        <div class="col-md-5"><label class="form-label" for="visitor_type">Jenis pengunjung</label><input class="form-control" id="visitor_type" name="visitor_type" list="types" value="<?= $v('visitor_type') ?>"><datalist id="types"><option>Mahasiswa</option><option>Dosen</option><option>Siswa</option><option>Guru</option><option>Staf</option><option>Umum</option></datalist></div>
        <div class="col-md-3"><label class="form-label" for="gender">Jenis kelamin</label><select class="form-select" id="gender" name="gender"><option value="">—</option><option value="L" <?= $v('gender') === 'L' ? 'selected' : '' ?>>Laki-laki</option><option value="P" <?= $v('gender') === 'P' ? 'selected' : '' ?>>Perempuan</option></select></div>
        <div class="col-md-4"><label class="form-label" for="institution">Instansi/Prodi</label><input class="form-control" id="institution" name="institution" value="<?= $v('institution') ?>"></div>
        <div class="col-md-6"><label class="form-label" for="study_program">Program studi</label><input class="form-control" id="study_program" name="study_program" value="<?= $v('study_program') ?>"></div>
        <div class="col-md-3"><label class="form-label" for="semester">Semester</label><input type="number" min="1" max="30" class="form-control" id="semester" name="semester" value="<?= $v('semester') ?>"></div>
        <div class="col-md-3"><label class="form-label" for="class_name">Kelas</label><input class="form-control" id="class_name" name="class_name" value="<?= $v('class_name') ?>"></div>
        <div class="col-md-7"><label class="form-label" for="purpose">Keperluan</label><input class="form-control" id="purpose" name="purpose" value="<?= $v('purpose') ?>"></div>
        <div class="col-md-5"><label class="form-label" for="visited_at">Waktu (kosong = sekarang)</label><input type="datetime-local" class="form-control" id="visited_at" name="visited_at" value="<?= esc(str_replace(' ', 'T', substr((string) old('visited_at', $visit['visited_at'] ?? ''), 0, 16)), 'attr') ?>"></div>
      </div>
      <button class="btn btn-primary mt-3"><i class="bi bi-check-lg"></i> Simpan</button>
      <a class="btn btn-outline-secondary mt-3" href="<?= site_url('visits') ?>">Kembali</a>
    </form>
  </div></div></div>
  <?php if (! $visit): ?>
  <div class="col-lg-5"><div class="card"><div class="card-header">Cepat per kode anggota</div><div class="card-body">
    <form method="post" action="<?= site_url('visits/batch') ?>">
      <?= csrf_field() ?>
      <label class="form-label" for="codes">Pindai/ketik kode, satu per baris</label>
      <textarea class="form-control mb-3 font-monospace" id="codes" name="codes" rows="6" placeholder="AGT0001&#10;AGT0002" required></textarea>
      <label class="form-label" for="purpose2">Keperluan (opsional)</label><input class="form-control mb-3" id="purpose2" name="purpose">
      <button class="btn btn-accent"><i class="bi bi-upc-scan"></i> Catat kunjungan sekarang</button>
    </form>
  </div></div></div>
  <?php endif ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.getElementById('member_code').addEventListener('change', async (e) => {
  const info = document.getElementById('lookup'), code = e.target.value.trim();
  info.textContent = '';
  if (!code) return;
  const res = await fetch(e.target.dataset.url + '?code=' + encodeURIComponent(code), { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
  const { member: m } = await res.json();
  if (!m) { info.textContent = 'Kode tidak terdaftar sebagai anggota.'; return; }
  for (const [id, key] of [['name', 'name'], ['visitor_type', 'type'], ['gender', 'gender'], ['institution', 'institution'], ['study_program', 'study_program'], ['semester', 'semester'], ['class_name', 'class_name']]) document.getElementById(id).value = m[key] || '';
  info.textContent = 'Anggota ditemukan.';
});
</script>
<?= $this->endSection() ?>
