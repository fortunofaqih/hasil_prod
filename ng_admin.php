<?php
require_once __DIR__.'/ng_actions.php';
$u=ng_user('ng_admin','ng_admin');
$mode='admin';$route='ng_admin.php';$ng_allowed_actions=['revisi','izin','approve','reject','gudang','potong'];
ng_post($u,$route);require __DIR__.'/ng_workspace.php';
