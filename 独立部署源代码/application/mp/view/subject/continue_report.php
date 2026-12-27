<?php
include APP_PATH . "mp" . DS . "view" . DS . "common" . DS . "header.php";
?>
<ion-app>
<ion-header class="wzy-topbar ion-no-border">
    <ion-toolbar>
        <ion-buttons slot="start" id="nav-top-buttons">
            <ion-button size="small" href="javascript:window.history.back();"><ion-icon slot="start" name="chevron-back-outline"></ion-icon>后退</ion-button>
        </ion-buttons>
        <ion-title><span class="wzy-topbar-title">查看报告</span></ion-title>
        <ion-buttons slot="end">
            <ion-button size="small" href="<?=$_home_url?>"><ion-icon slot="start" name="home-outline"></ion-icon>首页</ion-button>
        </ion-buttons>
    </ion-toolbar>
</ion-header>
<ion-content id="page-continue-report">
    <section class="wzy-ct-card">
        <div class="wzy-ct-icon"><ion-icon name="checkmark-circle-outline"></ion-icon></div>
        <h1 class="wzy-ct-title"><?=$msg?></h1>
        <p class="wzy-ct-message">点击下方按钮查看您的测评报告</p>
    </section>
</ion-content>
<ion-footer class="wzy-action-footer">
    <ion-toolbar>
        <div class="wzy-action-bar">
            <div class="wzy-action-main" style="margin-left: 0;">
                <ion-button class="wzy-btn-primary" fill="solid" onclick="continueReport.report(); return false;">
                    查看报告<ion-icon name="reader-outline" slot="end"></ion-icon>
                </ion-button>
            </div>
        </div>
    </ion-toolbar>
</ion-footer>
</ion-app>
<?php
include APP_PATH . "mp/view/common/script.php";
?>
<script type="text/javascript">
var continueReport = {
    report:function(){
        var url = '<?=$report_url?>';
        window.location.replace(url);
    }
};
</script>
<?php
include APP_PATH . "mp/view/common/footer.php";
?>
