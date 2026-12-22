<?php
require_once __DIR__.'/ng_actions.php';
$u=ng_user('ng_qc','ng_qc');
$mode='qc';$route='ng_qc.php';$ng_allowed_actions=['qc'];
ng_post($u,$route);require __DIR__.'/ng_workspace.php';
