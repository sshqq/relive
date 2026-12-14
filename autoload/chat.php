<?php

function chat_row($arr) {
	global $user_id;
	$from = user_get($arr['user_id']);
	$for_me = !empty($user_id) && $arr['for_id'] == $user_id;
	return '<div class="block chat_row'.($for_me ? ' chat_for_me' : '').'">'.(is_moder() ? '<a class="right" href="'.URL.'/chat/?del='.$arr['id'].'" title="'.lang('Удалить','Видалити').'" onclick="Page.Go(this.href); return false">'.icon('trash').'</a>' : '').'
	<a href="'.URL.'/?id='.$from['id'].'" onclick="Page.Go(this.href); return false"><img class="avatar_icons" src="'.user_ava_src($from).'" alt=""/></a>
	<a href="#" data-id="'.$from['id'].'" title="'.lang('Ответить','Відповісти').'" onclick="Chat.reMsg(this); return false"><b>'.$from['name'].' '.$from['surname'].'</b></a> '.vtime($arr['time']).'<div class="post_text">'.links(smiles($arr['msg'])).'</div></div>';
}

function chat_form() {
	return '<div class="block2"><form class="js_form" data-load="#content_chat" data-clear="#form_remsg" action="'.URL.'/chat/" method="post">
	<div id="form_remsg"></div>
	<textarea id="textarea" class="input" name="msg" rows="2" maxlength="900" placeholder="'.lang('Сообщение','Повідомлення').'"></textarea>
	<div class="form_panel"><input class="button2" type="submit" value="'.lang('Написать','Написати').'"/>
	<a class="button3" href="'.URL.'/ajax/smiles.php" title="'.lang('Смайлы','Смайли').'" onclick="FormContent.Smiles(this.href); return false">'.icon('smiley').'</a></div>
	</form></div><div id="form_content"></div>';
}
