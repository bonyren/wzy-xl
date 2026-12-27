<?php
include APP_PATH . "mp" . DS . "view" . DS . "common" . DS . "header.php";
?>
<ion-app>
<ion-header class="wzy-topbar ion-no-border">
    <ion-toolbar>
        <ion-buttons slot="start" id="nav-top-buttons">
            <ion-button size="small" href="javascript:window.history.back();"><ion-icon slot="start" name="chevron-back-outline"></ion-icon>后退</ion-button>
        </ion-buttons>
        <ion-title><span class="wzy-topbar-title">预约成功</span></ion-title>
        <ion-buttons slot="end">
            <ion-button size="small" href="<?=$_home_url?>"><ion-icon slot="start" name="home-outline"></ion-icon>首页</ion-button>
        </ion-buttons>
    </ion-toolbar>
</ion-header>
<ion-content id="page-appoint-success">
    <!-- 步骤指示器 -->
    <div class="wzy-steps">
        <div class="wzy-step">时间</div>
        <div class="wzy-step">资料</div>
        <div class="wzy-step">确认</div>
        <div class="wzy-step is-active">结果</div>
    </div>

    <!-- 成功卡片 -->
    <div class="wzy-appoint-section">
        <div class="wzy-success-icon">
            <ion-icon name="checkmark-circle"></ion-icon>
        </div>
        <h2 class="wzy-success-title">预约成功</h2>
        <p class="wzy-success-desc">您的预约已提交成功，可在个人中心查看预约详情</p>
        <a href="<?=url('mp/Ucenter/appoints')?>" class="wzy-success-link">查看我的预约</a>
    </div>
</ion-content>
</ion-app>
<?php
include APP_PATH . "mp/view/common/script.php";
?>
<?php
include APP_PATH . "mp/view/common/footer.php";
?>
