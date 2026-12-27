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
    <ion-toolbar class="wzy-mt-tabs">
        <ion-segment id="tab-switch-segment" value="pending" disabled="false" class="center-block">
            <ion-segment-button value="pending">
                <ion-label>未完成</ion-label>
            </ion-segment-button>
            <ion-segment-button value="done">
                <ion-label>已完成</ion-label>
            </ion-segment-button>
        </ion-segment>
    </ion-toolbar>
</ion-header>
<ion-content id="page-ucenter-survey" class="wzy-record-page">
<div>
    <div id="tab-pending">
        <?php if (empty($rows)): ?>
            <div class="wzy-empty">暂无未完成的普查</div>
        <?php else: ?>
        <ul class="wzy-mt-list">
            <?php foreach ($rows as $row): ?>
            <li class="wzy-mt-card">
                <div class="wzy-mt-main">
                    <div class="wzy-mt-cover">
                        <img src="<?=$row['banner']?>" alt="<?=$row['name']?>">
                    </div>
                    <div class="wzy-mt-body">
                        <h3 class="wzy-mt-name"><?=$row['name']?></h3>
                        <div class="wzy-mt-facts">
                            <span><b><?=$row['subject_count']?></b> 个量表</span>
                        </div>
                        <div class="wzy-mt-times">
                            <div class="wzy-mt-time">
                                <span>开始</span><time><?=date('Y-m-d H:i', strtotime($row['ctime']))?></time>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="wzy-mt-actions">
                    <ion-button class="wzy-mt-btn is-primary" href="<?=url('mp/Subject/survey_result',['survey_order_id'=>$row['id']])?>">
                        继续测评<ion-icon name="arrow-forward-circle-outline" slot="end"></ion-icon>
                    </ion-button>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </div>
    <div id="tab-done" style="display: none;">
        <?php if (empty($rowsCompleted)): ?>
            <div class="wzy-empty">暂无已完成的普查</div>
        <?php else: ?>
        <ul class="wzy-mt-list">
            <?php foreach ($rowsCompleted as $rowCompleted): ?>
            <li class="wzy-mt-card">
                <div class="wzy-mt-main">
                    <div class="wzy-mt-cover">
                        <img src="<?=$rowCompleted['banner']?>" alt="<?=$rowCompleted['name']?>">
                    </div>
                    <div class="wzy-mt-body">
                        <h3 class="wzy-mt-name"><?=$rowCompleted['name']?></h3>
                        <div class="wzy-mt-facts">
                            <span><b><?=$rowCompleted['subject_count']?></b> 个量表</span>
                        </div>
                        <div class="wzy-mt-times">
                            <div class="wzy-mt-time">
                                <span>开始</span><time><?=date('Y-m-d H:i', strtotime($rowCompleted['ctime']))?></time>
                            </div>
                        </div>
                    </div>
                </div>
                <?php if($rowCompleted['cfg_view_report']){ ?>
                <div class="wzy-mt-actions">
                    <ion-button class="wzy-mt-btn" href="<?=url('mp/Subject/reportGroup',['survey_order_id'=>$rowCompleted['id']])?>">
                        查看报告<ion-icon name="reader-outline" slot="end"></ion-icon>
                    </ion-button>
                </div>
                <?php } else { ?>
                <div class="wzy-mt-note">报告暂未开放查看</div>
                <?php } ?>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </div>
</div>
</ion-content>
</ion-app>
<?php
include APP_PATH . "mp/view/common/script.php";
?>
<script>
$(function(){
    $('#tab-switch-segment').on('ionChange', function(evt){
        var value = evt.target.value;
        $('#tab-' + value).show();
        $('#tab-' + value).siblings().hide();
        return false;
    });
});
</script>
<?php
include APP_PATH . "mp/view/common/footer.php";
?>
