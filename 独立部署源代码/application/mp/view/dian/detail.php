<?php
include APP_PATH . "mp" . DS . "view" . DS . "common" . DS . "header.php";
?>
<ion-app>
<ion-header class="wzy-topbar ion-no-border">
    <ion-toolbar>
        <ion-buttons slot="start" id="nav-top-buttons">
            <ion-button size="small" href="javascript:window.history.back();"><ion-icon slot="start" name="chevron-back-outline"></ion-icon>后退</ion-button>
        </ion-buttons>
        <ion-title><span class="wzy-topbar-title">测评量表介绍</span></ion-title>
    </ion-toolbar>
</ion-header>
<ion-content id="page-subject-detail">
    <!-- 量表封面 -->
    <div class="wzy-detail-hero">
        <img alt="<?=htmlspecialchars($subject['name'])?>" src="<?=generateThumbnailUrl($subject['image_url'], 500, '/static/mp.ionic/img/banner-default.jpg')?>">
    </div>
    <!-- 量表信息 -->
    <section class="wzy-detail-card">
        <h1 class="wzy-detail-title"><?=$subject['name']?></h1>
        <div class="wzy-detail-meta">

            <?php if($subject['items']>0){ ?>
            <span class="wzy-detail-stat"><b><?=$subject['items']?></b> 道题目</span>
            <?php } ?>
            <span class="wzy-detail-stat"><b><?=formatTimes($subject['participants_show'])?></b> 人已测</span>
        </div>
        <h2 class="wzy-detail-section">测评介绍</h2>
        <div class="subject-detail-content">
            <?=htmlspecialchars_decode($subject['subject_desc'])?>
        </div>
    </section>
</ion-content>
<ion-footer class="wzy-action-footer">
    <ion-toolbar>
        <div class="wzy-action-bar">
            <div class="wzy-action-main">
                <ion-button id="testBtn" class="wzy-btn-primary" fill="solid">
                    <ion-icon slot="start" name="caret-forward-outline"></ion-icon><span id="testBtnText">开始测评</span>
                </ion-button>
            </div>
        </div>
    </ion-toolbar>
</ion-footer>
</ion-app>
<?php
include APP_PATH . "mp/view/common/script_no_weixin.php";
?>
<script>
    /*********************************************************************/
    var subjectId = <?=$subject['id']?>;
    var subjectTip = "<?=sanitizeStringForJsVariable($subject['subject_tip'])?>";
    var lastOrderNo = '<?=empty($unfinished) ? '' : $unfinished['order_no']?>';
    var test_url = '<?=$test_url?>';
    if(lastOrderNo) {
        $('#testBtnText').text("继续测试");
        $('#testBtn').show();
    }
    //开始测试
    $('#testBtn').click(function(evt) {
        if(lastOrderNo) {
            //继续上次的测试
            var href = GLOBAL.func.addUrlParam(test_url, 'order_no', lastOrderNo);
            window.location.assign(href);
        }else{
                LOADING.show('处理中').then(()=>{
                    $.post('<?=$gen_order_url?>',function(res){
                    LOADING.hide();
                    if (!res.code) {
                        TOAST.error(res.msg);
                    } else {
                        var href = GLOBAL.func.addUrlParam(test_url, 'order_no', res.data.order_no);
                        if(subjectTip){
                            ALERT.tip(subjectTip, function(){
                                window.location.assign(href);
                            }, '我明白了，开始答题！');
                        }else{
                            window.location.assign(href);
                        }
                    }
                },'json');
            });
        }
        return false;
    });    
</script>
<?php
include APP_PATH . "mp/view/common/footer.php";
?>