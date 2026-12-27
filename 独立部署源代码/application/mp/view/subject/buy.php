<?php
include APP_PATH . "mp" . DS . "view" . DS . "common" . DS . "header.php";
?>
<ion-app>
<ion-header class="wzy-topbar ion-no-border">
    <ion-toolbar>
        <ion-buttons slot="start" id="nav-top-buttons">
            <ion-button size="small" href="javascript:window.history.back();"><ion-icon slot="start" name="chevron-back-outline"></ion-icon>后退</ion-button>
        </ion-buttons>
        <ion-title><span class="wzy-topbar-title">支付查看报告</span></ion-title>
        <ion-buttons slot="end">
            <ion-button size="small" href="<?=$_home_url?>"><ion-icon slot="start" name="home-outline"></ion-icon>首页</ion-button>
        </ion-buttons>
    </ion-toolbar>
</ion-header>
<ion-content id="page-buy">
    <section class="wzy-buy-cover">
        <img alt="<?=htmlspecialchars($subject['name'])?>" src="<?=generateThumbnailUrl($subject['image_url'], 500, '/static/mp.ionic/img/empty-default.jpg')?>">
        <div class="wzy-buy-cover-scrim"></div>
    </section>
    <section class="wzy-buy-card">
        <h1 class="wzy-buy-title"><?=$subject['name']?></h1>
        <div class="wzy-buy-amount-row">
            <span class="wzy-buy-label">测评报告费用</span>
            <span class="wzy-buy-amount"><em>￥</em><?=$order['order_amount']?></span>
        </div>
        <p class="wzy-buy-hint">完成支付后即可查看完整的测评报告</p>
    </section>
</ion-content>
<ion-footer class="wzy-action-footer">
    <ion-toolbar>
        <div class="wzy-action-bar">
            <div class="wzy-action-main" style="margin-left: 0;">
                <ion-button id="buyBtn" class="wzy-btn-primary" fill="solid">
                    支付查看报告<span class="wzy-buy-price">￥<?=$order['order_amount']?></span>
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
    var orderNo = '<?=$order['order_no']?>';
    var report_url = '<?=url('mp/Subject/report')?>';
    function checkPayStatus(orderNo) {
        LOADING.show('支付确认中').then(()=>{
            var itv = setInterval(function(){
                $.post('<?=url('mp/Subject/checkOrderPaid')?>',{order_no:orderNo},function(res){
                    if (!res.code) {
                        clearInterval(itv);
                        LOADING.hide();
                        TOAST.error(res.msg);
                    } else if (res.data) {
                        clearInterval(itv);
                        LOADING.hide();
                        //不保存到window.history
                        window.location.replace(GLOBAL.func.addUrlParam(report_url, 'order_no', orderNo));
                    }else{
                        //未支付完成
                    }
                }, 'json');
            }, 1000);
        });
    }
    function buy() {
        LOADING.show('处理中').then(()=>{
            $.post('<?=url('mp/Subject/buy')?>',{order_no:orderNo},function(res){
                LOADING.hide();
                if (!res.code) {
                    TOAST.error(res.msg);
                } else {
                    WeixinJSBridge.invoke('getBrandWCPayRequest', res.data.config, function(data){
                        if(data.err_msg == "get_brand_wcpay_request:ok" ){
                            checkPayStatus(orderNo);
                        } else {
                            TOAST.error('支付失败');
                        }
                    });
                }
            },'json');
        });
    }
    $('#buyBtn').click(function(e){
        buy();
        return false;
    });
</script>
<?php
include APP_PATH . "mp/view/common/footer.php";
?>
