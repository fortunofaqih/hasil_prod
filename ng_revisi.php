<?php
require_once __DIR__.'/ng_actions.php';
$u=ng_user('ng_produksi','ng_revisi');
$mode='revisi';$route='ng_revisi.php';$ng_allowed_actions=['pelaksanaan'];
ng_post($u,$route);require __DIR__.'/ng_workspace.php';
