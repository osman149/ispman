<div class="page-head">
  <h1><?= e(__('ai.assistant')) ?></h1>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?= e(url('/ai')) ?>"><i class="bi bi-grid me-1"></i><?= e(__('ai.title')) ?></a>
    <a class="btn btn-primary" href="<?= e(url('/ai/assistant')) ?>"><i class="bi bi-plus-lg me-1"></i><?= e(__('ai.new_chat')) ?></a>
  </div>
</div>
<p class="text-muted"><?= e(__('ai.assistant_desc2')) ?></p>

<div class="row g-3">
  <div class="col-lg-3">
    <div class="card">
      <div class="card-header"><?= e(__('ai.conversations')) ?></div>
      <div class="list-group list-group-flush">
        <?php if ($conversations): ?>
          <?php foreach ($conversations as $c): ?>
            <div class="list-group-item d-flex justify-content-between align-items-center gap-2<?= $conversation && (int) $conversation['id'] === (int) $c['id'] ? ' active' : '' ?>">
              <a class="text-decoration-none text-reset flex-grow-1 text-truncate small" href="<?= e(url('/ai/assistant?c=' . (int) $c['id'])) ?>" title="<?= e($c['title']) ?>">
                <span class="d-block text-truncate"><?= e($c['title']) ?></span>
                <small class="opacity-75"><?= e(fmt_datetime($c['updated_at'])) ?></small>
              </a>
              <form method="post" action="<?= e(url('/ai/assistant/' . (int) $c['id'] . '/delete')) ?>" data-confirm="<?= e(__('ai.delete_confirm')) ?>">
                <?= csrf_field() ?>
                <button class="btn btn-sm btn-outline-danger border-0" aria-label="<?= e(__('ai.delete')) ?>" title="<?= e(__('ai.delete')) ?>"><i class="bi bi-trash"></i></button>
              </form>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="list-group-item text-muted small"><?= e(__('ai.no_conversations')) ?></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-lg-9">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-robot me-1"></i><?= e(__('ai.assistant_name')) ?></span>
        <span class="badge text-bg-secondary"><?= e($cfg['enabled'] && $cfg['api_key'] !== '' ? (\App\Services\AiService::PROVIDERS[$cfg['provider']] ?? $cfg['provider']) : __('ai.source.local')) ?></span>
      </div>
      <div class="card-body" id="chatBox" style="max-height:60vh;overflow-y:auto">
        <?php if (!$messages): ?>
          <div class="text-center text-muted py-4" id="emptyChat">
            <i class="bi bi-chat-square-text fs-2"></i>
            <p class="mt-2 mb-0 small"><?= e(__('ai.assistant_desc2')) ?></p>
          </div>
        <?php endif; ?>
        <?php foreach ($messages as $m): $meta = $m['meta_arr'] ?? null; $mine = $m['role'] === 'user'; ?>
          <div class="d-flex <?= $mine ? 'justify-content-end' : '' ?> mb-3">
            <div class="p-3 rounded <?= $mine ? 'bg-primary text-white' : 'bg-body-secondary border' ?>" style="max-width:92%">
              <div class="small fw-semibold mb-1 <?= $mine ? 'text-white-50' : 'text-muted' ?>">
                <?= e($mine ? __('ai.you') : __('ai.assistant_name')) ?>
                <?php if (!$mine && !empty($meta['source'])): ?> · <?= e($meta['source'] === 'provider' ? __('ai.source.provider') : __('ai.source.local')) ?><?php endif; ?>
              </div>
              <?= nl2br(e($m['content'])) ?>
              <?php if (!$mine && !empty($meta['table']['rows'])): ?>
                <div class="table-responsive mt-2">
                  <table class="table table-sm table-bordered mb-0">
                    <thead><tr><?php foreach ($meta['table']['headers'] as $h): ?><th><?= e($h) ?></th><?php endforeach; ?></tr></thead>
                    <tbody>
                      <?php foreach ($meta['table']['rows'] as $row): ?>
                        <tr><?php foreach ($row as $cell): ?><td><?= e($cell) ?></td><?php endforeach; ?></tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              <?php endif; ?>
              <?php if (!$mine && !empty($meta['link'])): ?>
                <div class="mt-2"><a class="btn btn-sm btn-outline-primary" href="<?= e(url($meta['link'])) ?>"><?= e(__('ai.view_details')) ?> <i class="bi bi-arrow-right"></i></a></div>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="card-footer bg-transparent">
        <div class="d-flex flex-wrap gap-2 mb-2">
          <?php foreach ($suggestions as $s): ?>
            <button type="button" class="btn btn-sm btn-outline-secondary suggestion" data-q="<?= e($s) ?>"><?= e($s) ?></button>
          <?php endforeach; ?>
        </div>
        <form method="post" action="<?= e(url('/ai/assistant')) ?>" id="askForm" class="d-flex gap-2 align-items-end">
          <?= csrf_field() ?>
          <input type="hidden" name="conversation_id" id="conversationId" value="<?= e((string) ($conversation['id'] ?? 0)) ?>">
          <div class="flex-grow-1">
            <label class="visually-hidden" for="question"><?= e(__('ai.ask_placeholder')) ?></label>
            <textarea class="form-control" id="question" name="question" rows="2" maxlength="1000" required placeholder="<?= e(__('ai.ask_placeholder')) ?>"></textarea>
          </div>
          <button class="btn btn-primary" id="askBtn" type="submit"><i class="bi bi-send me-1"></i><?= e(__('ai.send')) ?></button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php ob_start(); ?>
