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
                            <?php if(systemSetting('subject_show_price') == 'yes'){ ?>
                                <span class="wzy-mt-price"><em>￥</em><?=$row['order_amount']?></span>
                            <?php } ?>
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
                    <?php if($row['pay_status'] == \app\Defs::PAY_SUCCESS){ ?>
                        <ion-button class="wzy-mt-btn is-primary" href="<?=url('mp/Subject/test',['order_no'=>$row['order_no']])?>">
                            继续测评<ion-icon name="arrow-forward-circle-outline" slot="end"></ion-icon>
                        </ion-button>
                    <?php } else { ?>
                        <ion-button class="wzy-mt-btn is-teal" onclick="payOrder('<?=$row['id']?>')">
                            <ion-icon name="logo-yen" slot="start"></ion-icon>购买并测评
                        </ion-button>
                    <?php } ?>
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
                            <?php if(systemSetting('subject_show_price') == 'yes'){ ?>
                                <span class="wzy-mt-price"><em>￥</em><?=$rowCompleted['order_amount']?></span>
                            <?php } ?>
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
                <?php if($rowCompleted['test_allow_view_report']){ ?>
                    <div class="wzy-mt-actions">
                        <ion-button class="wzy-mt-btn" href="<?=url('mp/Subject/report',['order_no'=>$rowCompleted['order_no']])?>">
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
<script type="text/javascript">
$(function(){
    $('#tab-switch-segment').on('ionChange', function(evt){
        var value = evt.target.value;
        $('#tab-' + value).show();
        $('#tab-' + value).siblings().hide();
        return false;
    });
});
function checkPayStatus(order_no, redirectUrl) {
    LOADING.show('支付确认中').then(()=>{
        var itv = setInterval(function(){
            $.post('<?=url('mp/Subject/checkOrderPaid')?>',{order_no:order_no},function(res){
                if (!res.code) {
                    clearInterval(itv);
                    LOADING.hide();
                    TOAST.error(res.msg);
                } else if (res.data) {
                    clearInterval(itv);
                    LOADING.hide();
                    window.location.href = redirectUrl;
                }else{
                    //未支付完成
                }
            }, 'json');
        }, 1000);
    });
}
function payOrder(id){
    var test_url = '<?=url('mp/Subject/test')?>';
    LOADING.show('数据处理中').then(()=>{
        $.post('<?=url('mp/Subject/uCenterBuy')?>', {id:id}, function(res) {
            LOADING.hide();
            if (!res.code) {
                TOAST.error(res.msg);
            } else {
                if (res.data.need_pay) {
                    WeixinJSBridge.invoke('getBrandWCPayRequest', res.data.config, function(data) {
                        if (data.err_msg == "get_brand_wcpay_request:ok") {
                            //order_no可能被更新
                            test_url = GLOBAL.func.addUrlParam(test_url, 'order_no', res.data.order_no);
                            checkPayStatus(res.data.order_no, test_url);
                        } else {
                            TOAST.error('支付失败');
                            //订单编号已刷新，需要重置
                            window.location.reload();
                        }
                    });
                } else {
                    test_url = GLOBAL.func.addUrlParam(test_url, 'order_no', order_no);
                    window.location.href = test_url;
                }
            }
        }, 'json');
    });
}
</script>
<?php
include APP_PATH . "mp/view/common/footer.php";
?>
