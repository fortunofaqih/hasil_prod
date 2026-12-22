<?php
require_once __DIR__.'/ng_actions.php';
$u=ng_user('ng_admin','ng_korektif');
$mode='korektif';$route='ng_korektif.php';$ng_allowed_actions=['korektif'];
ng_post($u,$route);require __DIR__.'/ng_workspace.php';
