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
    <ion-toolbar class="wzy-mt-tabs is-wide">
        <ion-segment id="tab-switch-segment" value="appointed" disabled="false" class="center-block">
            <ion-segment-button value="appointed">
                <ion-label>已预约</ion-label>
            </ion-segment-button>
            <ion-segment-button value="done">
                <ion-label>已完成</ion-label>
            </ion-segment-button>
            <ion-segment-button value="pending">
                <ion-label>未确认</ion-label>
            </ion-segment-button>
        </ion-segment>
    </ion-toolbar>
</ion-header>
<ion-content id="page-ucenter-appoints">
<div>
    <!-- 已预约订单 -->
    <div id="tab-appointed">
        <?php if (empty($appointedOrders)): ?>
            <div class="wzy-empty">暂无已预约的咨询</div>
        <?php else: ?>
        <ul class="wzy-ua-list">
            <?php foreach($appointedOrders as $appointedOrder){ ?>
            <li class="wzy-ua-card" onclick="showOrder('<?=urlencode(json_encode($appointedOrder))?>')">
                <div class="wzy-ua-main">
                    <div class="wzy-ua-avatar">
                        <img src="<?=$appointedOrder['workimg_url']?>" alt="<?=$appointedOrder['expert_name']?>">
                    </div>
                    <div class="wzy-ua-body">
                        <h3 class="wzy-ua-name"><?=$appointedOrder['expert_name']?></h3>
                        <div class="wzy-ua-appoint">
                            <ion-icon name="calendar-outline"></ion-icon><span><?=$appointedOrder['appoint_date']?> <?=$appointedOrder['appoint_time']?></span><em><?=$appointedOrder['appoint_duration']?>分钟</em>
                        </div>
                        <div class="wzy-ua-meta">下单 <?=$appointedOrder['order_time']?></div>
                    </div>
                </div>
                <div class="wzy-ua-actions">
                    <ion-button class="wzy-ua-btn" href="javascript:;">
                        查看详情<ion-icon name="arrow-forward-circle-outline" slot="end"></ion-icon>
                    </ion-button>
                </div>
            </li>
            <?php } ?>
        </ul>
        <?php endif; ?>
    </div>
    <!-- 已完成订单 -->
    <div id="tab-done" style="display: none;">
        <?php if (empty($finishedOrders)): ?>
            <div class="wzy-empty">暂无已完成的咨询</div>
        <?php else: ?>
        <ul class="wzy-ua-list">
            <?php foreach($finishedOrders as $finishedOrder){ ?>
            <li class="wzy-ua-card" onclick="showOrder('<?=urlencode(json_encode($finishedOrder))?>')">
                <div class="wzy-ua-main">
                    <div class="wzy-ua-avatar">
                        <img src="<?=$finishedOrder['workimg_url']?>" alt="<?=$finishedOrder['expert_name']?>">
                    </div>
                    <div class="wzy-ua-body">
                        <h3 class="wzy-ua-name"><?=$finishedOrder['expert_name']?></h3>
                        <div class="wzy-ua-appoint">
                            <ion-icon name="calendar-outline"></ion-icon><span><?=$finishedOrder['appoint_date']?> <?=$finishedOrder['appoint_time']?></span><em><?=$finishedOrder['appoint_duration']?>分钟</em>
                        </div>
                        <div class="wzy-ua-meta">下单 <?=$finishedOrder['order_time']?></div>
                    </div>
                </div>
                <div class="wzy-ua-actions">
                    <ion-button class="wzy-ua-btn" href="javascript:;">
                        查看详情<ion-icon name="arrow-forward-circle-outline" slot="end"></ion-icon>
                    </ion-button>
                </div>
            </li>
            <?php } ?>
        </ul>
        <?php endif; ?>
    </div>
    <!-- 未支付订单 -->
    <div id="tab-pending" style="display: none;">
        <?php if (empty($pendingOrders)): ?>
            <div class="wzy-empty">暂无待确认的咨询</div>
        <?php else: ?>
        <ul class="wzy-ua-list">
            <?php foreach($pendingOrders as $pendingOrder){ ?>
            <li class="wzy-ua-card" onclick="showOrder('<?=urlencode(json_encode($pendingOrder))?>')">
                <div class="wzy-ua-main">
                    <div class="wzy-ua-avatar">
                        <img src="<?=$pendingOrder['workimg_url']?>" alt="<?=$pendingOrder['expert_name']?>">
                    </div>
                    <div class="wzy-ua-body">
                        <h3 class="wzy-ua-name"><?=$pendingOrder['expert_name']?></h3>
                        <div class="wzy-ua-appoint">
                            <ion-icon name="calendar-outline"></ion-icon><span><?=$pendingOrder['appoint_date']?> <?=$pendingOrder['appoint_time']?></span><em><?=$pendingOrder['appoint_duration']?>分钟</em>
                        </div>
                        <div class="wzy-ua-meta">下单 <?=$pendingOrder['order_time']?></div>
                    </div>
                </div>
                <div class="wzy-ua-actions">
                    <ion-button class="wzy-ua-btn is-teal" href="javascript:;">
                        查看和确认<ion-icon name="arrow-forward-circle-outline" slot="end"></ion-icon>
                    </ion-button>
                </div>
            </li>
            <?php } ?>
        </ul>
        <?php endif; ?>
    </div>
</div>
</ion-content>

<ion-modal id="appoint-order-tip" is-open="false">
    <ion-header>
      <ion-toolbar>
        <ion-title color="medium">查看预约订单</ion-title>
        <ion-buttons slot="end">
          <ion-button size="small" onclick="document.getElementById('appoint-order-tip').dismiss()" strong="true" fill="solid" color="medium">关闭</ion-button>
        </ion-buttons>
      </ion-toolbar>
    </ion-header>
    <ion-content id="appoint-order-tip-content">
    </ion-content>
    <ion-footer id="appoint-order-tip-footer" style="display: none;"></ion-footer>
