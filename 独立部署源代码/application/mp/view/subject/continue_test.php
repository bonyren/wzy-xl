<?php
include APP_PATH . "mp" . DS . "view" . DS . "common" . DS . "header.php";
?>
<ion-app>
<ion-header class="wzy-topbar ion-no-border">
    <ion-toolbar>
        <ion-buttons slot="start" id="nav-top-buttons">
            <ion-button size="small" href="javascript:window.history.back();"><ion-icon slot="start" name="chevron-back-outline"></ion-icon>后退</ion-button>
        </ion-buttons>
        <ion-title><span class="wzy-topbar-title">继续测评</span></ion-title>
        <ion-buttons slot="end">
            <ion-button size="small" href="<?=$_home_url?>"><ion-icon slot="start" name="home-outline"></ion-icon>首页</ion-button>
        </ion-buttons>
    </ion-toolbar>
</ion-header>
<ion-content id="page-continue-test">
    <section class="wzy-ct-card">
        <div class="wzy-ct-icon"><ion-icon name="reader-outline"></ion-icon></div>
        <h1 class="wzy-ct-title"><?=$title?></h1>
        <p class="wzy-ct-message"><?=$msg?></p>
    </section>
</ion-content>
<ion-footer class="wzy-action-footer">
    <ion-toolbar>
        <div class="wzy-action-bar">
            <div class="wzy-action-main" style="margin-left: 0;">
                <ion-button class="wzy-btn-primary" fill="solid" onclick="continueTest.next(); return false;">继续下一量表的测评</ion-button>
            </div>
        </div>
    </ion-toolbar>
</ion-footer>
</ion-app>
<?php
include APP_PATH . "mp/view/common/script.php";
?>
<script type="text/javascript">
var continueTest = {
    next:function(){
        var url = '<?=$next_url?>';
        window.location.assign(url);
    }
};
</script>
<?php
include APP_PATH . "mp/view/common/footer.php";
?>