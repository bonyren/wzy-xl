<?php
include APP_PATH . "mp" . DS . "view" . DS . "common" . DS . "header.php";
?>
<ion-app>
<ion-header class="wzy-topbar ion-no-border">
        <ion-toolbar>
            <ion-title><span class="wzy-topbar-title">个人中心</span></ion-title>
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
<ion-content id="page-ucenter-tests" class="wzy-record-page">
<div>
    <div id="tab-pending">
        <?php if (empty($rows)): ?>
            <div class="wzy-empty">暂无未完成的测评</div>
        <?php else: ?>
        <ul class="wzy-mt-list">
            <?php foreach ($rows as $row): ?>
            <li class="wzy-mt-card">
                <div class="wzy-mt-main">
                    <div class="wzy-mt-cover">
                        <img src="<?=$row['image_url']?>" alt="<?=$row['name']?>">
                        <?php if($row['pay_status'] == \app\Defs::PAY_SUCCESS){ ?>
                            <span class="wzy-mt-tag is-todo">待完成</span>
                        <?php }else if($row['pay_status'] == \app\Defs::PAY_WAIT){ ?>
                            <span class="wzy-mt-tag is-wait">待支付</span>
                        <?php } ?>
                    </div>
                    <div class="wzy-mt-body">
                        <h3 class="wzy-mt-name"><?=$row['name']?></h3>
                        <div class="wzy-mt-facts">
                            <span><b><?=$row['items']?></b> 道题目</span>
                        </div>
                        <div class="wzy-mt-times">
                            <div class="wzy-mt-time">
                                <span>创建</span><time><?=date('Y-m-d H:i', strtotime($row['order_time']))?></time>
                            </div>
                        </div>
                    </div>
                </div>
                <?php if($row['pay_status'] == \app\Defs::PAY_SUCCESS || $row['pay_status'] == \app\Defs::PAY_WAIT){ ?>
                <div class="wzy-mt-actions">
                        <ion-button class="wzy-mt-btn is-primary" href="<?=url('mp/Subject/test',['order_no'=>$row['order_no']])?>">
                            继续测评<ion-icon name="arrow-forward-circle-outline" slot="end"></ion-icon>
                        </ion-button>
                </div>
                <?php } ?>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </div>
    <div id="tab-done" style="display: none;">
        <?php if (empty($rowsCompleted)): ?>
            <div class="wzy-empty">暂无已完成的测评</div>
        <?php else: ?>
        <ul class="wzy-mt-list">
            <?php foreach ($rowsCompleted as $rowCompleted): ?>
            <li class="wzy-mt-card">
                <div class="wzy-mt-main">
                    <div class="wzy-mt-cover">
                        <img src="<?=$rowCompleted['image_url']?>" alt="<?=$rowCompleted['name']?>">
                    </div>
                    <div class="wzy-mt-body">
                        <h3 class="wzy-mt-name"><?=$rowCompleted['name']?></h3>
                        <div class="wzy-mt-facts">
                            <span><b><?=$rowCompleted['items']?></b> 道题目</span>
                        </div>
                        <div class="wzy-mt-times">
                            <div class="wzy-mt-time">
                                <span>开始</span><time><?=date('Y-m-d H:i', strtotime($rowCompleted['order_time']))?></time>
                            </div>
                            <div class="wzy-mt-time">
                                <span>完成</span><time><?=date('Y-m-d H:i', strtotime($rowCompleted['finish_time']))?></time>
                            </div>
                        </div>
                    </div>
                </div>
                    <div class="wzy-mt-actions">
                        <ion-button class="wzy-mt-btn" href="<?=url('mp/Subject/report',['order_no'=>$rowCompleted['order_no']])?>">
                            查看报告<ion-icon name="reader-outline" slot="end"></ion-icon>
                        </ion-button>
                    </div>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </div>
</div>
</ion-content>
<?php
$_current_tab = 'ucenter';
include APP_PATH . "mp/view/aio/tabbar.php";
?>
</ion-app>
<?php
include APP_PATH . "mp/view/common/script_no_weixin.php";
?>
<script type="text/javascript">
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