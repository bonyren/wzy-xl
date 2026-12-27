<?php
include APP_PATH . "mp" . DS . "view" . DS . "common" . DS . "header.php";
?>
<ion-app>
<ion-header class="wzy-topbar ion-no-border">
    <ion-toolbar>
        <ion-buttons slot="start" id="nav-top-buttons">
            <ion-button size="small" href="javascript:window.history.back();"><ion-icon slot="start" name="chevron-back-outline"></ion-icon>后退</ion-button>
        </ion-buttons>
        <ion-title><span class="wzy-topbar-title">发现未完成测评</span></ion-title>
        <ion-buttons slot="end">
            <ion-button size="small" href="<?=$_home_url?>"><ion-icon slot="start" name="home-outline"></ion-icon>首页</ion-button>
        </ion-buttons>
    </ion-toolbar>
</ion-header>
<ion-content id="page-continue-last">
    <section class="wzy-cl-card">
        <div class="wzy-cl-badge"><ion-icon name="time-outline"></ion-icon></div>
        <h1 class="wzy-cl-title">发现上次未完成的<?=$title?></h1>
        <p class="wzy-cl-desc">检测到您上次的<?=$title?>还没有完成。您可以继续完成上次未完成的测评答题，或者启动全新的测评。</p>
    </section>
    <section class="wzy-cl-card wzy-cl-options">
        <div class="wzy-cl-option">
            <ion-icon name="play-forward-outline"></ion-icon>
            <div class="wzy-cl-option-body">
                <h2 class="wzy-cl-option-title">继续上次</h2>
                <p class="wzy-cl-option-desc">接着完成上次未完成的测评答题</p>
            </div>
        </div>
        <div class="wzy-cl-option">
            <ion-icon name="refresh-outline"></ion-icon>
            <div class="wzy-cl-option-body">
                <h2 class="wzy-cl-option-title">开启新的</h2>
                <p class="wzy-cl-option-desc">启动一轮全新的<?=$title?></p>
            </div>
        </div>
    </section>
</ion-content>
<ion-footer class="wzy-action-footer">
    <ion-toolbar>
        <div class="wzy-action-bar wzy-cl-actions">
            <ion-button class="wzy-btn-primary" fill="solid" onclick="continueLast.last(); return false;">继续上次的<?=$title?></ion-button>
            <ion-button class="wzy-btn-ghost" fill="outline" onclick="continueLast.new(); return false;">开启新的<?=$title?></ion-button>
        </div>
    </ion-toolbar>
</ion-footer>
</ion-app>
<?php
include APP_PATH . "mp/view/common/script.php";
?>
<script type="text/javascript">
<?php
if (systemSetting('general_site_environment') == 'WEIXIN') {
?>
wx.ready(function(){
  wx.hideAllNonBaseMenuItem();
  //wx.hideOptionMenu();
});
<?php } ?>
var continueLast = {
    last:function(){
        var url = '<?=$continue_url?>';
        window.location.assign(url);
    },
    new:function(){
        var url = '<?=$new_url?>';
        window.location.assign(url);
    }
};
</script>
<?php
include APP_PATH . "mp/view/common/footer.php";
?>
