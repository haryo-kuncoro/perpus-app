<?= $this->setData(['title' => 'Live Monitor'])->extend('layout') ?>
<?= $this->section('content') ?>
<div id="live" class="live" data-feed="<?= site_url('live/feed') ?>" data-poll="<?= $pollMs ?>" data-show="<?= $showMs ?>">
  <div class="live-bar">
    <span class="live-dot" id="live-dot" aria-hidden="true"></span>
    <span class="fw-semibold" id="live-state">Menyambung…</span>
    <span class="small text-body-secondary" id="live-queue"></span>
    <span class="ms-auto live-clock" id="live-clock" aria-hidden="true"></span>
    <button class="btn btn-sm btn-outline-primary" id="live-full" type="button"><i class="bi bi-arrows-fullscreen"></i> <span class="d-none d-sm-inline">Layar penuh</span></button>
  </div>

  <div class="live-grid">
    <section class="card live-stage" aria-live="polite" aria-label="Check-in terbaru">
      <div class="card-body" id="live-stage"></div>
    </section>
    <aside class="card live-history">
      <div class="card-header py-2">Check-in terakhir</div>
      <ul class="list-group list-group-flush" id="live-history"></ul>
    </aside>
  </div>
</div>
<script src="<?= base_url('assets/js/live.js') ?>?v=1"></script>
<?= $this->endSection() ?>
