<?php require_once __DIR__ . '/jn_core.php'; ?>
<?php ob_start(); ?>
<?php 
error_reporting(0);
    
$getCatJson=jn_fetch("https://floor.huluxia.com/user/info/ANDROID/4.1.8?platform=2&gkey=000000&app_version=4.2.0.4.2&versioncode=20141472&market_id=floor_web&_key=".$_COOKIE["ekey"]."&device_code=%5Bd%5D16485814-230d-424c-8af1-fda8f42d1e25&phone_brand_type=UN&user_id=".$_COOKIE["uid"]);
$catArray=array();  /* 老的 4.1.8 探活接口经常误报，登录态改用 jn_logged() 判 */
$cats = jn_logged() ? null : '未登录';
if($cats!=null){

 
Header("Location: /login.php");
ob_end_flush();
  

}    
?>

<!doctype html>
<html lang="zh-cmn-Hans">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, shrink-to-fit=no"/>
    <meta name="renderer" content="webkit"/>
    <meta name="force-rendering" content="webkit"/>
    <meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1"/>

    <!-- MDUI CSS -->
    <link
      rel="stylesheet"
      href="./themes/css/mdui.min.css"

    />
    <title>小Jn消息中心</title>
  </head>
  <body>
        <body class="mdui-appbar-with-toolbar">
  <div class="mdui-appbar mdui-appbar-fixed mdui-appbar-scroll-hide">
    <div class="mdui-toolbar mdui-color-theme">
  <a href="javascript:window.history.back();" class="mdui-btn mdui-btn-icon"><i class="mdui-icon material-icons">keyboard_arrow_left</i></a>
  <span class="mdui-typo-title">小Jn</span>
  <div class="mdui-toolbar-spacer"></div>
  
  

  <a href="javascript:location.reload();" class="mdui-btn mdui-btn-icon"><i class="mdui-icon material-icons">refresh</i></a>
<button class="mdui-btn mdui-btn-icon" mdui-menu="{target:'#main-menu'}"><i class="mdui-icon material-icons">more_vert</i></button>

<ul class="mdui-menu" id="main-menu">

              	<li class="mdui-menu-item" >
                	<a href="/tool.php" class="mdui-ripple">首页</a>
              	</li>
              	<li class="mdui-menu-item" >
                	<a href="/jqrcz.php" class="mdui-ripple">批量管理</a>
              	</li>
              	<li class="mdui-menu-item" >
                	<a href="/box.php" class="mdui-ripple">工具箱</a>
              	</li>
              	<li class="mdui-menu-item" >
                	<a href="/site.php" class="mdui-ripple">分站</a>
              	</li>
            </ul>
  		</div>
	</div>
		<script src="./js/mdui.min.js"></script> 	  <script>     if(localStorage.darkTheme)         document.body.classList.add("mdui-theme-layout-dark");      document.getElementById("switch-theme").addEventListener(         "click",         () => document.body.classList.toggle("mdui-theme-layout-dark") ?             (localStorage.darkTheme = true) :             (delete localStorage.darkTheme)     );  </script><p id="switch-theme">>点此切换黑白</p> <script>      if(localStorage.darkTheme)         document.body.classList.add("mdui-theme-layout-dark");           document.getElementById("switch-theme").addEventListener(         "click",         () => document.body.classList.toggle("mdui-theme-layout-dark") ?             (localStorage.darkTheme = true) :             (delete localStorage.darkTheme)     ); </script><script type="text/javascript" src="https://s9.cnzz.com/z_stat.php?id=1279812358&web_id=1279812358"></script></a>               	</li>             </ul>   		</div> 	</div> 	
	<script src="./js/jquery.min.js"></script>
	<script type="text/javascript" charset="utf-8">
	  $(window).scroll(function(){
	    var scrollTop = $(window).scrollTop();
	   if (scrollTop < 100) {
	      $(".mdui-APPbar").removeClass("mdui-color-theme");
          $(".mdui-APPbar").addClass("mdui-text-color-black");
          $(".mdui-APPbar").removeClass("mdui-text-color-white")
	   } else {
	      $(".mdui-APPbar").addClass("mdui-text-color-white");
	      $(".mdui-APPbar").addClass("mdui-color-theme");
	      $(".mdui-APPbar").removeClass("mdui-text-color-black");
	   }
	  });
	</script>
  <div class="mdui-tab mdui-color-theme" mdui-tab>
    <a href="" class="mdui-ripple mdui-ripple-white">用户消息</a>
    <a href="/message2.php" class="mdui-ripple mdui-ripple-white">系统消息</a>

  </div>
