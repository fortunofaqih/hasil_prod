<?php
require_once __DIR__.'/ng_actions.php';
$u=ng_user('ng_qc','ng_verifikasi');
$mode='verifikasi';$route='ng_verifikasi.php';$ng_allowed_actions=['efektivitas'];
ng_post($u,$route);require __DIR__.'/ng_workspace.php';
