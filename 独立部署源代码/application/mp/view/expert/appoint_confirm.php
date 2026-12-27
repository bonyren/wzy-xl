<?php
include APP_PATH . "mp" . DS . "view" . DS . "common" . DS . "header.php";
?>
<ion-app>
<ion-header class="wzy-topbar ion-no-border">
    <ion-toolbar>
        <ion-buttons slot="start" id="nav-top-buttons">
            <ion-button size="small" href="javascript:window.history.back();"><ion-icon slot="start" name="chevron-back-outline"></ion-icon>后退</ion-button>
        </ion-buttons>
        <ion-title><span class="wzy-topbar-title">预约确认</span></ion-title>
        <ion-buttons slot="end">
            <ion-button size="small" href="<?=$_home_url?>"><ion-icon slot="start" name="home-outline"></ion-icon>首页</ion-button>
        </ion-buttons>
    </ion-toolbar>
</ion-header>
<ion-content id="page-appoint-confirm">
    <!-- 步骤指示器 -->
    <div class="wzy-steps">
        <div class="wzy-step">时间</div>
        <div class="wzy-step">资料</div>
        <div class="wzy-step is-active">确认</div>
        <div class="wzy-step">结果</div>
    </div>

    <!-- 咨询专家 -->
    <div class="wzy-appoint-section">
        <div class="wzy-appoint-section-head">
            <h2 class="wzy-appoint-section-title">咨询专家</h2>
        </div>
        <div class="wzy-confirm-row">
            <span class="wzy-confirm-label"><?=$infos['expert_name']?></span>
            <a href="tel:<?=$infos['expert_cellphone']?>" class="wzy-confirm-phone"><ion-icon name="call-outline"></ion-icon><?=$infos['expert_cellphone']?></a>
        </div>
    </div>

    <!-- 咨询地点 -->
    <div class="wzy-appoint-section">
        <div class="wzy-appoint-section-head">
            <h2 class="wzy-appoint-section-title">咨询地点</h2>
        </div>
        <div class="wzy-confirm-value"><?=$infos['appoint_address']?></div>
    </div>

    <!-- 预约时间 -->
    <div class="wzy-appoint-section">
        <div class="wzy-appoint-section-head">
            <h2 class="wzy-appoint-section-title">预约时间</h2>
        </div>
        <div class="wzy-confirm-row">
            <span class="wzy-confirm-label"><?=$infos['appoint_date']?> <?=$infos['appoint_time']?></span>
            <span class="wzy-confirm-badge"><?=$infos['appoint_duration']?>分钟</span>
        </div>
    </div>

    <!-- 咨询方式 -->
    <div class="wzy-appoint-section">
        <div class="wzy-appoint-section-head">
            <h2 class="wzy-appoint-section-title">咨询方式</h2>
        </div>
        <div class="wzy-confirm-value"><?=\app\index\logic\Defs::$appointModeDefs[$infos['appoint_mode']]?></div>
    </div>

    <!-- 预约人 -->
    <div class="wzy-appoint-section">
        <div class="wzy-appoint-section-head">
            <h2 class="wzy-appoint-section-title">预约人</h2>
        </div>
        <div class="wzy-confirm-row">
            <span class="wzy-confirm-label"><?=$infos['linkman']?></span>
            <a href="tel:<?=$infos['cellphone']?>" class="wzy-confirm-phone"><ion-icon name="call-outline"></ion-icon><?=$infos['cellphone']?></a>
        </div>
    </div>

    <!-- 备注 -->
    <div class="wzy-appoint-section">
        <div class="wzy-appoint-section-head">
            <h2 class="wzy-appoint-section-title">备注</h2>
        </div>
        <div class="wzy-confirm-value"><?=nl2br($infos['remark'])?></div>
    </div>
</ion-content>
<ion-footer class="wzy-action-footer">
    <ion-toolbar>
        <div class="wzy-action-bar">
            <div class="wzy-action-main" style="margin-left: 0;">
                <?php if(systemSetting('appoint_order_pay_model') == '在线支付' && floatval($infos['order_amount'])){ ?>
                    <ion-button id="payBtn" class="wzy-btn-primary" fill="solid">￥<?=$infos['order_amount']?> 立即支付</ion-button>
                <?php }else{ ?>
                    <ion-button id="payBtn" class="wzy-btn-primary" fill="solid">确认并继续</ion-button>
                <?php } ?>
            </div>
        </div>
    </ion-toolbar>
</ion-footer>
</ion-app>
<?php
include APP_PATH . "mp/view/common/script.php";
?>
<script type="text/javascript">
    function checkPayStatus(orderNo, redirectUrl) {
        LOADING.show('支付确认中').then(()=>{
            var itv = setInterval(function(){
                $.post('<?=url('mp/Expert/checkOrderPaid')?>',{orderNo:orderNo},function(res){
                    if (!res.code) {
                        clearInterval(itv);
                        LOADING.hide();
                        TOAST.error(res.msg);
                    } else if (res.data) {
                        clearInterval(itv);
                        LOADING.hide();
                        window.location.replace(redirectUrl);
                    }else{
                        //未支付完成
                    }
                }, 'json');
            }, 1000);
        });
    }
    $(document).on('click', '#payBtn', function () {
        LOADING.show('数据处理中').then(()=>{
            $.post('<?=url('mp/Expert/appointPay')?>', {orderNo:'<?=$infos['order_no']?>'}, function(res) {
                LOADING.hide();
                if (!res.code) {
                    TOAST.error(res.msg);
                } else {
                    if (res.data.need_pay) {
                        WeixinJSBridge.invoke('getBrandWCPayRequest', res.data.config, function(data) {
                            if (data.err_msg == "get_brand_wcpay_request:ok") {
                                checkPayStatus('<?=$infos['order_no']?>', res.data.url);
                            } else {
                                TOAST.error('支付失败');
                            }
                        });
                    } else {
                        window.location.replace(res.data.url);
                    }
                }
            }, 'json');
        });

    })
    .on('click', '#bookTips', function () {
        document.getElementById('appoint-book-tip').present();
        return false;
    });
</script>
<?php
include APP_PATH . "mp/view/common/booktip.php";
include APP_PATH . "mp/view/common/footer.php";
?>
