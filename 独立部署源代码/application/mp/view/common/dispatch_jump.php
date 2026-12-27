<?php
include APP_PATH . "mp" . DS . "view" . DS . "common" . DS . "header.php";
?>
<ion-app>
<ion-header class="wzy-topbar ion-no-border">
    <ion-toolbar>
        <ion-title><span class="wzy-topbar-title">跳转提示</span></ion-title>
    </ion-toolbar>
</ion-header>
<ion-content class="wzy-status-page">
    <div class="wzy-status">
        <div class="wzy-status-icon<?=($code == 0) ? ' is-warning' : ''?>">
            <?php
                switch ($code){
                    case 1:
                        echo '<img src="/static/mp.ionic/img/success.png" alt="跳转中">';
                        break;
                    case 0:
                        echo '<img src="/static/mp.ionic/img/warning.png" alt="提示">';
                        break;
                    default:
                }
            ?>
        </div>
        <h2 class="wzy-status-title"><?php echo(strip_tags($msg));?></h2>
        <div id="dispatch-content" class="wzy-status-content">
            <p class="wzy-status-wait">页面自动跳转，等待时间：<b id="wait"><?php echo($wait);?></b></p>
            <div class="wzy-status-actions">
                <ion-button id="href" href="<?php echo($url);?>">直接跳转</ion-button>
            </div>
        </div>
    </div>
</ion-content>
</ion-app>
<?php
include APP_PATH . "mp/view/common/script.php";
?>
<script type="text/javascript">
    (function(){
        var wait = document.getElementById('wait');
        var href = '<?php echo($url);?>';
        if(href == 'javascript:history.back(-1);' && window.history.length == 1){
            $('#dispatch-content').hide();
            return;
        }
        var interval = setInterval(function(){
            var time = --wait.innerHTML;
            if(time <= 0) {
                window.location.href = href;
                clearInterval(interval);
            }
        }, 1000);
    })();
</script>
<?php
include APP_PATH . "mp/view/common/footer.php";
?>