<script>
(function () {
  const form = document.getElementById('askForm');
  if (!form) return;
  const box = document.getElementById('chatBox');
  const q = document.getElementById('question');
  const btn = document.getElementById('askBtn');
  const sid = document.getElementById('conversationId');
  const base = (document.querySelector('meta[name="base-url"]')?.content || '').replace(/\/$/, '');
  const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const nl = (s) => esc(s).replace(/\n/g, '<br>');
  const YOU = <?= json_encode(__('ai.you'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;
  const BOT = <?= json_encode(__('ai.assistant_name'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;
  const SRC_LOCAL = <?= json_encode(__('ai.source.local'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;
  const SRC_PROVIDER = <?= json_encode(__('ai.source.provider'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;
  const VIEW_DETAILS = <?= json_encode(__('ai.view_details'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;
  const THINKING = <?= json_encode(__('ai.thinking'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;

  function tableHtml(t) {
    if (!t || !t.headers || !t.rows || !t.rows.length) return '';
    let h = '<div class="table-responsive mt-2"><table class="table table-sm table-bordered mb-0"><thead><tr>';
    t.headers.forEach((x) => { h += '<th>' + esc(x) + '</th>'; });
    h += '</tr></thead><tbody>';
    t.rows.forEach((r) => {
      h += '<tr>';
      r.forEach((c) => { h += '<td>' + esc(c) + '</td>'; });
      h += '</tr>';
    });
    return h + '</tbody></table></div>';
  }

  function bubble(role, content, meta) {
    const mine = role === 'user';
    const src = meta && meta.source ? (meta.source === 'provider' ? SRC_PROVIDER : SRC_LOCAL) : '';
    let inner = '<div>' + nl(content) + tableHtml(meta && meta.table ? meta.table : null);
    if (!mine && meta && meta.link) {
      inner += '<div class="mt-2"><a class="btn btn-sm btn-outline-primary" href="' + esc(base + meta.link) + '">' + esc(VIEW_DETAILS) + ' <i class="bi bi-arrow-right"></i></a></div>';
    }
    inner += '</div>';
    return '<div class="d-flex ' + (mine ? 'justify-content-end ' : '') + 'mb-3">' +
      '<div class="p-3 rounded ' + (mine ? 'bg-primary text-white' : 'bg-body-secondary border') + '" style="max-width:92%">' +
      '<div class="small fw-semibold mb-1 ' + (mine ? 'text-white-50' : 'text-muted') + '">' + esc(mine ? YOU : BOT) + (src && !mine ? ' · ' + esc(src) : '') + '</div>' +
      inner + '</div></div>';
  }

  document.querySelectorAll('.suggestion').forEach((b) => b.addEventListener('click', () => { q.value = b.dataset.q || b.textContent; q.focus(); }));

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const text = q.value.trim();
    if (!text) return;
    const oldLabel = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>' + esc(THINKING);
    document.getElementById('emptyChat')?.remove();
    box.insertAdjacentHTML('beforeend', bubble('user', text, null));
    q.value = '';
    box.scrollTop = box.scrollHeight;
    try {
      const r = await window.bolFetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'Accept': 'application/json' } });
      const j = await r.json().catch(() => ({ ok: false }));
      if (!r.ok || !j.ok) throw new Error(j.error || <?= json_encode(__('errors.fix_form'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>);
      if (j.conversation_id) {
        sid.value = j.conversation_id;
        const u = new URL(window.location.href);
        u.searchParams.set('c', j.conversation_id);
        window.history.replaceState(null, '', u.toString());
      }
      box.insertAdjacentHTML('beforeend', bubble('assistant', j.answer, j.meta || null));
    } catch (err) {
      box.insertAdjacentHTML('beforeend', '<div class="alert alert-danger py-2 small">' + esc(err.message || 'Error') + '</div>');
    } finally {
      btn.disabled = false;
      btn.innerHTML = oldLabel;
      box.scrollTop = box.scrollHeight;
    }
  });
})();
</script>
<?php $scripts = ob_get_clean(); ?>
