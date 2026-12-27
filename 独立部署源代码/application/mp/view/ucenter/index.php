<?php
include APP_PATH . "mp" . DS . "view" . DS . "common" . DS . "header.php";
?>
<ion-app>
<ion-tabs>
<ion-tab>
    <ion-header class="wzy-topbar ion-no-border">
        <ion-toolbar>
            <ion-title><span class="wzy-topbar-title">个人中心</span></ion-title>
        </ion-toolbar>
    </ion-header>
    <ion-content id="page-ucenter">
        <!-- 用户卡片 -->
        <div class="wzy-uc-hero">
            <div class="wzy-uc-avatar">
                <img alt="<?=$_user['nickname']?>" src="<?=$_user['headimg_url']?>" />
            </div>
            <div class="wzy-uc-hero-body">
                <div class="wzy-uc-name-row">
                    <h1 class="wzy-uc-name"><?=$_user['nickname']?></h1>
                    <button type="button" id="edit-user-info" class="wzy-uc-edit">编辑资料</button>
                </div>
                <p class="wzy-uc-hint">完善资料，获得更贴合的测评建议</p>
            </div>
        </div>

        <!-- 我的服务 -->
        <div class="wzy-section-head">
            <h2 class="wzy-section-title">我的服务</h2>
        </div>
        <div class="wzy-uc-menu">
            <a class="wzy-uc-row" href="<?=url('mp/Ucenter/tests')?>">
                <span class="wzy-uc-icon"><ion-icon name="document-text-outline"></ion-icon></span>
                <span class="wzy-uc-label">我的测评</span>
                <ion-icon class="wzy-uc-arrow" name="chevron-forward"></ion-icon>
            </a>
            <a class="wzy-uc-row" href="<?=url('mp/Ucenter/collections')?>">
                <span class="wzy-uc-icon"><ion-icon name="bookmark-outline"></ion-icon></span>
                <span class="wzy-uc-label">收藏量表</span>
                <ion-icon class="wzy-uc-arrow" name="chevron-forward"></ion-icon>
            </a>
            <a class="wzy-uc-row" href="<?=url('mp/Ucenter/appoints')?>">
                <span class="wzy-uc-icon"><ion-icon name="calendar-outline"></ion-icon></span>
                <span class="wzy-uc-label">我的预约</span>
                <ion-icon class="wzy-uc-arrow" name="chevron-forward"></ion-icon>
            </a>
        </div>

        <!-- 更多 -->
        <div class="wzy-section-head">
            <h2 class="wzy-section-title">更多</h2>
        </div>
        <div class="wzy-uc-menu">
            <a class="wzy-uc-row" href="<?=url('mp/Ucenter/survey')?>">
                <span class="wzy-uc-icon"><ion-icon name="pulse-outline"></ion-icon></span>
                <span class="wzy-uc-label">普查测评</span>
                <ion-icon class="wzy-uc-arrow" name="chevron-forward"></ion-icon>
            </a>
            <a class="wzy-uc-row" href="<?=url('mp/Ucenter/combination')?>">
                <span class="wzy-uc-icon"><ion-icon name="layers-outline"></ion-icon></span>
                <span class="wzy-uc-label">组合测评</span>
                <ion-icon class="wzy-uc-arrow" name="chevron-forward"></ion-icon>
            </a>
            <a class="wzy-uc-row" href="<?=url('mp/Ucenter/aboutus')?>">
                <span class="wzy-uc-icon"><ion-icon name="information-circle-outline"></ion-icon></span>
                <span class="wzy-uc-label">关于我们</span>
                <ion-icon class="wzy-uc-arrow" name="chevron-forward"></ion-icon>
            </a>
        </div>
    </ion-content>
</ion-tab>
    <?php
    include APP_PATH . "mp/view/common/tabbar.php";
    ?>
</ion-tabs>
</ion-app>
<?php
include APP_PATH . "mp/view/common/script.php";
?>
<?php
include APP_PATH . "mp/view/common/useredit.php";
?>
<script>
$(function() {
  $(document).on('click', '#edit-user-info', function(e) {
      popupUserInfo();
      return false;
  });
})
</script>
<?php
include APP_PATH . "mp/view/common/footer.php";
?>
