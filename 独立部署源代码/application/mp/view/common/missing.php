<?php
include APP_PATH . "mp" . DS . "view" . DS . "common" . DS . "header.php";
?>
<ion-app>
<ion-header class="wzy-topbar ion-no-border">
    <ion-toolbar>
        <ion-title><span class="wzy-topbar-title">系统提示</span></ion-title>
        <ion-buttons slot="end">
            <ion-button size="small" href="<?=$_home_url?>"><ion-icon slot="start" name="home-outline"></ion-icon>首页</ion-button>
        </ion-buttons>
    </ion-toolbar>
</ion-header>
<ion-content class="wzy-status-page">
    <div class="wzy-status">
        <div class="wzy-status-icon is-warning">
            <img src="/static/mp.ionic/img/warning.png" alt="内容不存在">
        </div>
        <h2 class="wzy-status-title"><?=isset($msg)?$msg:'无法找到内容'?></h2>
    </div>
</ion-content>
</ion-app>
<?php
include APP_PATH . "mp/view/common/script.php";
?>
<?php
include APP_PATH . "mp/view/common/footer.php";
?>
