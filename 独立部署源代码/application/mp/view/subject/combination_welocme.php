<?php
include APP_PATH . "mp" . DS . "view" . DS . "common" . DS . "header.php";
?>
<ion-app>
<ion-header class="wzy-topbar ion-no-border">
    <ion-toolbar>
        <ion-buttons slot="start" id="nav-top-buttons">
            <ion-button size="small" href="javascript:window.history.back();"><ion-icon slot="start" name="chevron-back-outline"></ion-icon>后退</ion-button>
        </ion-buttons>
        <ion-title><span class="wzy-topbar-title">组合测评介绍</span></ion-title>
        <ion-buttons slot="end">
            <ion-button size="small" href="<?=$_home_url?>"><ion-icon slot="start" name="home-outline"></ion-icon>首页</ion-button>
        </ion-buttons>
    </ion-toolbar>
</ion-header>
<ion-content id="page-combination-welcome">
    <section class="wzy-spd-hero">
        <div class="wzy-spd-cover">
            <img alt="<?=htmlspecialchars($name)?>" src="<?=generateThumbnailUrl($banner, 500, '/static/mp.ionic/img/empty-default.jpg')?>">
            <div class="wzy-spd-cover-scrim"></div>
            <div class="wzy-spd-cover-meta">
                <span class="wzy-spd-chip"><ion-icon name="alarm-outline"></ion-icon><?=$costTime?> 分钟</span>
                <span class="wzy-spd-chip"><ion-icon name="list-outline"></ion-icon><?=$subjectCount?> 个量表</span>
            </div>
        </div>
        <div class="wzy-spd-card">
            <h1 class="wzy-spd-title"><?=$name?></h1>
            <div class="wzy-spd-desc"><?=nl2br($description)?></div>
        </div>
    </section>
</ion-content>
<ion-footer class="wzy-action-footer">
    <ion-toolbar>
        <div class="wzy-action-bar">
            <div class="wzy-action-main" style="margin-left: 0;">
                <ion-button href="<?=$beginTestUrl?>" class="wzy-btn-primary" fill="solid">开始组合测评</ion-button>
            </div>
        </div>
    </ion-toolbar>
</ion-footer>
</ion-app>
<?php
include APP_PATH . "mp/view/common/script.php";
?>
<script>
<?php
if (systemSetting('general_site_environment') == 'WEIXIN') {
?>
    wx.ready(function(){
        //分享好友
        wx.updateAppMessageShareData({ 
            title: "<?=sanitizeStringForJsVariable($name??'')?>", // 分享标题
            desc: "<?=generateShareDesc($description??'')?>", // 分享描述
            link: window.location.href, // 分享链接，该链接域名或路径必须与当前页面对应的公众号JS安全域名一致
            imgUrl: '<?=SITE_URL . generateThumbnailUrl($banner, 150)?>', // 分享图标
            success: function () {
                // 设置成功
                console.log('updateAppMessageShareData success');
            }
        });
        //分享朋友圈
        wx.updateTimelineShareData({ 
            title: "<?=sanitizeStringForJsVariable($name??'')?>", // 分享标题
            desc: "<?=generateShareDesc($description??'')?>", // 分享描述
            link: window.location.href, // 分享链接，该链接域名或路径必须与当前页面对应的公众号JS安全域名一致
            imgUrl: '<?=SITE_URL . generateThumbnailUrl($banner, 150)?>', // 分享图标
            success: function () {
                // 设置成功
                console.log('updateTimelineShareData success');
            }
        });
    });
<?php } ?>
</script>
<?php
include APP_PATH . "mp/view/common/footer.php";
?>