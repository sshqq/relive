<?php

require_once '../../incfiles/core.php';
require_once '../../incfiles/func.php';
require_once '../../incfiles/auth.php';
require_once '../../incfiles/user.php';

$id = (int)($_GET['id'] ?? 0);
$arr_group = group_get($id);
if (!$arr_group['id']) go(URL.'/groups/all_groups.php');
if (!forum_can_create($arr_group) || !group_can_view($arr_group)) go(URL.'/groups/?id='.$id);

$title = $arr_group['name'].' :: '.lang('Новая тема','Нова тема');
require_once '../../incfiles/head.php';

$c = wall_cache_get();
$upload = URL.'/groups/forum/upload.php?from='.$id;
echo title_back('/groups/forum/?id='.$id, $arr_group['name'].' '.icon('caret-right').' '.lang('Новая тема','Нова тема')).'
	<div class="block2"><form class="js_form" action="'.URL.'/groups/forum/?id='.$id.'" method="post">
	<label>'.lang('Название','Назва').'<input class="input" type="text" name="title" maxlength="200" required/></label>
	<label>'.lang('Текст','Текст').'<textarea id="textarea" class="input" name="text" rows="6" maxlength="10000" required></textarea></label>
	'.attach_preview($c['photos'], 'wall/'.$user_id.'/photos', '', '', $c['audio'], URL.'/wall/upload.php?').'
	<div class="form_panel"><input class="button2" type="submit" value="'.lang('Создать','Створити').'"/>
	<label class="button3 js_upload" title="Фото" data-action="'.$upload.'" data-append="#cache_photos">'.icon('image').'<input type="file" accept="image/*" multiple hidden/></label>
	<a class="button3" href="'.URL.'/ajax/smiles.php" title="'.lang('Смайлы','Смайли').'" onclick="FormContent.Smiles(this.href); return false">'.icon('smiley').'</a>
	<a class="button3" href="'.$upload.'" title="'.lang('Прикрепить','Прикріпити').'" onclick="Page.Go(this.href); return false">'.icon('paperclip').'</a></div>
	</form></div><div id="form_content"></div>';

require_once '../../incfiles/foot.php';
