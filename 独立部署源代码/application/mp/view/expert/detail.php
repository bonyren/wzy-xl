<?php
include APP_PATH . "mp" . DS . "view" . DS . "common" . DS . "header.php";
?>
<ion-app>
<ion-header class="wzy-topbar ion-no-border">
    <ion-toolbar>
        <ion-buttons slot="start" id="nav-top-buttons">
            <ion-button size="small" href="javascript:window.history.back();"><ion-icon slot="start" name="chevron-back-outline"></ion-icon>后退</ion-button>
        </ion-buttons>
        <ion-title><span class="wzy-topbar-title">专家介绍</span></ion-title>
        <ion-buttons slot="end">
            <ion-button size="small" href="<?=$_home_url?>"><ion-icon slot="start" name="home-outline"></ion-icon>首页</ion-button>
        </ion-buttons>
    </ion-toolbar>
</ion-header>
<ion-content id="page-expert-detail">
    <!-- 专家封面 -->
    <div class="wzy-detail-hero">
        <img alt="<?=htmlspecialchars($infos['real_name'])?>" src="<?=generateThumbnailUrl($infos['workimg_url'], 500)?>">
    </div>
    <!-- 专家信息卡 -->
    <section class="wzy-detail-card">
        <h1 class="wzy-detail-title"><?=$infos['real_name']?></h1>
        <div class="wzy-expert-detail-chips">
            <span class="wzy-expert-detail-chip">从业 <?=$infos['job_years']?> 年</span>
            <span class="wzy-expert-detail-chip">经验 <?=$infos['consult_quantity']?>+ 小时</span>
        </div>
    </section>

    <!-- 从业资质 -->
    <div class="wzy-section-head">
        <h2 class="wzy-section-title">从业资质</h2>
    </div>
    <div class="wzy-expert-detail-card">
        <p class="wzy-expert-detail-text"><?=nl2br($infos['expert_quality'])?></p>
    </div>

    <!-- 个人介绍 -->
    <div class="wzy-section-head">
        <h2 class="wzy-section-title">个人介绍</h2>
    </div>
    <div class="wzy-expert-detail-card">
        <div class="wzy-expert-detail-text"><?=htmlspecialchars_decode($infos['expert_profile'])?></div>
    </div>

    <!-- 擅长领域 -->
    <div class="wzy-section-head">
        <h2 class="wzy-section-title">擅长领域</h2>
    </div>
    <div class="wzy-expert-detail-card">
        <div class="wzy-expert-detail-tags">
            <?php foreach($infos['field_items'] as $area){ ?>
                <span><?=$area?></span>
            <?php } ?>
        </div>
    </div>

    <!-- 服务人群 -->
    <div class="wzy-section-head">
        <h2 class="wzy-section-title">服务人群</h2>
    </div>
    <div class="wzy-expert-detail-card">
        <div class="wzy-expert-detail-tags">
            <?php foreach($infos['targets'] as $object){ ?>
                <span><?=$object?></span>
            <?php } ?>
        </div>
    </div>
</ion-content>
<ion-footer class="wzy-action-footer">
    <ion-toolbar>
        <div class="wzy-action-bar">
            <div class="wzy-action-main" style="margin-left: 0;">
                <ion-button id="bookBtn" class="wzy-btn-primary" fill="solid">立即预约</ion-button>
            </div>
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
        //分享好友
        wx.updateAppMessageShareData({
            title: "<?=sanitizeStringForJsVariable($infos['real_name']??'')?>", // 分享标题
            desc: "<?=generateShareDesc($infos['expert_profile']??'')?>", // 分享描述
            link: window.location.href, // 分享链接，该链接域名或路径必须与当前页面对应的公众号JS安全域名一致
            imgUrl: '<?=SITE_URL . generateThumbnailUrl($infos['workimg_url'], 300)?>', // 分享图标
            success: function () {
                // 设置成功
                console.log('updateAppMessageShareData success');
            }
        });
        //分享朋友圈
        wx.updateTimelineShareData({
            title: "<?=sanitizeStringForJsVariable($infos['real_name']??'')?>", // 分享标题
            desc: "<?=generateShareDesc($infos['expert_profile']??'')?>", // 分享描述
            link: window.location.href, // 分享链接，该链接域名或路径必须与当前页面对应的公众号JS安全域名一致
            imgUrl: '<?=SITE_URL . generateThumbnailUrl($infos['workimg_url'], 300)?>', // 分享图标
            success: function () {
                // 设置成功
                console.log('updateTimelineShareData success');
            }
        });
    });
<?php } ?>
    $(function () {
        $(document).on('click', '#bookBtn', function () {
            //立即预约
            var href = '<?=url('mp/Expert/appointTime', ['expertId'=>$infos['id']])?>';
            window.location.href = href;
        })
    })
</script>
<?php
include APP_PATH . "mp/view/common/footer.php";
?>
