<?php require_once __DIR__ . '/jn_core.php'; ?>
<!doctype html>
<html lang="zh-cmn-Hans">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, shrink-to-fit=no"/>
    <meta name="renderer" content="webkit"/>
    <meta name="force-rendering" content="webkit"/>
    <meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1"/>

    <!-- MDUI CSS -->
    <link rel="stylesheet" href="./themes/css/mdui.min.css"/>
    
  </head>
  <body>
   

    <!-- MDUI JavaScript -->
    <script src="./themes/js/mdui.min.js"></script>
  </body><div class="mdui-center" style="width: 200px"><div class="mdui-typo-display-3">


<?php
echo <<<EOF
系统返回:
EOF;

//获取
  
 $pid="http://floor.huluxia.com/post/detail/ANDROID/4.2.2?platform=2&gkey=000000&app_version=4.2.0.4.2&versioncode=20141472&market_id=floor_web&_key=ADC4112C4F6ECA1C25DFAA09370545A812F46895CCD6B7ED8E45034DA7503D339A02FBD524F793DE2647221A107F60B52FD8C920C0EB6E46&device_code=%5Bd%5D16485814-230d-424c-8af1-fda8f42d1e25&phone_brand_type=UN&post_id=".$_GET["url"]."&page_no=1&page_size=20&doc=1";
 //执行
   

  {
    

    echo "<br>正在刷取，目标刷取数量".$_GET["k"];
    
    for ($i = 0; $i < $_GET["k"]; $i++) {
         // code...
    
 $curl = curl_init();

$ip_long = array(
       array('607649792', '608174079'), //36.56.0.0-36.63.255.255
       array('1038614528', '1039007743'), //61.232.0.0-61.237.255.255
       array('1783627776', '1784676351'), //106.80.0.0-106.95.255.255
       array('2035023872', '2035154943'), //121.76.0.0-121.77.255.255
       array('2078801920', '2079064063'), //123.232.0.0-123.235.255.255
       array('-1950089216', '-1948778497'), //139.196.0.0-139.215.255.255
       array('-1425539072', '-1425014785'), //171.8.0.0-171.15.255.255
       array('-1236271104', '-1235419137'), //182.80.0.0-182.92.255.255
       array('-770113536', '-768606209'), //210.25.0.0-210.47.255.255
       array('-569376768', '-564133889'), //222.16.0.0-222.95.255.255
   );
   $rand_key = mt_rand(0, 9);
   $ip= long2ip(mt_rand($ip_long[$rand_key][0], $ip_long[$rand_key][1]));
$header = array("Connection: Keep-Alive","Accept: text/html, application/xhtml+xml, */*", "Pragma: no-cache", "Accept-Language: zh-Hans-CN,zh-Hans;q=0.8,en-US;q=0.5,en;q=0.3","User-Agent: okhttp/3.8.1",'CLIENT-IP:'.$ip,'X-FORWARDED-FOR:'.$ip);

    curl_setopt($curl,CURLOPT_URL,$pid);
    curl_setopt($curl,CURLOPT_RETURNTRANSFER,1);
    curl_setopt($curl,CURLOPT_CONNECTTIMEOUT,10);
    curl_setopt($curl,CURLOPT_FOLLOWLOCATION,1);
    curl_setopt($curl, CURLOPT_HTTPHEADER, $header);
    //curl_setopt($curl,CURLOPT_HTTPHEADER,['X-FORWARDED-FOR:164.89.81.12','CLIENT-IP:164.89.81.12']);
    curl_setopt($curl,CURLOPT_REFERER,'');
    curl_setopt($curl,CURLOPT_USERAGENT,'okhttp/3.8.1');
    $post= curl_exec($curl);
    curl_close($curl);
    }
    

  
  }
  if($i=$_GET["k"]){
  echo <<<EOF
       </html><br><i class="mdui-icon material-icons">&#xe5ca;</i>
EOF;
  echo"<br>刷取完成";}
?>