<?php
require_once __DIR__.'/ng_actions.php';
$u=ng_user('ng_produksi','ng_produksi');
$mode='input';$route='ng_produksi.php';$ng_allowed_actions=['create'];
ng_post($u,$route);require __DIR__.'/ng_workspace.php';