</ion-modal>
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
    // 展示弹窗
    function showOrder(res){
        res = eval('(' + decodeURIComponent(res) + ')');
        var statusHtml = <?=json_encode(\app\index\logic\Defs::$orderStatusMpHtmlDefs)?>[res.status] || '';
        var content = `
            <div class="wzy-am">
                <div class="wzy-am-hero">
                    <div class="wzy-am-avatar">
                        <img src="${res.workimg_url}" alt="${res.expert_name}">
                    </div>
                    <div class="wzy-am-hero-body">
                        <h2 class="wzy-am-name">${res.expert_name}</h2>
                        <div class="wzy-am-sub">咨询专家</div>
                    </div>
                    <a class="wzy-am-call" href="tel:${res.expert_cellphone}" aria-label="拨打专家电话"><ion-icon name="call-outline"></ion-icon></a>
                </div>
                <div class="wzy-am-card">
                    <div class="wzy-am-head">预约信息</div>
                    <div class="wzy-am-row">
                        <span class="wzy-am-label">预约时间</span>
                        <span class="wzy-am-value"><span class="wzy-am-when">${res.appoint_date} ${res.appoint_time}</span><em>${res.appoint_duration}分钟</em></span>
                    </div>
                    <div class="wzy-am-row">
                        <span class="wzy-am-label">咨询地点</span>
                        <span class="wzy-am-value">${res.appointAddress}</span>
                    </div>
                    <div class="wzy-am-row">
                        <span class="wzy-am-label">备注</span>
                        <span class="wzy-am-value">${res.remark || '—'}</span>
                    </div>
                    <div class="wzy-am-row">
                        <span class="wzy-am-label">状态</span>
                        <span class="wzy-am-value"><span class="wzy-am-chip">${statusHtml}</span></span>
                    </div>
                </div>
                <div class="wzy-am-card">
                    <div class="wzy-am-head">预约人</div>
                    <div class="wzy-am-row">
                        <span class="wzy-am-label">姓名</span>
                        <span class="wzy-am-value">${res.linkman || '—'}</span>
                    </div>
                    <div class="wzy-am-row">
                        <span class="wzy-am-label">电话</span>
                        <span class="wzy-am-value">${res.cellphone || '—'}</span>
                    </div>
                </div>
                <div class="wzy-am-card">
                    <div class="wzy-am-head">订单</div>
                    <div class="wzy-am-row">
                        <span class="wzy-am-label">编号</span>
                        <span class="wzy-am-value">${res.order_no}</span>
                    </div>
                    <div class="wzy-am-row">
                        <span class="wzy-am-label">下单时间</span>
                        <span class="wzy-am-value">${res.order_time}</span>
                    </div>
                </div>
            </div>`;
        var actions = '';
        if(res.status == <?=\app\index\logic\Defs::ORDER_PENDING_STATUS?> ||
            res.status == <?=\app\index\logic\Defs::ORDER_APPOINTED_STATUS?>){
            actions += `<ion-button onclick="cancelOrder(${res.id})">取消预约</ion-button>`;
        }
        if(res.status == <?=\app\index\logic\Defs::ORDER_PENDING_STATUS?>){
            actions += `<ion-button class="is-primary" onclick="payOrder(${res.id})">确认预约</ion-button>`;
        }

        $('#appoint-order-tip-content').html(content);
        if(actions){
            $('#appoint-order-tip-footer').html('<div class="wzy-am-actions">' + actions + '</div>').show();
        }else{
            $('#appoint-order-tip-footer').html('').hide();
        }
        var modal = document.getElementById('appoint-order-tip');
        modal.present();
    }
    
    function cancelOrder(id){
        ALERT.confirm("确定取消本次预约吗？", function(result){
            if(result != 'confirm'){
                return;
            }
            LOADING.show('数据处理中').then(()=>{
                $.ajax({
                    type: 'POST',
                    url: '<?=url('mp/Expert/appointCancel')?>',
                    data: {id:id},
                    dataType: 'json',
                    success: function (res) {
                        LOADING.hide();
                        if (res.code == 1) {
                            TOAST.success('取消预约成功');
                            //刷新当前页面
                            window.location.reload();
                        } else {
                            TOAST.error(res.msg);
                        }
                    },
                    error: function (error) {
                        LOADING.hide();
                        TOAST.error('当前网络不可用，请检查网络！');
                    }
                });
            });
        });
    }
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
                        window.location.href = redirectUrl;
                    }else{
                        //未支付完成
                    }
                }, 'json');
            }, 1000);
        });
    }
    function payOrder(id){
        ALERT.confirm("确定确认本次预约吗？", function(result){
            if(result != 'confirm'){
                return;
            }
            LOADING.show('数据处理中').then(()=>{
                $.post('<?=url('mp/Expert/uCenterPay')?>', {id:id}, function(res) {
                    LOADING.hide();
                    if (!res.code) {
                        TOAST.error(res.msg);
                    } else {
                        if (res.data.need_pay) {
                            WeixinJSBridge.invoke('getBrandWCPayRequest', res.data.config, function(data) {
                                if (data.err_msg == "get_brand_wcpay_request:ok") {
                                    //orderNo可能被更新
                                    checkPayStatus(res.data.orderNo, res.data.url);
                                } else {
                                    TOAST.error('支付失败');
                                }
                            });
                        } else {
                            window.location.href = res.data.url;
                        }
                    }
                }, 'json');
            });
        });
    }
</script>
<?php
include APP_PATH . "mp/view/common/footer.php";
?>
