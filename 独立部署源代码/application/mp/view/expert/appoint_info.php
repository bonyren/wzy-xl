<?php
include APP_PATH . "mp" . DS . "view" . DS . "common" . DS . "header.php";
?>
<ion-app>
<ion-header class="wzy-topbar ion-no-border">
    <ion-toolbar>
        <ion-buttons slot="start" id="nav-top-buttons">
            <ion-button size="small" href="javascript:window.history.back();"><ion-icon slot="start" name="chevron-back-outline"></ion-icon>后退</ion-button>
        </ion-buttons>
        <ion-title><span class="wzy-topbar-title">填写预约资料</span></ion-title>
        <ion-buttons slot="end">
            <ion-button size="small" href="<?=$_home_url?>"><ion-icon slot="start" name="home-outline"></ion-icon>首页</ion-button>
        </ion-buttons>
    </ion-toolbar>
</ion-header>
<ion-content id="page-appoint-info">
    <!-- 步骤指示器 -->
    <div class="wzy-steps">
        <div class="wzy-step">时间</div>
        <div class="wzy-step is-active">资料</div>
        <div class="wzy-step">确认</div>
        <div class="wzy-step">结果</div>
    </div>

    <form id="bookForm" method="POST">
        <input type="hidden" name="expertId" id="expertId" value="<?=$infos['expertId']?>"/>
        <input type="hidden" name="appointDate" id="appointDate" value="<?=$infos['appointDate']?>"/>
        <input type="hidden" name="appointDuration" id="appointDuration" value="<?=$infos['appointDuration']?>"/>
        <input type="hidden" name="appointTime" id="appointTime" value="<?=$infos['appointTime']?>"/>
        <input type="hidden" name="appointMode" id="appointMode" value="<?=$infos['appointMode']?>"/>

        <!-- 预约时间信息卡 -->
        <div class="wzy-appoint-section">
            <div class="wzy-appoint-section-head">
                <h2 class="wzy-appoint-section-title">预约信息</h2>
                <button type="button" id="bookTips" class="wzy-appoint-tips-btn">预约说明</button>
            </div>
            <div class="wzy-appoint-time-info"><?=$infos['appointTimeFull']?></div>
        </div>

        <!-- 资料填写卡片 -->
        <div class="wzy-appoint-section">
            <div class="wzy-appoint-section-head">
                <h2 class="wzy-appoint-section-title">填写资料</h2>
            </div>
            <div class="wzy-spd-field">
                <label class="wzy-spd-field-label" for="name_input">姓名</label>
                <ion-input id="name_input" name="realName" type="text" placeholder="请输入真实姓名" maxlength="16" required value="<?=$infos['realName']?>"></ion-input>
            </div>
            <div class="wzy-spd-field">
                <label class="wzy-spd-field-label" for="cellphone_input">手机</label>
                <div class="wzy-appoint-phone-row">
                    <ion-input id="cellphone_input" name="cellphone" type="text" placeholder="请输入手机号码" maxlength="11" required value="<?=$infos['cellphone']?>"></ion-input>
                    <button type="button" id="getVerify" class="wzy-appoint-verify-btn">发送验证码</button>
                </div>
            </div>
            <div class="wzy-spd-field">
                <label class="wzy-spd-field-label" for="sms_input">验证码</label>
                <ion-input id="sms_input" name="sms" type="text" placeholder="请输入短信验证码" maxlength="6" required></ion-input>
            </div>
            <div class="wzy-spd-field">
                <label class="wzy-spd-field-label" for="remark_textarea">备注</label>
                <ion-textarea id="remark_textarea" name="remark" placeholder="请输入备注信息" maxlength="100" auto-grow="true"></ion-textarea>
            </div>
        </div>
    </form>
</ion-content>
<ion-footer class="wzy-action-footer">
    <ion-toolbar>
        <div class="wzy-action-bar">
            <ion-button id="prevBtn" class="wzy-btn-ghost" fill="outline">上一步</ion-button>
            <div class="wzy-action-main">
                <ion-button id="submitBtn" class="wzy-btn-primary" fill="solid">提交预约</ion-button>
            </div>
        </div>
    </ion-toolbar>
</ion-footer>
</ion-app>
<?php
include APP_PATH . "mp/view/common/script.php";
?>
<script type="text/javascript">
function sendSMS(cellphone) {
    return new Promise((resolve, reject)=>{
        $.ajax({
            type: 'POST',
            url: '<?=url('mp/Ucenter/captchaSms')?>',
            data: {
                cellphone: cellphone
            },
            dataType: 'json',
            success: function (res) {
                if (res.code == 0) {
                    TOAST.error(res.msg).then(()=>{
                        reject();
                    });
                    return;
                }
                TOAST.success("发送验证码成功").then(()=>{
                    resolve();
                });
            },
            error: function () {
                TOAST.error('当前网络不可用，请检查网络！').then(()=>{
                    reject();
                });
            }
        });
    });
}
function runCaptchaCountdown(that){
    var countDown = 60;//60 seconds
    that.disabled = true;
    $(that).text(String(countDown) + 's');
    var timerId = setInterval(function(){
        countDown--;
        $(that).text(String(countDown) + 's');
        if(countDown == 0){
            clearInterval(timerId);
            that.disabled = false;
            $(that).text('重新获取');
        }
    }, 1000);
}
$(document).on('click', '#getVerify', function () {
    var that = this;
    var cellphone = document.getElementById('cellphone_input').value;
    if (!(/^1[345789]\d{9}$/.test(cellphone))) {
        TOAST.warning('请输入合法手机号码');
        document.getElementById('cellphone_input').setFocus();
        return false;
    }
    LOADING.show('发送请求中').then(()=>{
        sendSMS(cellphone).then(()=>{
            LOADING.hide();
            runCaptchaCountdown(that);
        },()=>{
            LOADING.hide();
        });
    });
    return false;
}).on('click', '#submitBtn', function(){
    let _realname = $('input[name=realName]').val();
    let _cellphone = $('input[name=cellphone]').val();
    let _sms = $('input[name=sms]').val();
    let _remark = document.getElementById('remark_textarea').value;
    var regtel = /^0{0,1}(13|15|18|14|17|16|19)[0-9]{9}$/, regsms = /^\d{6}$/;
    if (!_realname) {
        TOAST.warning('请输入真实姓名');
        document.getElementById('name_input').setFocus();
        return false;
    } else if (!regtel.test(_cellphone)) {
        TOAST.warning('请输入合法手机号码');
        document.getElementById('cellphone_input').setFocus();
        return false;
    } else if (!regsms.test(_sms)) {
        TOAST.warning('请输入正确短信验证码');
        document.getElementById('sms_input').setFocus();
        return false;
    } else if(_remark.length > 100){
        TOAST.warning('备注长度不能超过100字符');
        document.getElementById('remark_textarea').setFocus();
        return false;
    }
    LOADING.show('数据处理中').then(()=>{
        var url = '<?=url('mp/Expert/appointInfo')?>';
        $.post(url, $('#bookForm').serialize(), function(res){
            LOADING.hide();
            if (!res.code) {
                TOAST.error(res.msg);
            } else {
                //不允许后退
                window.location.replace(res.data.url);
            }
        }, 'json');
    });
    return false;
}).on('click', '#prevBtn', function(){
    window.history.back();
    return false;
}).on('click', '#bookTips', function () {
    document.getElementById('appoint-book-tip').present();
    return false;
});
</script>
<?php
include APP_PATH . "mp/view/common/booktip.php";
include APP_PATH . "mp/view/common/footer.php";
?>
