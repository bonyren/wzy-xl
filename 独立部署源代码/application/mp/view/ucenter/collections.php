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
<ion-content id="page-ucenter-collections" class="wzy-record-page">
    <?php if (empty($rows)): ?>
        <div class="wzy-col-empty">
            <img src="/static/mp.ionic/img/nodata_todo.png" alt="暂无收藏">
            <h5>没有任何收藏</h5>
            <p>快去完成测评，了解自己！</p>
        </div>
        <?php else: ?>
        <ul class="wzy-mt-list">
            <?php foreach ($rows as $row): ?>
            <li class="wzy-mt-card">
                <div class="wzy-mt-main">
                    <div class="wzy-mt-cover">
                        <img src="<?=$row['image_url']?>" alt="<?=$row['name']?>">
                    </div>
                    <div class="wzy-mt-body">
                        <h3 class="wzy-mt-name"><?=$row['name']?></h3>
                        <div class="wzy-col-chips">
                            <?php foreach($row['category_names'] as $categoryName){ ?>
                                <span><?=$categoryName?></span>
                            <?php } ?>
                        </div>
                        <div class="wzy-mt-facts">
                            <span><b><?=$row['items']?></b> 道题目</span>
                            <span class="wzy-col-sep"><b><?=formatTimes($row['participants'])?></b> 人已测</span>
                        </div>
                    </div>
                </div>
                <div class="wzy-mt-actions">
                    <ion-button class="wzy-mt-btn" href="<?=url('mp/Subject/detail',['id'=>$row['id']])?>">
                        查看详情<ion-icon name="arrow-forward-circle-outline" slot="end"></ion-icon>
                    </ion-button>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
</ion-content>
</ion-app>
<?php
include APP_PATH . "mp/view/common/script.php";
?>
<?php
include APP_PATH . "mp/view/common/footer.php";
?>
