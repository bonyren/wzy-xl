<?php
include APP_PATH . "mp" . DS . "view" . DS . "common" . DS . "header.php";
?>
<ion-app>
<ion-header class="wzy-topbar ion-no-border">
    <ion-toolbar>
        <ion-buttons slot="start" id="nav-top-buttons">
            <ion-button size="small" href="javascript:window.history.back();"><ion-icon slot="start" name="chevron-back-outline"></ion-icon>后退</ion-button>
        </ion-buttons>
        <ion-title><span class="wzy-topbar-title"><?=$pageTitle?></span></ion-title>
        <ion-buttons slot="end">
            <ion-button size="small" href="<?=$_home_url?>"><ion-icon slot="start" name="home-outline"></ion-icon>首页</ion-button>
        </ion-buttons>
    </ion-toolbar>
</ion-header>
<ion-content id="page-ucenter-aboutus">
    <div class="wzy-about">
        <div class="wzy-about-hero">
            <div class="wzy-about-logo">
                <img alt="<?=$_studio['store_name']?>" src="<?=systemSetting('general_organisation_logo')?>">
            </div>
            <h2 class="wzy-about-name"><?=$_studio['store_name']?></h2>
            <div class="wzy-about-contact">
                <?=nl2br(preg_replace('/1[\d]{10}/', '<a href="tel:$0">$0</a>', $_studio['store_contact']))?>
            </div>
        </div>
        <div class="wzy-about-card">
            <div class="wzy-about-head">机构简介</div>
            <div class="wzy-about-desc"><?=nl2br($_studio['store_desc'])?></div>
        </div>
    </div>
</ion-content>
<ion-footer class="wzy-about-footer">
<ion-toolbar class="text-center">
    <ion-label>©2024 <?=$_studio['store_name']?></ion-label>
</ion-toolbar>
</ion-footer>
</ion-app>
<?php
include APP_PATH . "mp/view/common/script.php";
?>
<?php
include APP_PATH . "mp/view/common/footer.php";
?>
