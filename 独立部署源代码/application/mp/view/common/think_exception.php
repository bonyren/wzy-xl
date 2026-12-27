<?php
include APP_PATH . "mp" . DS . "view" . DS . "common" . DS . "header.php";
?>
<ion-app>
<ion-header class="wzy-topbar ion-no-border">
    <ion-toolbar>
        <ion-title><span class="wzy-topbar-title"><?php echo \think\Lang::get('System Error'); ?></span></ion-title>
    </ion-toolbar>
</ion-header>
<ion-content class="wzy-status-page">
    <div class="wzy-status">
        <div class="wzy-status-icon is-error">
            <img src="/static/mp.ionic/img/error.png" alt="系统错误">
        </div>
        <h2 class="wzy-status-title"><?php echo $echo;?></h2>
        <div class="wzy-status-desc"><?php echo htmlentities($message); ?></div>
    </div>
</ion-content>
</ion-app>
<?php
include APP_PATH . "mp/view/common/script.php";
?>
<?php
include APP_PATH . "mp/view/common/footer.php";
?>