</div>


    <!-- MDUI JavaScript -->
    <script
      src="./themes/js/mdui.min.js"

    ></script>
  </body>
</html>


<?php

//<!--判断是否登陆-->

    
$pl=jn_fetch("https://floor.huluxia.com/message/new/list/ANDROID/4.1.8?platform=2&gkey=000000&app_version=4.2.0.4.2&versioncode=309&market_id=tool_tencent&_key=".$_COOKIE["ekey"]."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e&type_id=2&start=0&count=60");

$jsonStr = $pl;

$arr = json_decode($pl,true);


for($i=0;$i<48;$i++)
{
//超级获取术
$a=$arr["datas"][$i]["content"]["text"];//评论内容
$user=$arr["datas"][$i]["content"]["user"]["userID"];//用户ID
$tx=$arr["datas"][$i]["content"]["user"]["avatar"];//头像
$name=$arr["datas"][$i]["content"]["user"]["nick"];//昵称
$tzid=$arr["datas"][$i]["content"]["post"]["postID"];//帖子ID
$ys=$arr["datas"][$i]["content"]["seq"]/20+1;//页数
$plid=$arr["datas"][$i]["content"]["commentID"];//评论ID
$urlhf='/create/createComment.php?pid='.$tzid.'&page='.$ys.'&cid='.$plid.'"';//评论API
$urlck='/post.php?pid='.$tzid.'&page=1';//查看话题API
$urlgr='/user.php?uid='.$user."&cmid=".$plid;//查看个人主页API
$urlsc='/sc.php?cmid='.$plid;//删除回复API
$hlgs=$arr["datas"][$i]["content"]["score"];
echo <<<EOF
 



<html>
 <head> 
  <meta charset="utf-8"> 
  <!--响应式--> 
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no"> 
  <script src="js/jq.js"></script> 
 </head> 
 <ul class="mdui-list">
 <body id="v1"> 
 <br><li class="mdui-list-item mdui-ripple">
 <hr id="v2"><a href=$urlgr>
   <img src=$tx alt=$name id="v7" height="30" width="30" referrerPolicy="no-referrer">
   </a>
  </br>
  <br
  ><a href=$urlgr style='color: gray; text-align: left;'".">
  <p>$name</p></a>
  </br>
  <br>
  <h1 id="v2">$a</h1> 
  </br>
  uid:$user
  <script src="https://cdn.bootcss.com/clipboard.js/1.7.1/clipboard.min.js"></script>
<script src="https://code.jquery.com/jquery-3.3.1.min.js"></script>
<div><span id="btn$user" data-clipboard-text="$user">一键复制</span></div>
<div id="show$user" style="display: none;">已复制</div>
<script>
	var btn=document.getElementById('btn$user');
	var clipboard=new Clipboard(btn$user);
	clipboard.on('success', function(e){
		$('#show$user').slideDown().delay(1500).slideUp(300);
		console.log(e);
	});
	clipboard.on('error', function(e){
		$('#show$user').slideDown().delay(1500).slideUp(300);
		console.log(e);
	});
</script>
  赠送葫芦：$hlgs
  <br><a href=$urlhf style='color: gray; text-align: right;'".">回复</a>
   <a href=$urlck style='color: gray; text-align: right;'".">查看话题</a>
   <a href=$urlsc style='color: gray; text-align: right;'".">删除评论</a>
   <a href=$urlgr style='color: gray; text-align: right;'".">查看个人主页</a>

  </li>
  </ul>
 </body>
</html>
EOF;

}
?>

<div class="mdui-panel" mdui-panel>



  