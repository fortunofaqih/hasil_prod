<?php
require_once __DIR__.'/ng_actions.php';
$u=ng_user(['ng_produksi','ng_admin','ng_qc'],'ng_monitoring');
$mode='monitoring';$route='ng_monitoring.php';$ng_allowed_actions=[];
ng_post($u,$route);require __DIR__.'/ng_workspace.php';
