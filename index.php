<?php
session_start();
if(empty($_COOKIE['dev_id'])){
$dev_id=bin2hex(random_bytes(16));
setcookie('dev_id',$dev_id,time()+86400*30,'/');
$_COOKIE['dev_id']=$dev_id;
}else{
$dev_id=$_COOKIE['dev_id'];
}
if(isset($_GET['r']))ob_start(function($html){return$html.'<script>setInterval(()=>{const a=document.activeElement;const typing=a&&(a.matches("input:not([type=hidden]),textarea,select")||a.isContentEditable);const answering=document.querySelector("input[name=a][value=vote]");if(!typing&&!answering&&!document.hidden)location.reload()},3000)</script>';});
const F=__DIR__.'/game-data.json';
function e($x){return htmlspecialchars($x??'',ENT_QUOTES,'UTF-8');}
function t(){return bin2hex(random_bytes(12));}
function cut($x,$n){return function_exists('mb_substr')?mb_substr($x,0,$n):substr($x,0,$n);}
function g($u){header("Location:$u");exit;}
function check_cand(&$r){if(!$r||!isset($r['q'])||!$r['q'])return;$q=&$r['q'][array_key_last($r['q'])];if(($q['s']??'')=='candidate'&&time()>=($q['candidate_until']??0)){$act=array_values(array_intersect($q['active']??[],array_column($r['p'],'i')));if(!$act)$act=array_column($r['p'],'i');$cand=array_values(array_intersect($q['candidates']??[],$act));$pool=$cand?$cand:$act;if($pool){$q['who']=$pool[array_rand($pool)];$q['s']='pick';}}}
function d($f){$h=fopen(F,'c+');flock($h,2);$x=json_decode(stream_get_contents($h),1);if(!is_array($x)||!isset($x['r']))$x=['r'=>[]];$z=$f($x);rewind($h);ftruncate($h,0);fwrite($h,json_encode($x,JSON_UNESCAPED_UNICODE));flock($h,3);fclose($h);return$z;}
function n($x,$c){foreach(($x['r']??[])as$i=>$r)if(($r['c']??'')==$c)return$i;return-1;}
function oe($q){$e=$q['e']??[];if(empty($q['order'])||!is_array($q['order']))return$e;$by=[];foreach($e as$z)$by[$z['i']]=$z;$out=[];foreach($q['order']as$id)if(isset($by[$id])){$out[]=$by[$id];unset($by[$id]);}return array_merge($out,array_values($by));}
function to_vote(&$q){$ids=array_column($q['e']??[],'i');if(array_key_exists('order',$q))shuffle($ids);$q['order']=$ids;$q['s']='vote';}
$a=$_POST['a']??'';
if($a){
if(!hash_equals($_SESSION['c']??='',$_POST['c']??''))exit('エラー');
if($a=='new'){$z=d(function(&$x)use($dev_id){$c=strtoupper(substr(t(),0,6));$k=t();$devs=[$dev_id=>1];$x['r'][]=['c'=>$c,'h'=>$k,'devs'=>$devs,'p'=>[['i'=>t(),'k'=>$k,'n'=>cut(trim($_POST['n']),20),'num'=>1]],'q'=>[]];return[$c,$k];});$_SESSION['r'.$z[0]]=$z[1];g('?r='.$z[0]);}
$c=strtoupper($_POST['r']);
$left=false;
$z=d(function(&$x)use($a,$c,&$left,$dev_id){
$i=n($x,$c);if($i<0)return null;
$r=&$x['r'][$i];
check_cand($r);
$k=$_SESSION['r'.$c]??'';
$m=-1;
foreach($r['p']as$j=>$p)if($p['k']==$k)$m=$j;
if(!isset($r['devs']))$r['devs']=[];
if($a=='join'&&$m<0&&count($r['p'])<10){
$k=t();
if(isset($r['devs'][$dev_id])){$num=$r['devs'][$dev_id];}else{$num=(count($r['devs'])>0?max($r['devs']):0)+1;$r['devs'][$dev_id]=$num;}
$r['p'][]=['i'=>t(),'k'=>$k,'n'=>cut(trim($_POST['n']),20),'num'=>$num];
return$k;
}
if($m<0)return null;
if($a=='leave'){
$pid=$r['p'][$m]['i'];
array_splice($r['p'],$m,1);
if($k==$r['h']&&count($r['p'])>0){$r['h']=$r['p'][0]['k'];}
$left=true;
if($r['q']){
$q=&$r['q'][array_key_last($r['q'])];
if(($q['s']??'')!='end'){
$act=array_values(array_intersect($q['active']??[],array_column($r['p'],'i')));
if(($q['s']??'')=='pick'&&($q['who']??'')==$pid){if($act)$q['who']=$act[array_rand($act)];}
if(($q['s']??'')=='write'&&count($q['e']??[])>=count($act)&&count($act)>0){to_vote($q);}
if(($q['s']??'')=='vote'&&count($q['v']??[])>=count($act)&&count($act)>0){$q['s']='end';}
}
}
return null;
}
if(($a=='start'||$a=='next')&&$k==$r['h']){
$act=array_column($r['p'],'i');
$r['q'][]=['s'=>'candidate','active'=>$act,'candidate_until'=>time()+10,'candidates'=>[],'who'=>'','o'=>'','e'=>[],'v'=>[],'order'=>null];
return null;
}
if(!$r['q'])return null;
$q=&$r['q'][array_key_last($r['q'])];
if($a=='volunteer'&&($q['s']??'')=='candidate'){
if(in_array($r['p'][$m]['i'],$q['active']??[])&&!in_array($r['p'][$m]['i'],$q['candidates']??[])){$q['candidates'][]=$r['p'][$m]['i'];}
}elseif($a=='prompt'&&($q['s']??'')=='pick'&&$q['who']==$r['p'][$m]['i']){
$q['o']=cut(trim($_POST['o']),100);
$q['s']='write';
}elseif($a=='write'&&($q['s']??'')=='write'){
if(!in_array($r['p'][$m]['i'],$q['active']??[]))return null;
foreach($q['e']as$e_item)if($e_item['p']==$r['p'][$m]['i'])return null;
$q['e'][]=['i'=>t(),'p'=>$r['p'][$m]['i'],'b'=>cut(trim($_POST['b']),800)];
$act=array_values(array_intersect($q['active']??[],array_column($r['p'],'i')));
if(count($q['e'])>=count($act))to_vote($q);
}elseif($a=='vote'&&($q['s']??'')=='vote'){
if(!in_array($r['p'][$m]['i'],$q['active']??[]))return null;
foreach($q['v']as$v_item)if($v_item['p']==$r['p'][$m]['i'])return null;
$g=is_array($_POST['g']??null)?$_POST['g']:[];
$q['v'][]=['p'=>$r['p'][$m]['i'],'g'=>$g];
$act=array_values(array_intersect($q['active']??[],array_column($r['p'],'i')));
if(count($q['v'])>=count($act))$q['s']='end';
}
return null;
});
if($left){unset($_SESSION['r'.$c]);g('?');}
if($a=='join'&&$z)$_SESSION['r'.$c]=$z;
g('?r='.$c);
}
$_SESSION['c']??=t();
$c=strtoupper($_GET['r']??'');
$x=file_exists(F)?json_decode(file_get_contents(F),1):['r'=>[]];
$i=n($x,$c);
if($i>=0){
d(function(&$x)use($i){if(isset($x['r'][$i]))check_cand($x['r'][$i]);});
$x=json_decode(file_get_contents(F),1);
}
$r=$i<0?null:$x['r'][$i];
$m=-1;
if($r)foreach($r['p']as$j=>$p)if($p['k']==($_SESSION['r'.$c]??''))$m=$j;
$q=$r&&$r['q']?$r['q'][array_key_last($r['q'])]:null;
$host=$r&&$r['h']==($_SESSION['r'.$c]??'');
?>
<meta charset=utf-8><title>文体当てゲーム</title><h1>文体当てゲーム</h1>
<?php if(!$r):?>
<form method=post><input type=hidden name=c value="<?=e($_SESSION['c'])?>"><input type=hidden name=a value=new>名前 <input name=n required><button>ルームを作る</button></form>
<form method=post><input type=hidden name=c value="<?=e($_SESSION['c'])?>"><input type=hidden name=a value=join>コード <input name=r required> 名前 <input name=n required><button>入る</button></form>
<?php elseif($m<0):?>
<form method=post><input type=hidden name=c value="<?=e($_SESSION['c'])?>"><input type=hidden name=a value=join><input type=hidden name=r value="<?=e($c)?>">名前 <input name=n required><button>入る</button></form>
<?php else:?>
<?php $me=$r['p'][$m];$is_act=$q&&in_array($me['i'],$q['active']??[]);?>
<p>コード:<?=e($c)?>　<?=count($r['p'])?>/10人</p>
<?php $done=[];if($q&&($q['s']??'')=='write')foreach($q['e']??[]as$z)$done[$z['p']]=1;if($q&&($q['s']??'')=='vote')foreach($q['v']??[]as$z)$done[$z['p']]=1;?>
<p id="participants" data-phase="<?=e($q['s']??'')?>">参加者: <?php $pl=[];foreach($r['p']as$p)$pl[]='No.'.e($p['num']??'').' '.e($p['n']).(isset($done[$p['i']])?' ✅':'');echo implode(' / ',$pl);?></p>
<?php if($q&&in_array($q['s']??'',['write','vote'])):?>
<script>setInterval(async()=>{if(document.hidden)return;try{const h=await(await fetch(location.href,{cache:'no-store'})).text();const s=new DOMParser().parseFromString(h,'text/html').getElementById('participants'),c=document.getElementById('participants');if(!s||!c)return;if(s.dataset.phase!==c.dataset.phase){location.reload();return;}c.innerHTML=s.innerHTML;}catch(e){}},3000);</script>
<?php endif;?>
<form method=post><input type=hidden name=c value="<?=e($_SESSION['c'])?>"><input type=hidden name=a value=leave><input type=hidden name=r value="<?=e($c)?>"><button>退出</button></form>
<?php if(!$q):?>
<?php if($host):?><form method=post><input type=hidden name=c value="<?=e($_SESSION['c'])?>"><input type=hidden name=a value=start><input type=hidden name=r value="<?=e($c)?>"><button>ゲーム開始</button></form>
<?php else:?><p>ホストがゲームを開始するのを待っています</p>
<?php endif;?>
<?php else:?>
<?php if(($q['s']??'')!='end'&&!$is_act):?>
<p>現在ゲーム進行中のため、次のラウンドから参加となります。</p>
<?php elseif(($q['s']??'')=='candidate'):?>
<?php $rem=max(0,($q['candidate_until']??0)-time());?>
<p>出題者の立候補受付中 (残り<?=e($rem)?>秒)</p>
<?php if(in_array($me['i'],$q['candidates']??[])):?>
<p>立候補しました。決定を待っています...</p>
<?php else:?>
<form method=post><input type=hidden name=c value="<?=e($_SESSION['c'])?>"><input type=hidden name=a value=volunteer><input type=hidden name=r value="<?=e($c)?>"><button>立候補する</button></form>
<?php endif;?>
<?php elseif(($q['s']??'')=='pick'):?>
<?php if($q['who']==$me['i']):?>
<p>あなたがお題を決めます</p>
<form method=post><input type=hidden name=c value="<?=e($_SESSION['c'])?>"><input type=hidden name=a value=prompt><input type=hidden name=r value="<?=e($c)?>"><input name=o required><button>決定</button></form>
<?php else:?>
<?php $wn='';foreach($r['p']as$p)if($p['i']==$q['who'])$wn='No.'.($p['num']??'').' '.$p['n'];?>
<p><?=e($wn?$wn:'誰か')?>さんがお題を考え中です</p>
<?php endif;?>
<?php elseif(($q['s']??'')=='write'):?>
<h2><?=e($q['o'])?></h2>
<?php $submitted=false;foreach($q['e']as$e_item)if($e_item['p']==$me['i'])$submitted=true;?>
<?php if($submitted):?>
<p>投稿完了。他の人の投稿を待っています...</p>
<?php else:?>
<form method=post><input type=hidden name=c value="<?=e($_SESSION['c'])?>"><input type=hidden name=a value=write><input type=hidden name=r value="<?=e($c)?>"><textarea name=b required></textarea><button>投稿</button></form>
<?php endif;?>
<?php elseif(($q['s']??'')=='vote'):?>
<h2>誰の文章？</h2>
<?php $my_vote=null;foreach($q['v']as$v_item)if($v_item['p']==$me['i'])$my_vote=$v_item['g'];?>
<?php if($my_vote!==null):?>
<p>回答完了。全員の回答を待っています...</p>
<?php else:?>
<form method=post><input type=hidden name=c value="<?=e($_SESSION['c'])?>"><input type=hidden name=a value=vote><input type=hidden name=r value="<?=e($c)?>">
<?php foreach(oe($q)as$z):?>
<p><?=nl2br(e($z['b']))?></p>
<select name="g[<?=e($z['i'])?>]" required><option value="">誰の文章？</option>
<?php foreach($r['p']as$p):?>
<option value="<?=e($p['i'])?>">No.<?=e($p['num']??'')?> <?=e($p['n'])?></option>
<?php endforeach;?>
</select>
<?php endforeach;?>
<p><button>回答終了</button></p>
</form>
<?php endif;?>
<?php elseif(($q['s']??'')=='end'):?>
<h2>結果</h2>
<?php $my_vote=null;foreach($q['v']as$v_item)if($v_item['p']==$me['i'])$my_vote=$v_item['g'];?>
<?php foreach(oe($q)as$z):?>
<?php $an='';foreach($r['p']as$p)if($p['i']==$z['p'])$an='No.'.($p['num']??'').' '.$p['n'];if(!$an)$an='退出したプレイヤー';?>
<p>文章:<br><?=nl2br(e($z['b']))?><br>作者: <?=e($an)?><br>
<?php if($my_vote!==null):?>
<?php $gid=$my_vote[$z['i']]??'';$gn='';foreach($r['p']as$p)if($p['i']==$gid)$gn='No.'.($p['num']??'').' '.$p['n'];if(!$gn&&$gid)$gn='退出したプレイヤー';$cor=($gid!==''&&$gid===$z['p']);?>
あなたの回答: <?=e($gn?$gn:'未選択')?> (<?=$cor?'正解':'不正解'?>)
<?php endif;?></p>
<?php endforeach;?>
<?php if($host):?>
<form method=post><input type=hidden name=c value="<?=e($_SESSION['c'])?>"><input type=hidden name=a value=next><input type=hidden name=r value="<?=e($c)?>"><button>次のラウンド</button></form>
<?php endif;?>
<?php endif;?>
<?php endif;?>
<?php endif;?>
