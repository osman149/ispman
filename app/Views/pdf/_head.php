<div class="bar"></div>
<table><tr><td style="border:0;padding:0"><h1><?= e($company['name']) ?></h1><div class="muted small"><?= e($company['address']) ?><?= $company['phone'] ? ' · ' . e($company['phone']) : '' ?><?= $company['email'] ? ' · ' . e($company['email']) : '' ?></div></td>
<td class="right" style="border:0;padding:0"><div style="font-size:18px;font-weight:bold;color:#1766c2"><?= e($docTitle) ?></div><div class="small muted"><?= e($docNo) ?></div></td></tr></table><br>
