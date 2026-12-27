<?php require_once __DIR__ . '/jn_core.php'; ?>
<?php
$userMsg=jn_fetch("https://floor.huluxia.com/user/info/ANDROID/4.1.8?_key=".$_COOKIE["ekey"]."&user_id=".$_COOKIE["uid"]);
$user=json_decode($userMsg,true);

echo$nick=$user["nick"];
$avatar=$user["avatar"];
$age=$user["age"];
$credits=$user["credits"];
$integral=$user["integral"];
$integralNick=$user["integralNick"];
$identityTitle=$user["identityTitle"];
$level=$user["level"];
$exp=$user["exp"];
$follow=$user["followingCount"];
$fans=$user["followerCount"];
$post=$user["postCount"];
$comment=$user["commentCount"];
$favorite=$user["favoriteCount"];
$medal=$user["medalList"];
$photo=$user["photos"];
$background=$user["space"]["imgurl"];
$signature=$user["signature"];
$school=$user["schoolInfo"]["school_name"];
$tag=$user["tags"];
$location=$user["beenLocations"];
?>